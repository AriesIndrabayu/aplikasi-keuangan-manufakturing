<?php

namespace Tests\Feature\Api;

use App\Models\DeveloperCredential;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DeveloperAuthenticationApiTest extends TestCase
{
    use RefreshDatabase;

    private const LOGIN_ENDPOINT = '/api/v1/developer/auth/login';

    private function createDeveloper(array $attributes = []): DeveloperCredential
    {
        return DeveloperCredential::create(array_merge([
            'developer_key' => 'developer',
            'name' => 'Developer',
            'password' => Hash::make('developer-password'),
            'developer_secret' => Hash::make('developer-secret'),
            'is_active' => true,
        ], $attributes));
    }

    /**
     * 1. Login berhasil.
     */
    public function test_developer_can_login_with_valid_credentials(): void
    {
        $developer = $this->createDeveloper();

        $response = $this->postJson(self::LOGIN_ENDPOINT, [
            'developer_key' => $developer->developer_key,
            'password' => 'developer-password',
        ]);

        $response
            ->assertStatus(200)
            ->assertJsonPath('data.developer.id', $developer->id)
            ->assertJsonPath('data.developer.identifier', $developer->developer_key)
            ->assertJsonPath('data.developer.name', $developer->name)
            ->assertJsonPath(
                'data.developer.authenticated',
                true
            );
    }

    /**
     * 2. Password salah → 401.
     */
    public function test_wrong_password_returns_401(): void
    {
        $this->createDeveloper();

        $response = $this->postJson(self::LOGIN_ENDPOINT, [
            'developer_key' => 'developer',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401);
    }

    /**
     * 3. Developer key tidak ditemukan → 401.
     */
    public function test_unknown_identifier_returns_401(): void
    {
        $this->createDeveloper();

        $response = $this->postJson(self::LOGIN_ENDPOINT, [
            'developer_key' => 'unknown-developer',
            'password' => 'developer-password',
        ]);

        $response->assertStatus(401);
    }

    /**
     * 4. Developer inactive → 401.
     */
    public function test_inactive_developer_returns_401(): void
    {
        $this->createDeveloper([
            'is_active' => false,
        ]);

        $response = $this->postJson(self::LOGIN_ENDPOINT, [
            'developer_key' => 'developer',
            'password' => 'developer-password',
        ]);

        $response->assertStatus(401);
    }

    /**
     * 5. Response tidak mengandung password.
     */
    public function test_success_response_does_not_contain_password(): void
    {
        $this->createDeveloper();

        $response = $this->postJson(self::LOGIN_ENDPOINT, [
            'developer_key' => 'developer',
            'password' => 'developer-password',
        ]);

        $response
            ->assertStatus(200)
            ->assertJsonMissingPath('data.developer.password');
    }

    /**
     * 6. Response tidak mengandung password hash.
     */
    public function test_success_response_does_not_contain_password_hash(): void
    {
        $developer = $this->createDeveloper();

        $response = $this->postJson(self::LOGIN_ENDPOINT, [
            'developer_key' => 'developer',
            'password' => 'developer-password',
        ]);

        $response
            ->assertStatus(200)
            ->assertJsonMissingPath('data.developer.password')
            ->assertJsonMissingPath('data.developer.password_hash')
            ->assertJsonMissing([
                'password' => $developer->password,
            ]);
    }

    /**
     * 7. Response tidak mengandung developer secret.
     */
    public function test_success_response_does_not_contain_developer_secret(): void
    {
        $this->createDeveloper();

        $response = $this->postJson(self::LOGIN_ENDPOINT, [
            'developer_key' => 'developer',
            'password' => 'developer-password',
        ]);

        $response
            ->assertStatus(200)
            ->assertJsonMissingPath('data.developer.developer_secret')
            ->assertJsonMissingPath('data.developer.secret');
    }

    /**
     * 8. Authentication failure mengikuti API Error Contract.
     */
    public function test_authentication_failure_follows_api_error_contract(): void
    {
        $this->createDeveloper();

        $response = $this->postJson(self::LOGIN_ENDPOINT, [
            'developer_key' => 'developer',
            'password' => 'wrong-password',
        ]);

        $response
            ->assertStatus(401)
            ->assertJsonStructure([
                'error',
                'meta',
            ])
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }
}
