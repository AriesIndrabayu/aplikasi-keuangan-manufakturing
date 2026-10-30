<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\User;

use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * Only explicitly approved API fields are exposed.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isDeveloper = (bool) $this->is_developer;

        $isSuperAdmin = ! $isDeveloper
            && $this->roles()
                ->where('code', 'SUPER_ADMIN')
                ->exists();

        if ($isDeveloper || $isSuperAdmin) {
            $permissions = Permission::query()
                ->orderBy('code')
                ->pluck('code')
                ->values();
        } else {
            $permissions = $this->roles()
                ->with('permissions:id,code')
                ->get()
                ->flatMap(
                    fn ($role) => $role->permissions->pluck('code')
                )
                ->unique()
                ->sort()
                ->values();
        }

        return [
            'id' => $this->id,
            'nip' => $this->nip,
            'name' => $this->name,
            'email' => $this->email,
            'is_blocked' => (bool) $this->is_blocked,

            'is_developer' => $isDeveloper,
            'is_super_admin' => $isSuperAdmin,

            'roles' => $this->whenLoaded(
                'roles',
                fn () => $this->roles->map(
                    fn ($role) => [
                        'id' => $role->id,
                        'code' => $role->code,
                        'name' => $role->name,
                    ]
                )->values()
            ),

            'permissions' => $permissions,
        ];
    }
}
