$ErrorActionPreference = 'Stop'
Set-StrictMode -Version Latest

$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$backendRoot = (Resolve-Path (Join-Path $scriptDir '..')).Path
$projectRoot = (Resolve-Path (Join-Path $backendRoot '..')).Path
$logDir = Join-Path $projectRoot '.runlogs'
$logFile = Join-Path $logDir 'backend-start.log'
$envPath = Join-Path $backendRoot '.env'

if (-not (Test-Path $logDir)) {
  New-Item -Path $logDir -ItemType Directory -Force | Out-Null
}

function Write-Log {
  param([string]$Message)
  $line = "[{0}] {1}" -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $Message
  $line | Tee-Object -FilePath $logFile -Append
}

function Get-EnvMap {
  param([string]$Path)
  $map = @{}
  if (-not (Test-Path $Path)) {
    throw ".env file not found at $Path"
  }

  Get-Content $Path | ForEach-Object {
    $line = $_.Trim()
    if (-not $line -or $line.StartsWith('#')) {
      return
    }
    if ($line -match '^\s*([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)\s*$') {
      $key = $matches[1]
      $value = $matches[2].Trim()
      if (($value.StartsWith('"') -and $value.EndsWith('"')) -or ($value.StartsWith("'") -and $value.EndsWith("'"))) {
        $value = $value.Substring(1, $value.Length - 2)
      }
      $map[$key] = $value
    }
  }
  return $map
}

function Get-MapValue {
  param(
    [hashtable]$Map,
    [string]$Key,
    [string]$DefaultValue
  )

  if ($Map.ContainsKey($Key) -and $null -ne $Map[$Key] -and [string]$Map[$Key] -ne '') {
    return [string]$Map[$Key]
  }
  return $DefaultValue
}

function Test-PortOpen {
  param(
    [string]$HostName,
    [int]$Port,
    [int]$TimeoutMs = 1000
  )

  $client = New-Object System.Net.Sockets.TcpClient
  try {
    $async = $client.BeginConnect($HostName, $Port, $null, $null)
    if (-not $async.AsyncWaitHandle.WaitOne($TimeoutMs, $false)) {
      return $false
    }
    $client.EndConnect($async) | Out-Null
    return $true
  } catch {
    return $false
  } finally {
    $client.Close()
  }
}

function Resolve-MySqlIniPath {
  $candidates = @(
    (Join-Path $env:USERPROFILE 'scoop\persist\mysql-lts\my.ini'),
    (Join-Path $env:USERPROFILE 'scoop\apps\mysql-lts\current\my.ini')
  )

  foreach ($path in $candidates) {
    if (Test-Path $path) {
      return (Resolve-Path $path).Path
    }
  }
  return $null
}

try {
  Write-Log "Starting backend bootstrap script."
  $envMap = Get-EnvMap -Path $envPath

  $dbHost = Get-MapValue -Map $envMap -Key 'DB_HOST' -DefaultValue '127.0.0.1'
  $dbPort = [int](Get-MapValue -Map $envMap -Key 'DB_PORT' -DefaultValue '3306')
  $dbDatabase = Get-MapValue -Map $envMap -Key 'DB_DATABASE' -DefaultValue 'wms_capacity'
  $dbUsername = Get-MapValue -Map $envMap -Key 'DB_USERNAME' -DefaultValue 'root'
  $dbPassword = Get-MapValue -Map $envMap -Key 'DB_PASSWORD' -DefaultValue ''

  $isLocalDb = @('127.0.0.1', 'localhost') -contains $dbHost
  if ($isLocalDb) {
    if (-not (Test-PortOpen -HostName $dbHost -Port $dbPort)) {
      Write-Log "MySQL is not listening on $dbHost`:$dbPort. Attempting to start mysqld."
      $mysqldCmd = Get-Command mysqld -ErrorAction SilentlyContinue
      if (-not $mysqldCmd) {
        throw "mysqld command not found. Install/start MySQL first."
      }

      $myIniPath = Resolve-MySqlIniPath
      $startArgs = @()
      if ($myIniPath) {
        $startArgs += "--defaults-file=$myIniPath"
        Write-Log "Using MySQL config file: $myIniPath"
      } else {
        Write-Log "MySQL config file not found in Scoop default paths. Starting mysqld with defaults."
      }

      $mysqlProcess = Start-Process -FilePath $mysqldCmd.Source -ArgumentList $startArgs -WindowStyle Hidden -PassThru
      Write-Log "mysqld started with PID $($mysqlProcess.Id). Waiting for port readiness..."

      $ready = $false
      $deadline = (Get-Date).AddSeconds(25)
      while ((Get-Date) -lt $deadline) {
        if (Test-PortOpen -HostName $dbHost -Port $dbPort -TimeoutMs 1000) {
          $ready = $true
          break
        }
        Start-Sleep -Milliseconds 500
      }

      if (-not $ready) {
        throw "MySQL did not become ready on $dbHost`:$dbPort within 25 seconds."
      }
    } else {
      Write-Log "MySQL already listening on $dbHost`:$dbPort."
    }
  } else {
    Write-Log "DB_HOST=$dbHost is remote. Skipping local mysqld startup."
  }

  $mysqlCmd = Get-Command mysql -ErrorAction SilentlyContinue
  if ($mysqlCmd -and $dbDatabase -match '^[A-Za-z0-9_]+$') {
    Write-Log "Ensuring database '$dbDatabase' exists."
    $createDbSql = 'CREATE DATABASE IF NOT EXISTS `' + $dbDatabase + '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
    $mysqlArgs = @('-h', $dbHost, '-P', "$dbPort", '-u', $dbUsername)
    if ($dbPassword) {
      $mysqlArgs += "-p$dbPassword"
    }
    & $mysqlCmd.Source @mysqlArgs -e $createDbSql 2>&1 | Tee-Object -FilePath $logFile -Append
    if ($LASTEXITCODE -ne 0) {
      throw "Failed to ensure database '$dbDatabase' exists."
    }
  } else {
    Write-Log "Skipping database creation check (mysql command missing or DB name is not safe)."
  }

  Push-Location $backendRoot
  try {
    Write-Log 'Running migrations (php artisan migrate --force).'
    & php artisan migrate --force 2>&1 | Tee-Object -FilePath $logFile -Append
    if ($LASTEXITCODE -ne 0) {
      throw 'php artisan migrate failed.'
    }

    Write-Log 'Starting Laravel API server at http://127.0.0.1:8000'
    & php artisan serve --host=127.0.0.1 --port=8000 2>&1 | Tee-Object -FilePath $logFile -Append
    if ($LASTEXITCODE -ne 0) {
      throw 'php artisan serve exited unexpectedly.'
    }
  } finally {
    Pop-Location
  }
} catch {
  Write-Log ("ERROR: " + $_.Exception.Message)
  Write-Error $_.Exception.Message
  exit 1
}
