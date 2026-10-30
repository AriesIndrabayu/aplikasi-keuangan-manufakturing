<?php

namespace App\Http\Middleware;

use App\Exceptions\Api\DeveloperSecurityException;
use App\Support\Security\DeveloperSignatureVerifier;
use Closure;
use Illuminate\Http\Request;
// use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class DeveloperSignatureMiddleware
{
    public function __construct(
        private DeveloperSignatureVerifier $verifier,
    ) {}

    public function handle(
        Request $request,
        Closure $next
    ): Response {
        try {
            $this->verifier->verify($request);
        } catch (\InvalidArgumentException $exception) {
            throw new DeveloperSecurityException(
                $exception->getMessage(),
                previous: $exception,
            );
        }

        return $next($request);
    }
}
