<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class ProtectedEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_protected_endpoint_rejects_request_without_jwt(): void
    {
        $response = $this->getJson('/api/v1/users');

        $response->assertStatus(401);

        $response->assertJsonPath(
            'error.code',
            'UNAUTHENTICATED'
        );
    }

    public function test_protected_endpoint_accepts_valid_jwt(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password_hash' => Hash::make('password123'),
            'is_developer' => false,
        ]);

        $token = JWTAuth::fromUser($user);

        $response = $this
            ->withHeader(
                'Authorization',
                'Bearer '.$token
            )
            ->getJson('/api/v1/users');

        $response->assertSuccessful();
    }

    public function test_protected_endpoint_rejects_invalid_jwt(): void
    {
        $response = $this
            ->withHeader(
                'Authorization',
                'Bearer invalid.jwt.token'
            )
            ->getJson('/api/v1/users');

        $response->assertStatus(401);

        $response->assertJsonPath(
            'error.code',
            'UNAUTHENTICATED'
        );
    }
}
