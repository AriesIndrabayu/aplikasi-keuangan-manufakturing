<?php

declare(strict_types=1);

namespace App\Services\Authorization;

use App\Models\User;
use App\Services\Authorization\Contracts\AuthorizationServiceInterface;

final class AuthorizationService implements AuthorizationServiceInterface
{
    public function hasPermission(
        User $user,
        string $permissionCode
    ): bool {
        if ($user->is_developer) {
            return true;
        }

        if (
            $user->roles()
                ->where('code', 'SUPER_ADMIN')
                ->exists()
        ) {
            return true;
        }

        return $user->roles()
            ->whereHas(
                'permissions',
                fn ($query) => $query->where('code', $permissionCode)
            )
            ->exists();
    }
}
