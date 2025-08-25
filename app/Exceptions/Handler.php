<?php
namespace App\Exceptions;

use App\Traits\ApiResponseTrait;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    use ApiResponseTrait;
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->renderable(function (Throwable $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return $this->handleApiException($e, $request);
            }

            return $this->errorResponse('Server Error', [
                'error' => config('app.debug') ? $e->getMessage() : 'An unexpected error occurred.',
            ], 500);
        });
    }
    private function handleApiException(Throwable $e, $request): JsonResponse
    {
        $error =  null;
//        $error =  config('app.debug') ? $e->getMessage() : 'An unexpected error occurred. Try again later.';

//        if (config('app.debug')) {
//            $error = [
//                'message' => $e->getMessage(),
//                'file' => $e->getFile(),
//                'line' => $e->getLine(),
//                'trace' => $e->getTraceAsString()
//            ];
//        }

        if ($e instanceof ValidationException) {
            return $this->errorResponse('The given data was invalid', $e->errors(), 422);
        }

        if ($e instanceof AuthenticationException) {
            return $this->errorResponse('Unauthenticated', $error, 401);
        }

        if ($e instanceof AuthorizationException) {
            return $this->errorResponse('This action is unauthorized', $error, 403);
        }

        if ($e instanceof ModelNotFoundException) {
            return $this->errorResponse('Record not found', $error, 404);
        }

        if ($e instanceof NotFoundHttpException) {
            return $this->errorResponse('The requested resource was not found', $error, 404);
        }

        if ($e instanceof MethodNotAllowedHttpException) {
            return $this->errorResponse('Method not allowed', $error, 405);
        }

        if ($e instanceof HttpException) {
            return $this->errorResponse('Http exception', $e->getMessage(), $e->getStatusCode());
        }

        if ($e instanceof TokenMismatchException) {
            return $this->errorResponse('Token Mismatch', $error, 422);
        }

        if ($e instanceof QueryException) {
            $errorCode = $e->errorInfo[1];

            if ($errorCode == 1451) {
                return $this->errorResponse('Cannot remove this resource permanently. It is related with any other resource', 409);
            }
        }

        return $this->errorResponse(config('app.debug') ? $e->getMessage() : 'Server Error', $error, 500);
    }
}
