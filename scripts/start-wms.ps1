$ErrorActionPreference = 'Stop'
Set-StrictMode -Version Latest

$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$projectRoot = (Resolve-Path (Join-Path $scriptDir '..')).Path
$backendHost = '127.0.0.1'
$backendPort = 8000
$frontendPort = 3000
$waitSeconds = 60

function Write-Status {
  param([string]$Message)
  $timestamp = Get-Date -Format 'yyyy-MM-dd HH:mm:ss'
  Write-Host "[$timestamp] $Message"
}

function Require-Command {
  param([string]$Name)
  $command = Get-Command $Name -ErrorAction SilentlyContinue
  if (-not $command) {
    throw "Required command '$Name' is missing. Please install/configure it first."
  }
  return $command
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

function Get-PortOwners {
  param([int]$Port)
  try {
    $connections = Get-NetTCPConnection -LocalPort $Port -ErrorAction Stop | Select-Object -Unique OwningProcess
    if (-not $connections) {
      return ''
    }
    $owners = @()
    foreach ($conn in $connections) {
      try {
        $proc = Get-Process -Id $conn.OwningProcess -ErrorAction Stop
        $owners += "$($proc.ProcessName)(PID=$($proc.Id))"
      } catch {
        $owners += "PID=$($conn.OwningProcess)"
      }
    }
    return ($owners -join ', ')
  } catch {
    return ''
  }
}

try {
  Write-Status "WMS launcher started."
  Write-Status "Project root: $projectRoot"

  Require-Command -Name 'npm' | Out-Null
  Require-Command -Name 'php' | Out-Null
  Require-Command -Name 'mysql' | Out-Null
  Require-Command -Name 'mysqld' | Out-Null
  Write-Status "Dependency checks passed: npm/php/mysql/mysqld."

  if (Test-PortOpen -HostName $backendHost -Port $backendPort) {
    $owners = Get-PortOwners -Port $backendPort
    if ($owners) {
      Write-Status "Backend port $backendPort already in use by $owners."
    } else {
      Write-Status "Backend port $backendPort already in use."
    }
  }

  $backendCmd = "Set-Location -LiteralPath '$projectRoot'; npm run dev:backend"
  Write-Status "Starting backend window..."
  Start-Process -FilePath 'powershell.exe' -ArgumentList @('-NoExit', '-ExecutionPolicy', 'Bypass', '-Command', $backendCmd) -WorkingDirectory $projectRoot | Out-Null

  Write-Status "Waiting for backend readiness on http://$backendHost`:$backendPort (timeout ${waitSeconds}s)..."
  $deadline = (Get-Date).AddSeconds($waitSeconds)
  $ready = $false
  while ((Get-Date) -lt $deadline) {
    if (Test-PortOpen -HostName $backendHost -Port $backendPort -TimeoutMs 1000) {
      $ready = $true
      break
    }
    Start-Sleep -Milliseconds 500
  }

  if (-not $ready) {
    $owners = Get-PortOwners -Port $backendPort
    if ($owners) {
      Write-Status "Backend failed to become ready in ${waitSeconds}s. Current port owners: $owners"
    } else {
      Write-Status "Backend failed to become ready in ${waitSeconds}s."
    }
    throw "Backend startup timeout."
  }
  Write-Status "Backend is reachable on port $backendPort."

  if (Test-PortOpen -HostName $backendHost -Port $frontendPort) {
    $owners = Get-PortOwners -Port $frontendPort
    if ($owners) {
      Write-Status "Frontend port $frontendPort already in use by $owners."
    } else {
      Write-Status "Frontend port $frontendPort already in use."
    }
  }

  $frontendCmd = "Set-Location -LiteralPath '$projectRoot'; npm run dev -- --host 127.0.0.1"
  Write-Status "Starting frontend window..."
  Start-Process -FilePath 'powershell.exe' -ArgumentList @('-NoExit', '-ExecutionPolicy', 'Bypass', '-Command', $frontendCmd) -WorkingDirectory $projectRoot | Out-Null

  Write-Status "Launcher finished. Backend: http://$backendHost`:$backendPort  Frontend: http://$backendHost`:$frontendPort"
  exit 0
} catch {
  Write-Status ("ERROR: " + $_.Exception.Message)
  exit 1
}
