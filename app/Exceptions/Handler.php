<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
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

        // API contract (docs/07-API-CONTRACT.md): errors are JSON with a
        // stable `code`. Web requests keep Laravel's default HTML handling.
        $this->renderable(function (Throwable $e, $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            [$status, $code, $message] = $this->apiErrorInfo($e);

            $payload = ['code' => $code, 'message' => $message];

            if ($e instanceof ValidationException) {
                $payload['errors'] = $e->errors();
            }

            $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];
            if ($status === 429 && isset($headers['Retry-After'])) {
                $payload['details'] = ['retry_after' => (int) $headers['Retry-After']];
            }

            return response()->json($payload, $status, $headers);
        });
    }

    /**
     * @return array{0: int, 1: string, 2: string}
     */
    private function apiErrorInfo(Throwable $e): array
    {
        $messages = [
            401 => 'Unauthenticated.',
            403 => 'This action is unauthorized.',
            404 => 'Data tidak ditemukan.',
            409 => 'Status data tidak mengizinkan aksi ini.',
            422 => 'Data yang diberikan tidak valid.',
            429 => 'Terlalu banyak request.',
        ];

        if ($e instanceof ValidationException) {
            $status = 422;
        } elseif ($e instanceof AuthenticationException) {
            $status = 401;
        } elseif ($e instanceof AuthorizationException) {
            $status = 403;
        } elseif ($e instanceof ModelNotFoundException) {
            $status = 404;
        } elseif (method_exists($e, 'status') && is_callable([$e, 'status'])) {
            $status = (int) $e->status();
        } elseif ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
        } else {
            $status = 500;
        }

        $codes = [
            401 => 'unauthenticated',
            403 => 'forbidden',
            404 => 'not_found',
            409 => 'invalid_state',
            422 => 'validation_failed',
            429 => 'too_many_requests',
        ];

        $message = trim($e->getMessage()) !== ''
            ? $e->getMessage()
            : ($messages[$status] ?? 'Terjadi kesalahan.');

        // ModelNotFoundException is converted to NotFoundHttpException
        // before renderable callbacks run, so key off the status instead
        // of leaking the internal model name in the message.
        if ($status === 404) {
            $message = $messages[404];
        }

        return [$status, $codes[$status] ?? 'error', $message];
    }
}
