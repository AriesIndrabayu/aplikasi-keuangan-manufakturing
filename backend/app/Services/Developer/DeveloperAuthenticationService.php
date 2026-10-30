<?php

namespace App\Services\Developer;

use App\Models\DeveloperCredential;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class DeveloperAuthenticationService
{
    /**
     * Authenticate a developer using developer identifier and password.
     *
     * @return array{
     *     id: int,
     *     identifier: string,
     *     name: string,
     *     authenticated: bool
     * }
     */
    public function authenticate(string $developerKey, string $password): array
    {
        $credential = DeveloperCredential::query()
            ->where('developer_key', $developerKey)
            ->first();

        if (
            $credential === null ||
            ! $credential->is_active ||
            ! Hash::check($password, $credential->password)
        ) {
            throw new UnauthorizedHttpException(
                'Bearer',
                'The provided developer credentials are invalid.'
            );
        }

        $credential->forceFill([
            'last_authenticated_at' => now(),
        ])->save();

        return [
            'id' => $credential->id,
            'identifier' => $credential->developer_key,
            'name' => $credential->name,
            'authenticated' => true,
        ];
    }
}
