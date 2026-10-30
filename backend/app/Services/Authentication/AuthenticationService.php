<?php

namespace App\Services\Authentication;

use App\Exceptions\Api\BusinessException;
use App\Models\User;
use App\Services\Authentication\Contracts\AuthenticationServiceInterface;
use App\Services\User\UserIntegrityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class AuthenticationService implements AuthenticationServiceInterface
{
    public function __construct(
        private readonly UserIntegrityService $userIntegrityService,
    ) {}

    /**
     * Authenticate application user.
     *
     * All application accounts use the users table.
     *
     * Developer account:
     *     is_developer = true
     *
     * Application account:
     *     is_developer = false
     */
    public function login(
        string $identifier,
        string $password
    ): array {
        $user = User::query()
            ->where(function ($query) use ($identifier) {
                $query
                    ->where('email', $identifier)
                    ->orWhere('nip', $identifier);
            })
            ->first();

        /*
        |--------------------------------------------------------------------------
        | Credential validation
        |--------------------------------------------------------------------------
        */

        if (
            $user === null
            || ! Hash::check(
                $password,
                $user->password_hash
            )
        ) {
            throw new BusinessException(
                errorCode: 'AUTH_INVALID_CREDENTIALS',
                status: 401,
                message: 'Email/NIP atau password tidak valid.',
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Account status
        |--------------------------------------------------------------------------
        */

        if ($user->is_blocked) {
            throw new BusinessException(
                errorCode: 'AUTH_ACCOUNT_BLOCKED',
                status: 401,
                message: 'Akun tidak dapat digunakan untuk autentikasi.',
            );
        }

        /*
        |--------------------------------------------------------------------------
        | User ECRT
        |--------------------------------------------------------------------------
        |
        | Prevent direct database tampering against security-sensitive
        | user attributes.
        |
        */

        if (! $this->userIntegrityService->validate($user)) {
            throw new BusinessException(
                errorCode: 'AUTH_INTEGRITY_INVALID',
                status: 401,
                message: 'Akun tidak dapat digunakan untuk autentikasi.',
            );
        }

        /*
        |--------------------------------------------------------------------------
        | JWT
        |--------------------------------------------------------------------------
        */
        $token = JWTAuth::fromUser($user);

        /*
        |--------------------------------------------------------------------------
        | Login audit
        |--------------------------------------------------------------------------
        */

        $user->forceFill([
            'last_login_at' => now(),
        ])->save();

        return [
            'token' => $token,
            'expires_in' => JWTAuth::factory()->getTTL() * 60,
            'user' => $user->fresh(),
        ];
    }

    public function refresh(): array
    {
        $token = request()->bearerToken();

        if ($token === null) {
            throw new BusinessException(
                errorCode: 'UNAUTHENTICATED',
                status: 401,
                message: 'Authentication token is required.',
            );
        }

        JWTAuth::setToken($token);

        $newToken = JWTAuth::refresh();

        return [
            'token' => $newToken,
            'expires_in' => JWTAuth::factory()->getTTL() * 60,
        ];
    }

    public function logout(): void
    {
        $token = request()->bearerToken();

        if ($token === null) {
            throw new BusinessException(
                errorCode: 'UNAUTHENTICATED',
                status: 401,
                message: 'Authentication token is required.',
            );
        }

        JWTAuth::setToken($token);

        JWTAuth::invalidate();

        JWTAuth::unsetToken();
    }

    public function changePassword(
        string $currentPassword,
        string $newPassword,
    ): void {
        /** @var User|null $user */
        $user = auth('api')->user();

        if ($user === null) {
            throw new BusinessException(
                errorCode: 'UNAUTHENTICATED',
                status: 401,
                message: 'Autentikasi diperlukan.',
            );
        }

        if (! Hash::check(
            $currentPassword,
            $user->password_hash
        )) {
            throw new BusinessException(
                errorCode: 'PASSWORD_CURRENT_INVALID',
                status: 422,
                message: 'Password lama tidak valid.',
            );
        }

        if (Hash::check(
            $newPassword,
            $user->password_hash
        )) {
            throw new BusinessException(
                errorCode: 'PASSWORD_SAME_AS_CURRENT',
                status: 422,
                message: 'Password baru harus berbeda dengan password lama.',
            );
        }

        // $user->password_hash = $newPassword;
        // $user->save();

        // $this->userIntegrityService->refresh($user);
        DB::transaction(function () use (
            $user,
            $newPassword
        ): void {
            $user->password_hash = $newPassword;
            $user->save();

            $this->userIntegrityService->refresh($user);
            $user->save();
        });

        // Email akan ditambahkan pada tahap email notification.
    }
}
