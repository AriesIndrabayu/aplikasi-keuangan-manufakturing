<?php

namespace App\Http\Middleware;

use App\Exceptions\Api\DeveloperSecurityException;
use App\Support\Security\DeveloperSignatureVerifier;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDeveloperB2B
{
    public function __construct(
        private DeveloperSignatureVerifier $verifier,
    ) {}

    /**
     * Authenticate an incoming Developer-to-Tenant B2B request.
     */
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        try {
            // DeveloperSignatureVerifier::verify($request);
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
