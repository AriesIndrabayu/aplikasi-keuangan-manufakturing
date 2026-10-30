<?php

namespace App\Services\Authorization;

use App\Mail\SuperAdminWelcomeMail;
use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\User\UserIntegrityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SuperAdminBootstrapService
{
    public function __construct(
        private readonly UserIntegrityService $integrityService,
    ) {}

    /**
     * Create a Super Admin account.
     *
     * Flow:
     * 1. Validate unique email and NIP.
     * 2. Ensure Super Admin role exists.
     * 3. Generate random password.
     * 4. Create user with temporary ECRT.
     * 5. Generate final User ECRT.
     * 6. Assign Super Admin role.
     * 7. Grant all permissions.
     * 8. Grant all menus.
     * 9. Send generated password by email.
     */
    public function execute(array $data): User
    {
        $this->validateUniqueIdentity($data);

        $password = Str::random(64);

        $user = DB::transaction(function () use ($data, $password): User {
            $role = $this->ensureSuperAdminRole();

            /*
            * ECRT membutuhkan ID dan created_at.
            *
            * Karena ID baru tersedia setelah INSERT,
            * user dibuat terlebih dahulu menggunakan temporary ECRT.
            */

            $user = new User;

            $user->forceFill([
                'nip' => $data['nip'],
                'name' => $data['name'],
                'email' => $data['email'],
                'password_hash' => $password,
                'is_developer' => false,
                'is_blocked' => false,
                'ecrt' => 'pending',
            ]);

            $user->save();

            /*
            |--------------------------------------------------------------------------
            | Generate User ECRT
            |--------------------------------------------------------------------------
            |
            | ECRT dihitung setelah User tersimpan sehingga seluruh security-sensitive
            | attributes telah memiliki state final, termasuk:
            |
            | - id
            | - email
            | - password_hash
            | - is_blocked
            | - is_developer
            | - developer_seed
            | - created_at
            |
            */

            $this->integrityService->refresh($user);

            $user->save();

            /*
             * Assign Super Admin role.
             */
            $user->roles()->syncWithoutDetaching([
                $role->id,
            ]);

            /*
             * Super Admin selalu mendapatkan seluruh permission.
             */
            $role->permissions()->sync(
                Permission::query()->pluck('id')->all()
            );

            /*
             * Super Admin selalu mendapatkan seluruh menu.
             */
            $role->menus()->sync(
                Menu::query()->pluck('id')->all()
            );

            return $user->fresh();
        });

        /*
        * Transaction database sudah COMMIT.
        *
        * Email diproses melalui queue sehingga tidak
        * menahan response HTTP.
        */
        Mail::to($user->email)
            ->queue(
                new SuperAdminWelcomeMail(
                    $user,
                    $password
                )
            );

        return $user;
    }

    /**
     * Validate unique user identity.
     */
    private function validateUniqueIdentity(array $data): void
    {
        if (
            User::query()
                ->where('email', $data['email'])
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'email' => ['Email sudah digunakan.'],
            ]);
        }

        if (
            User::query()
                ->where('nip', $data['nip'])
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'nip' => ['NIP sudah digunakan.'],
            ]);
        }
    }

    /**
     * Ensure the immutable Super Admin role exists.
     */
    private function ensureSuperAdminRole(): Role
    {
        return Role::query()->firstOrCreate(
            ['code' => 'SUPER_ADMIN'],
            [
                'name' => 'Super Admin',
                'description' => 'Full system access.',
            ]
        );
    }

    public function delete(User $user): void
    {
        if (! $user->roles()->where('code', 'SUPER_ADMIN')->exists()) {
            throw ValidationException::withMessages([
                'user' => ['User bukan merupakan akun Super Admin.'],
            ]);
        }

        DB::transaction(function () use ($user): void {
            // Lepaskan seluruh role Super Admin.
            $user->roles()->detach();

            // Hapus akun Super Admin.
            $user->delete();
        });
    }
}
