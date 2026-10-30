<?php

namespace App\Http\Middleware;

use App\Exceptions\Api\BusinessException;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeveloperAccount
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        /*
         * Authentication tetap menjadi tanggung jawab AUTH-JWT.
         *
         * Guard ini hanya memastikan authenticated user
         * merupakan Developer Account.
         */
        if ($user === null) {
            throw new AuthenticationException(
                'Authentication required.'
            );
        }

        /*
         * Developer Account tidak menggunakan RBAC.
         *
         * Identity developer ditentukan secara eksklusif
         * melalui users.is_developer = true.
         */
        if (! $user->is_developer) {
            throw new BusinessException(
                errorCode: 'DEVELOPER_ACCESS_REQUIRED',
                status: 403,
            );
        }

        return $next($request);
    }
}
