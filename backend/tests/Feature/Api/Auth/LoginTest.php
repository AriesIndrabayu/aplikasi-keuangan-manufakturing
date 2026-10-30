<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_can_login_and_receive_jwt(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password_hash' => Hash::make('password123'),
            'is_developer' => false,
        ]);

        $response = $this->postJson(
            '/api/v1/auth/login',
            [
                'identifier' => 'user@example.com',
                'password' => 'password123',
            ]
        );

        $response
            ->assertSuccessful()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'user@example.com')
            ->assertJsonStructure([
                'data' => [
                    'access_token',
                    'token_type',
                    'expires_in',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'nip',
                    ],
                ],
                'meta' => [
                    'api_version',
                    'timestamp',
                    'request_id',
                ],
            ]);

        $this->assertNotEmpty(
            $response->json('data.access_token')
        );

        $this->assertIsInt(
            $response->json('data.expires_in')
        );

        $this->assertGreaterThan(
            0,
            $response->json('data.expires_in')
        );
        $response->assertJsonMissingPath('data.token');
    }

    public function test_invalid_password_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password_hash' => Hash::make('password123'),
            'is_developer' => false,
        ]);

        $response = $this->postJson(
            '/api/v1/auth/login',
            [
                'identifier' => 'user@example.com',
                'password' => 'wrong-password',
            ]
        );

        $response->assertStatus(401);

        $response->assertJsonPath(
            'error.code',
            'AUTH_INVALID_CREDENTIALS'
        );
    }

    public function test_unknown_identifier_is_rejected(): void
    {
        $response = $this->postJson(
            '/api/v1/auth/login',
            [
                'identifier' => 'unknown@example.com',
                'password' => 'password123',
            ]
        );

        $response->assertStatus(401);

        $response->assertJsonPath(
            'error.code',
            'AUTH_INVALID_CREDENTIALS'
        );
    }

    public function test_developer_cannot_login_through_regular_login_endpoint(): void
    {
        User::factory()->create([
            'email' => 'developer@example.com',
            'password_hash' => Hash::make('password123'),
            'is_developer' => true,
        ]);

        $response = $this->postJson(
            '/api/v1/auth/login',
            [
                'identifier' => 'developer@example.com',
                'password' => 'password123',
            ]
        );

        $response->assertStatus(401);

        $response->assertJsonPath(
            'error.code',
            'AUTH_INVALID_CREDENTIALS'
        );
    }

    public function test_login_requires_identifier_and_password(): void
    {
        $response = $this->postJson(
            '/api/v1/auth/login',
            []
        );

        $response->assertStatus(422);
    }
}
