<?php

namespace App\Services\Developer;

use App\Models\User;
use App\Services\User\UserIntegrityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeveloperSeedService
{
    public function __construct(
        private readonly UserIntegrityService $integrityService,
    ) {}

    /**
     * Provision a developer account.
     *
     * This operation must only be reachable through
     * Developer Credential authenticated requests.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): User
    {
        /*
         * Prevent duplicate developer account.
         *
         * Sistem hanya menggunakan satu akun developer
         * privileged untuk maintenance.
         */
        if (User::query()->where('is_developer', true)->exists()) {
            throw ValidationException::withMessages([
                'developer' => [
                    'Developer account already exists.',
                ],
            ]);
        }

        /*
         * Pastikan NIP dan email belum digunakan
         * oleh user lain.
         */
        if (
            User::query()
                ->where('nip', $data['nip'])
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'nip' => [
                    'NIP sudah digunakan.',
                ],
            ]);
        }

        if (
            User::query()
                ->where('email', $data['email'])
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'email' => [
                    'Email sudah digunakan.',
                ],
            ]);
        }

        /*
         * Provision developer account dalam satu transaction.
         */
        $user = DB::transaction(function () use ($data): User {
            $user = new User;

            $user->nip = $data['nip'];
            $user->name = $data['name'];
            $user->email = $data['email'];
            $user->password_hash = $data['password'];
            $user->is_developer = true;

            /*
             * ECRT harus sudah tersedia sebelum INSERT,
             * karena kolom users.ecrt NOT NULL tanpa default.
             *
             * Untuk mendapatkan ECRT yang memasukkan ID,
             * proses dilakukan dua tahap:
             * 1. INSERT dengan placeholder
             * 2. refresh ECRT setelah ID tersedia
             * 3. UPDATE ECRT
             */
            $user->ecrt = 'pending';

            $user->save();

            $this->integrityService->refresh($user);

            $user->save();

            return $user;
        });

        /*
         * Developer account tidak diberi role.
         *
         * Authorization developer berjalan melalui
         * is_developer=true, bukan RBAC.
         */
        return $user->fresh();
    }
}
