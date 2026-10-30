<?php

namespace Tests\Unit\Services\Developer;

use App\Models\DeveloperCredential;
use App\Services\Developer\DeveloperAuthenticationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Tests\TestCase;

class DeveloperAuthenticationServiceTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET =
        '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    public function test_valid_credentials_are_authenticated(): void
    {
        DeveloperCredential::create([
            'developer_key' => 'developer-test',
            'name' => 'Developer Test',
            'password' => Hash::make('secret-password'),
            'developer_secret' => self::SECRET,
            'is_active' => true,
        ]);

        $identity = app(DeveloperAuthenticationService::class)
            ->authenticate('developer-test', 'secret-password');

        $this->assertSame('developer-test', $identity['identifier']);
        $this->assertSame('Developer Test', $identity['name']);
        $this->assertTrue($identity['authenticated']);
        $this->assertArrayHasKey('id', $identity);

        $this->assertArrayNotHasKey('password', $identity);
        $this->assertArrayNotHasKey('password_hash', $identity);
        $this->assertArrayNotHasKey('developer_secret', $identity);
    }

    public function test_wrong_password_is_rejected(): void
    {
        DeveloperCredential::create([
            'developer_key' => 'developer-test',
            'name' => 'Developer Test',
            'password' => Hash::make('secret-password'),
            'developer_secret' => self::SECRET,
            'is_active' => true,
        ]);

        $this->expectException(UnauthorizedHttpException::class);

        app(DeveloperAuthenticationService::class)
            ->authenticate('developer-test', 'wrong-password');
    }

    public function test_unknown_developer_key_is_rejected(): void
    {
        $this->expectException(UnauthorizedHttpException::class);

        app(DeveloperAuthenticationService::class)
            ->authenticate('unknown-developer', 'secret-password');
    }

    public function test_inactive_developer_is_rejected(): void
    {
        DeveloperCredential::create([
            'developer_key' => 'developer-test',
            'name' => 'Developer Test',
            'password' => Hash::make('secret-password'),
            'developer_secret' => self::SECRET,
            'is_active' => false,
        ]);

        $this->expectException(UnauthorizedHttpException::class);

        app(DeveloperAuthenticationService::class)
            ->authenticate('developer-test', 'secret-password');
    }

    public function test_successful_authentication_updates_last_authenticated_at(): void
    {
        $credential = DeveloperCredential::create([
            'developer_key' => 'developer-test',
            'name' => 'Developer Test',
            'password' => Hash::make('secret-password'),
            'developer_secret' => self::SECRET,
            'is_active' => true,
        ]);

        $this->assertNull($credential->last_authenticated_at);

        app(DeveloperAuthenticationService::class)
            ->authenticate('developer-test', 'secret-password');

        $credential->refresh();

        $this->assertNotNull($credential->last_authenticated_at);
    }

    public function test_failed_authentication_does_not_update_last_authenticated_at(): void
    {
        $credential = DeveloperCredential::create([
            'developer_key' => 'developer-test',
            'name' => 'Developer Test',
            'password' => Hash::make('secret-password'),
            'developer_secret' => self::SECRET,
            'is_active' => true,
        ]);

        try {
            app(DeveloperAuthenticationService::class)
                ->authenticate('developer-test', 'wrong-password');
        } catch (UnauthorizedHttpException) {
            // Expected authentication failure.
        }

        $credential->refresh();

        $this->assertNull($credential->last_authenticated_at);
    }
}
