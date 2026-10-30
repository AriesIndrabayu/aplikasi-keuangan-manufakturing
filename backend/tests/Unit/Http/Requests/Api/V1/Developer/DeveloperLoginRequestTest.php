<?php

namespace Tests\Unit\Http\Requests\Api\V1\Developer;

use App\Http\Requests\Api\V1\Developer\DeveloperLoginRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class DeveloperLoginRequestTest extends TestCase
{
    public function test_valid_credentials_pass_validation(): void
    {
        $request = new DeveloperLoginRequest;

        $validator = Validator::make(
            [
                'developer_key' => 'developer-key',
                'password' => 'secret-password',
            ],
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }

    public function test_developer_key_is_required(): void
    {
        $request = new DeveloperLoginRequest;

        $validator = Validator::make(
            [
                'password' => 'secret-password',
            ],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('developer_key', $validator->errors()->toArray());
    }

    public function test_password_is_required(): void
    {
        $request = new DeveloperLoginRequest;

        $validator = Validator::make(
            [
                'developer_key' => 'developer-key',
            ],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
    }

    public function test_developer_key_must_be_string(): void
    {
        $request = new DeveloperLoginRequest;

        $validator = Validator::make(
            [
                'developer_key' => 12345,
                'password' => 'secret-password',
            ],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('developer_key', $validator->errors()->toArray());
    }

    public function test_developer_key_has_maximum_length_of_100(): void
    {
        $request = new DeveloperLoginRequest;

        $validator = Validator::make(
            [
                'developer_key' => str_repeat('a', 101),
                'password' => 'secret-password',
            ],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('developer_key', $validator->errors()->toArray());
    }

    public function test_password_must_be_string(): void
    {
        $request = new DeveloperLoginRequest;

        $validator = Validator::make(
            [
                'developer_key' => 'developer-key',
                'password' => 12345,
            ],
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
    }
}
