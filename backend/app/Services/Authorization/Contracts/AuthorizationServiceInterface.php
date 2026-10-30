<?php

declare(strict_types=1);

namespace App\Services\Authorization\Contracts;

use App\Models\User;

interface AuthorizationServiceInterface
{
    public function hasPermission(
        User $user,
        string $permissionCode
    ): bool;
}
