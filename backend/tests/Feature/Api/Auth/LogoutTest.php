<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_requires_authentication(): void
    {
        $response = $this->postJson(
            '/api/v1/auth/logout'
        );

        $response->assertStatus(401);

        $response->assertJsonPath(
            'error.code',
            'UNAUTHENTICATED'
        );
    }

    public function test_authenticated_user_can_logout(): void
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
            ->postJson('/api/v1/auth/logout');

        $response
            ->assertSuccessful()
            ->assertJsonStructure([
                'data',
                'meta' => [
                    'timestamp',
                    'status_code',
                    'api_version',
                    'request_id',
                ],
            ])
            ->assertJsonPath('data', null);

        // $this->assertTrue(
        //     JWTAuth::setToken($token)->check() === false
        // );
    }

    public function test_logged_out_token_cannot_access_protected_endpoint(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password_hash' => Hash::make('password123'),
            'is_developer' => false,
        ]);

        $token = JWTAuth::fromUser($user);

        $logoutResponse = $this
            ->withHeader(
                'Authorization',
                'Bearer '.$token
            )
            ->postJson('/api/v1/auth/logout');

        $logoutResponse->assertSuccessful();

        /*
         * Ensure the next HTTP request uses a fresh authentication
         * guard instance and therefore re-validates the JWT.
         */
        $this->app['auth']->forgetGuards();

        $response = $this
            ->withHeader(
                'Authorization',
                'Bearer '.$token
            )
            ->getJson('/api/v1/users');

        $response->assertStatus(401);

        $response->assertJsonPath(
            'error.code',
            'UNAUTHENTICATED'
        );
    }

    public function test_invalid_jwt_cannot_logout(): void
    {
        $response = $this
            ->withHeader(
                'Authorization',
                'Bearer invalid.jwt.token'
            )
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(401);

        $response->assertJsonPath(
            'error.code',
            'UNAUTHENTICATED'
        );
    }
}
