<?php

namespace Tests\Unit\Services\Developer;

use App\Models\DeveloperCredential;
use App\Services\Developer\DeveloperSecretService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DeveloperSecretServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_secret_can_be_generated(): void
    {
        $service = app(DeveloperSecretService::class);

        $secret = $service->generate();

        $this->assertIsString($secret);
        $this->assertSame(64, strlen($secret));
    }

    public function test_secret_can_be_hashed(): void
    {
        $service = app(DeveloperSecretService::class);

        $secret = $service->generate();
        $hash = $service->hash($secret);

        $this->assertNotSame($secret, $hash);
        $this->assertTrue(Hash::check($secret, $hash));
    }

    public function test_secret_hash_does_not_equal_plaintext(): void
    {
        $service = app(DeveloperSecretService::class);

        $secret = 'developer-secret-test';
        $hash = $service->hash($secret);

        $this->assertNotSame($secret, $hash);
    }

    public function test_valid_secret_is_verified(): void
    {
        $service = app(DeveloperSecretService::class);

        $secret = 'developer-secret-test';

        $credential = DeveloperCredential::create([
            'developer_key' => 'developer',
            'name' => 'Developer',
            'password' => Hash::make('developer-password'),
            'developer_secret' => $service->hash($secret),
            'is_active' => true,
        ]);

        $this->assertTrue(
            $service->verify($credential, $secret)
        );
    }

    public function test_wrong_secret_is_rejected(): void
    {
        $service = app(DeveloperSecretService::class);

        $credential = DeveloperCredential::create([
            'developer_key' => 'developer',
            'name' => 'Developer',
            'password' => Hash::make('developer-password'),
            'developer_secret' => $service->hash(
                'correct-developer-secret'
            ),
            'is_active' => true,
        ]);

        $this->assertFalse(
            $service->verify(
                $credential,
                'wrong-developer-secret'
            )
        );
    }

    public function test_secret_is_hidden_from_model_serialization(): void
    {
        $service = app(DeveloperSecretService::class);

        $secret = 'developer-secret-test';

        $credential = DeveloperCredential::create([
            'developer_key' => 'developer',
            'name' => 'Developer',
            'password' => Hash::make('developer-password'),
            'developer_secret' => $service->hash($secret),
            'is_active' => true,
        ]);

        $serialized = $credential->toArray();

        $this->assertArrayNotHasKey(
            'developer_secret',
            $serialized
        );
    }
}
