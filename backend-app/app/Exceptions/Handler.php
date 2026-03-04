<?php

namespace App\Exceptions;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        $this->renderable(function (Throwable $e, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            if ($this->isDatabaseConnectionException($e)) {
                return response()->json([
                    'success' => false,
                    'message' => '数据库服务不可用，请先启动 MySQL 后重试。',
                ], 503);
            }

            return null;
        });
    }

    private function isDatabaseConnectionException(Throwable $e): bool
    {
        $messages = [$e->getMessage()];
        $codes = [(string) $e->getCode()];

        $previous = $e->getPrevious();
        while ($previous) {
            $messages[] = $previous->getMessage();
            $codes[] = (string) $previous->getCode();
            $previous = $previous->getPrevious();
        }

        foreach ($codes as $code) {
            if (in_array($code, ['2002', '1045', '1049'], true)) {
                return true;
            }
        }

        foreach ($messages as $message) {
            if (
                str_contains($message, 'SQLSTATE[HY000] [2002]') ||
                str_contains($message, 'SQLSTATE[HY000] [1045]') ||
                str_contains($message, 'SQLSTATE[HY000] [1049]') ||
                str_contains($message, 'Connection refused') ||
                str_contains($message, 'php_network_getaddresses')
            ) {
                return true;
            }

            if ($e instanceof QueryException && preg_match('/\[(2002|1045|1049)\]/', $message) === 1) {
                return true;
            }
        }

        return false;
    }
}
