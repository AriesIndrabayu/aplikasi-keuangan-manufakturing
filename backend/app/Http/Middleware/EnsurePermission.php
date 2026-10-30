<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Exceptions\Api\BusinessException;
use App\Services\Authorization\Contracts\AuthorizationServiceInterface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePermission
{
    public function __construct(
        private readonly AuthorizationServiceInterface $authorizationService
    ) {}

    public function handle(
        Request $request,
        Closure $next,
        string $permission
    ): Response {
        $user = $request->user();

        if ($user === null) {
            throw new BusinessException(
                'UNAUTHENTICATED',
                401
            );
        }

        if (
            ! $this->authorizationService->hasPermission(
                $user,
                $permission
            )
        ) {
            throw new BusinessException(
                'FORBIDDEN',
                403
            );
        }

        return $next($request);
    }
}
