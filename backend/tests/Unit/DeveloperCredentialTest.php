<?php

namespace Tests\Unit;

use App\Models\DeveloperCredential;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DeveloperCredentialTest extends TestCase
{
    use RefreshDatabase;

    private const DEVELOPER_KEY = 'AJP-DEVELOPER-01';

    private const SECRET =
        '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    public function test_password_is_stored_as_hash(): void
    {
        $plainPassword = 'Developer@12345';

        $credential = DeveloperCredential::create([
            'developer_key' => 'dev-test',
            'name' => 'Test Developer',
            'password' => Hash::make($plainPassword),
            'developer_secret' => self::SECRET,
            'is_active' => true,
        ]);

        $this->assertNotSame(
            $plainPassword,
            $credential->password
        );

        $this->assertTrue(
            Hash::check($plainPassword, $credential->password)
        );
    }

    public function test_wrong_password_is_rejected(): void
    {
        $plainPassword = 'Developer@12345';

        $credential = DeveloperCredential::create([
            'developer_key' => 'dev-test-wrong-password',
            'name' => 'Test Developer',
            'password' => Hash::make($plainPassword),
            'developer_secret' => self::SECRET,
            'is_active' => true,
        ]);

        $this->assertFalse(
            Hash::check(
                'WrongPassword@12345',
                $credential->password
            )
        );
    }

    public function test_password_is_hidden_from_serialization(): void
    {
        $credential = new DeveloperCredential([
            'developer_key' => 'dev-test-hidden',
            'name' => 'Test Developer',
            'password' => Hash::make('Developer@12345'),
            'developer_secret' => self::SECRET,
            'is_active' => true,
        ]);

        $array = $credential->toArray();

        $this->assertArrayNotHasKey(
            'password',
            $array
        );
    }
}
