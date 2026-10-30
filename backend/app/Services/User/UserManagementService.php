<?php

namespace App\Services\User;

use App\Exceptions\Api\BusinessException;
use App\Mail\UserWelcomeMail;
use App\Models\Role;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\User\Contracts\UserManagementServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class UserManagementService implements UserManagementServiceInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $repository,
        private readonly UserIntegrityService $integrityService,
    ) {}

    public function findById(int $id): ?User
    {
        return $this->repository->findById($id);
    }

    public function findByNip(string $nip): ?User
    {
        return $this->repository->findByNip($nip);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->repository->findByEmail($email);
    }

    public function paginateUsers(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return $this->repository->paginateUsers($perPage, $search);
    }

    public function create(array $data): User
    {
        $password = Str::random(64);

        $user = DB::transaction(function () use ($data, $password): User {
            $user = $this->repository->create([
                'nip' => $data['nip'],
                'name' => $data['name'],
                'email' => $data['email'],
                'password_hash' => $password,
                'is_developer' => false,
                'is_blocked' => false,
                'ecrt' => 'pending',
            ]);

            $this->integrityService->refresh($user);

            $user->save();

            return $user->fresh();
        });

        /*
         * Email dikirim setelah transaction database commit.
         * Proses pengiriman berjalan melalui queue sehingga
         * tidak menahan response API.
         */
        Mail::to($user->email)
            ->queue(
                (new UserWelcomeMail(
                    $user,
                    $password
                ))->afterCommit()
            );

        return $user;
    }

    public function update(User $user, array $data): User
    {
        /*
         * is_developer merupakan privileged attribute.
         *
         * User Management tidak boleh mengubah status developer.
         */
        unset($data['is_developer']);

        /*
         * Developer account tidak boleh dimodifikasi melalui
         * User Management biasa.
         */
        if ($user->is_developer) {
            throw new BusinessException(
                errorCode: 'DEVELOPER_ACCOUNT_PROTECTED',
                status: 403,
            );
        }

        $user = $this->repository->update($user, $data);

        $this->integrityService->refresh($user);

        $user->save();

        return $user->fresh();
    }

    public function delete(User $user): void
    {
        /*
         * Developer account merupakan akun privileged dan tidak
         * boleh dihapus melalui User Management.
         */
        if ($user->is_developer) {
            throw new BusinessException(
                errorCode: 'DEVELOPER_ACCOUNT_PROTECTED',
                status: 403,
            );
        }

        $this->repository->delete($user);
    }

    public function assignRole(User $user, int $roleId): User
    {
        /*
         * Developer account tidak menggunakan RBAC.
         *
         * Role developer tidak boleh dikelola melalui
         * User Management biasa.
         */
        if ($user->is_developer) {
            throw new BusinessException(
                errorCode: 'DEVELOPER_ACCOUNT_PROTECTED',
                status: 403,
            );
        }

        /*
        * SUPER_ADMIN merupakan reserved role.
        *
        * Role ini hanya boleh diberikan melalui
        * mekanisme Super Admin Bootstrap.
        */
        $this->ensureRoleIsNotSuperAdmin($roleId);

        $this->repository->assignRole($user, $roleId);

        return $this->repository->loadRoles($user);
    }

    public function removeRole(User $user, int $roleId): User
    {
        /*
         * Developer account tidak menggunakan RBAC.
         *
         * Role developer tidak boleh dikelola melalui
         * User Management biasa.
         */
        if ($user->is_developer) {
            throw new BusinessException(
                errorCode: 'DEVELOPER_ACCOUNT_PROTECTED',
                status: 403,
            );
        }

        /*
         * SUPER_ADMIN merupakan reserved role.
         *
         * Role ini hanya boleh dikelola melalui
         * mekanisme Super Admin Bootstrap.
         */
        $this->ensureRoleIsNotSuperAdmin($roleId);

        $this->repository->removeRole($user, $roleId);

        return $this->repository->loadRoles($user);
    }

    public function syncRoles(User $user, array $roleIds): User
    {
        /*
         * Developer account tidak menggunakan RBAC.
         *
         * Role developer tidak boleh dikelola melalui
         * User Management biasa.
         */
        if ($user->is_developer) {
            throw new BusinessException(
                errorCode: 'DEVELOPER_ACCOUNT_PROTECTED',
                status: 403,
            );
        }

        /*
         * SUPER_ADMIN merupakan reserved role.
         *
         * Role ini hanya boleh dikelola melalui
         * mekanisme Super Admin Bootstrap.
         */
        $this->ensureRolesAreNotSuperAdmin($roleIds);

        $this->repository->syncRoles($user, $roleIds);

        return $this->repository->loadRoles($user);
    }

    public function loadRoles(User $user): User
    {
        return $this->repository->loadRoles($user);
    }

    private function ensureRoleIsNotSuperAdmin(int $roleId): void
    {
        $role = Role::query()->find($roleId);

        if ($role?->code === 'SUPER_ADMIN') {
            throw new BusinessException(
                errorCode: 'SUPER_ADMIN_ROLE_PROTECTED',
                status: 403,
            );
        }
    }

    private function ensureRolesAreNotSuperAdmin(array $roleIds): void
    {
        $hasSuperAdmin = Role::query()
            ->whereIn('id', $roleIds)
            ->where('code', 'SUPER_ADMIN')
            ->exists();

        if ($hasSuperAdmin) {
            throw new BusinessException(
                errorCode: 'SUPER_ADMIN_ROLE_PROTECTED',
                status: 403,
            );
        }
    }
}
