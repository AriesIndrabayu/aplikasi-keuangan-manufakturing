<?php

namespace Tests\Unit\Services\Authentication;

use App\Exceptions\Api\BusinessException;
use App\Models\User;
use App\Services\Authentication\AuthenticationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_can_login_and_receive_jwt(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password_hash' => Hash::make('password123'),
            'is_developer' => false,
        ]);

        $service = app(AuthenticationService::class);

        $result = $service->login(
            'user@example.com',
            'password123'
        );

        $this->assertIsArray($result);
        $this->assertArrayHasKey('token', $result);
        $this->assertArrayHasKey('user', $result);
        $this->assertNotEmpty($result['token']);
        $this->assertSame($user->id, $result['user']->id);
    }

    public function test_invalid_password_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password_hash' => Hash::make('password123'),
            'is_developer' => false,
        ]);

        $service = app(AuthenticationService::class);

        $this->expectException(BusinessException::class);

        $service->login(
            'user@example.com',
            'wrong-password'
        );
    }

    public function test_unknown_identifier_is_rejected(): void
    {
        $service = app(AuthenticationService::class);

        $this->expectException(BusinessException::class);

        $service->login(
            'unknown@example.com',
            'password123'
        );
    }

    public function test_developer_cannot_login_through_regular_user_login(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password_hash' => Hash::make('password123'),
            'is_developer' => false,
        ]);

        $service = app(AuthenticationService::class);

        $this->expectException(BusinessException::class);

        $service->login(
            'developer@example.com',
            'password123'
        );
    }
}
