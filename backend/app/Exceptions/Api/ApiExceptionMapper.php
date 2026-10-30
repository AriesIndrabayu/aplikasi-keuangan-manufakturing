<?php

namespace App\Exceptions\Api;

use App\Support\Api\ApiResponse;
use App\Support\Api\ValidationMessageResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenBlacklistedException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Throwable;

class ApiExceptionMapper
{
    public function __construct(
        private ApiResponse $response,
        private ValidationMessageResolver $validationMessageResolver,
    ) {}

    public function render(Throwable $exception): ?JsonResponse
    {
        if ($exception instanceof DeveloperSecurityException) {
            return $this->response->error(
                code: $exception->errorCode(),
                status: $exception->status(),
            );
        }

        if ($exception instanceof BadRequestException) {
            return $this->response->error(
                code: $exception->errorCode(),
                status: $exception->status(),
            );
        }

        if ($exception instanceof ConflictException) {
            return $this->response->error(
                code: $exception->errorCode(),
                status: $exception->status(),
                replacements: $exception->replacements(),
            );
        }

        if ($exception instanceof BusinessException) {
            return $this->response->error(
                code: $exception->errorCode(),
                status: $exception->status(),
                replacements: $exception->replacements(),
            );
        }

        if ($exception instanceof UnauthorizedHttpException) {
            return $this->response->error(
                code: 'UNAUTHENTICATED',
                status: 401,
            );
        }

        if ($exception instanceof AuthenticationException) {
            return $this->response->error(
                code: 'UNAUTHENTICATED',
                status: 401,
            );
        }

        if ($exception instanceof TokenBlacklistedException) {
            return $this->response->error(
                code: 'UNAUTHENTICATED',
                status: 401,
            );
        }

        if ($exception instanceof JWTException) {
            return $this->response->error(
                code: 'UNAUTHENTICATED',
                status: 401,
            );
        }

        if ($exception instanceof AuthorizationException) {
            return $this->response->error(
                code: 'FORBIDDEN',
                status: 403,
            );
        }

        if ($exception instanceof AccessDeniedHttpException) {
            return $this->response->error(
                code: 'FORBIDDEN',
                status: 403,
            );
        }

        if ($exception instanceof ModelNotFoundException) {
            return $this->response->error(
                code: 'RESOURCE_NOT_FOUND',
                status: 404,
            );
        }

        if ($exception instanceof NotFoundHttpException) {
            return $this->response->error(
                code: 'RESOURCE_NOT_FOUND',
                status: 404,
            );
        }

        if ($exception instanceof MethodNotAllowedHttpException) {
            return $this->response->error(
                code: 'METHOD_NOT_ALLOWED',
                status: 405,
            );
        }

        if ($exception instanceof ValidationException) {
            return $this->response->error(
                code: 'VALIDATION_ERROR',
                status: 422,
                details: $this->validationMessageResolver->resolve(
                    $exception->validator
                ),
            );
        }

        if ($exception instanceof TooManyRequestsHttpException) {
            $retryAfter = $exception->getHeaders()['Retry-After'] ?? null;

            return $this->response->error(
                code: 'RATE_LIMIT_EXCEEDED',
                status: 429,
                headers: $retryAfter !== null
                    ? ['Retry-After' => $retryAfter]
                    : [],
            );
        }

        if (
            $exception instanceof HttpException
            && $exception->getStatusCode() === 502
        ) {
            return $this->response->error(
                code: 'BAD_GATEWAY',
                status: 502,
            );
        }

        if (
            $exception instanceof HttpException
            && $exception->getStatusCode() === 503
        ) {
            return $this->response->error(
                code: 'SERVICE_UNAVAILABLE',
                status: 503,
            );
        }

        if (
            $exception instanceof HttpException
            && $exception->getStatusCode() === 504
        ) {
            return $this->response->error(
                code: 'GATEWAY_TIMEOUT',
                status: 504,
            );
        }

        return $this->response->error(
            code: 'INTERNAL_SERVER_ERROR',
            status: 500,
        );
    }

    public function forbidden(): JsonResponse
    {
        return $this->response->error(
            code: 'FORBIDDEN',
            status: 403,
        );
    }

    public function notFound(): JsonResponse
    {
        return $this->response->error(
            code: 'RESOURCE_NOT_FOUND',
            status: 404,
        );
    }

    public function methodNotAllowed(): JsonResponse
    {
        return $this->response->error(
            code: 'METHOD_NOT_ALLOWED',
            status: 405,
        );
    }
}
