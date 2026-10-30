<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class RefreshTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_refresh_requires_authentication(): void
    {
        $response = $this->postJson(
            '/api/v1/auth/refresh'
        );

        $response->assertStatus(401);

        $response->assertJsonPath(
            'error.code',
            'UNAUTHENTICATED'
        );
    }

    public function test_authenticated_user_can_refresh_jwt(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password_hash' => Hash::make('password123'),
            'is_developer' => false,
        ]);

        $token = JWTAuth::fromUser($user);

        // $payload = JWTAuth::setToken($token)->getPayload();

        // dump([
        //     'jwt_ttl' => config('jwt.ttl'),
        //     'jwt_refresh_ttl' => config('jwt.refresh_ttl'),
        //     'now' => now()->timestamp,
        //     'iat' => $payload->get('iat'),
        //     'exp' => $payload->get('exp'),
        //     'nbf' => $payload->get('nbf'),
        //     'sub' => $payload->get('sub'),
        //     'jti' => $payload->get('jti'),
        // ]);

        $response = $this
            ->withHeader(
                'Authorization',
                'Bearer '.$token
            )
            ->postJson('/api/v1/auth/refresh');

        // dump($response->json());

        $response
            ->assertSuccessful()
            ->assertJsonStructure([
                'data' => [
                    'access_token',
                    'token_type',
                    'expires_in',
                ],
                'meta' => [
                    'timestamp',
                    'status_code',
                    'api_version',
                    'request_id',
                ],
            ])
            ->assertJsonPath(
                'data.token_type',
                'Bearer'
            );

        $this->assertNotEmpty(
            $response->json('data.access_token')
        );

        $this->assertIsInt(
            $response->json('data.expires_in')
        );

        $this->assertSame(
            config('jwt.ttl') * 60,
            $response->json('data.expires_in')
        );
    }

    public function test_invalid_jwt_cannot_be_refreshed(): void
    {
        $response = $this
            ->withHeader(
                'Authorization',
                'Bearer invalid.jwt.token'
            )
            ->postJson('/api/v1/auth/refresh');

        $response->assertStatus(401);

        $response->assertJsonPath(
            'error.code',
            'UNAUTHENTICATED'
        );
    }
}
