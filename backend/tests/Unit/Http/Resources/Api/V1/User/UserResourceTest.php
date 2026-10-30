<?php

namespace Tests\Unit\Http\Resources\Api\V1\User;

use App\Http\Resources\Api\V1\User\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\MissingValue;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    public function test_resource_exposes_expected_user_fields(): void
    {
        $user = new User;

        $user->setRawAttributes([
            'id' => 1,
            'nip' => 'NIP-001',
            'name' => 'Test User',
            'email' => 'user@example.test',
            'is_blocked' => false,
            'is_developer' => false,
        ]);

        $result = (new UserResource($user))
            ->toArray(
                Request::create(
                    '/api/v1/users/1',
                    'GET'
                )
            );

        $this->assertSame(1, $result['id']);
        $this->assertSame('NIP-001', $result['nip']);
        $this->assertSame('Test User', $result['name']);
        $this->assertSame(
            'user@example.test',
            $result['email']
        );

        $this->assertFalse($result['is_blocked']);
        $this->assertFalse($result['is_developer']);
    }

    public function test_resource_exposes_roles_when_loaded(): void
    {
        $user = new User;

        $user->setRawAttributes([
            'id' => 1,
            'nip' => 'NIP-001',
            'name' => 'Test User',
            'email' => 'user@example.test',
            'is_blocked' => false,
            'is_developer' => false,
        ]);

        $user->setRelation('roles', collect());

        $result = (new UserResource($user))
            ->toArray(
                Request::create(
                    '/api/v1/users/1',
                    'GET'
                )
            );

        $this->assertArrayHasKey('roles', $result);
        $this->assertCount(0, $result['roles']);
    }

    public function test_resource_returns_missing_value_when_roles_not_loaded(): void
    {
        $user = new User;

        $user->setRawAttributes([
            'id' => 1,
            'nip' => 'NIP-001',
            'name' => 'Test User',
            'email' => 'user@example.test',
            'is_blocked' => false,
            'is_developer' => false,
        ]);

        $result = (new UserResource($user))
            ->toArray(
                Request::create(
                    '/api/v1/users/1',
                    'GET'
                )
            );

        $this->assertArrayHasKey('roles', $result);

        $this->assertInstanceOf(
            MissingValue::class,
            $result['roles']
        );
    }
}
