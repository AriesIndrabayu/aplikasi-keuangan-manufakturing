<?php

namespace App\Services\Authentication\Contracts;

use App\Models\User;

interface AuthenticationServiceInterface
{
    /**
     * Authenticate a regular application user and issue a JWT.
     *
     * @return array{
     *     token: string,
     *     user: User
     * }
     */
    public function login(
        string $identifier,
        string $password
    ): array;

    public function refresh(): array;

    public function logout(): void;

    public function changePassword(
        string $currentPassword,
        string $newPassword,
    ): void;
}
