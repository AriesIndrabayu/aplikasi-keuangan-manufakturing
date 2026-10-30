<?php

namespace App\Services\Developer;

use App\Models\DeveloperCredential;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class DeveloperCredentialBootstrapService
{
    /**
     * Bootstrap Developer Credential.
     *
     * Endpoint ini hanya digunakan untuk initial provisioning.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): DeveloperCredential
    {
        if (
            DeveloperCredential::query()
                ->where('developer_key', $data['developer_key'])
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'developer_key' => [
                    'Developer credential sudah ada.',
                ],
            ]);
        }

        if (
            DeveloperCredential::query()->exists()
        ) {
            throw ValidationException::withMessages([
                'developer_credential' => [
                    'Developer credential sudah pernah dibuat.',
                ],
            ]);
        }

        $credential = new DeveloperCredential;

        $credential->forceFill([
            'developer_key' => $data['developer_key'],
            'name' => $data['name'],
            'password' => Hash::make($data['password']),
            'developer_secret' => $data['developer_secret'],
            'is_active' => true,
        ]);

        $credential->save();

        return $credential->fresh();
    }
}
