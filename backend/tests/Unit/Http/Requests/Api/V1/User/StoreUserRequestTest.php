<?php

namespace Tests\Unit\Http\Requests\Api\V1\User;

use App\Http\Requests\Api\V1\User\StoreUserRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreUserRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validate(array $data): array
    {
        $request = new StoreUserRequest;

        return Validator::make(
            $data,
            $request->rules()
        )->errors()->toArray();
    }

    public function test_valid_data_passes_validation(): void
    {
        $errors = $this->validate([
            'nip' => 'NIP-001',
            'name' => 'Test User',
            'email' => 'user@example.test',
            'password' => 'password123',
            'is_blocked' => false,
            'is_developer' => false,
        ]);

        $this->assertSame([], $errors);
    }

    public function test_required_fields_are_validated(): void
    {
        $errors = $this->validate([]);

        $this->assertArrayHasKey('nip', $errors);
        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('email', $errors);
        $this->assertArrayHasKey('password', $errors);
    }

    public function test_email_must_be_valid(): void
    {
        $errors = $this->validate([
            'nip' => 'NIP-001',
            'name' => 'Test User',
            'email' => 'invalid-email',
            'password' => 'password123',
        ]);

        $this->assertArrayHasKey('email', $errors);
    }

    public function test_password_must_have_minimum_length(): void
    {
        $errors = $this->validate([
            'nip' => 'NIP-001',
            'name' => 'Test User',
            'email' => 'user@example.test',
            'password' => 'short',
        ]);

        $this->assertArrayHasKey('password', $errors);
    }

    public function test_nip_must_be_unique(): void
    {
        User::factory()->create([
            'nip' => 'NIP-001',
        ]);

        $errors = $this->validate([
            'nip' => 'NIP-001',
            'name' => 'Another User',
            'email' => 'another@example.test',
            'password' => 'password123',
        ]);

        $this->assertArrayHasKey('nip', $errors);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create([
            'email' => 'user@example.test',
        ]);

        $errors = $this->validate([
            'nip' => 'NIP-002',
            'name' => 'Another User',
            'email' => 'user@example.test',
            'password' => 'password123',
        ]);

        $this->assertArrayHasKey('email', $errors);
    }

    public function test_boolean_flags_must_be_boolean(): void
    {
        $errors = $this->validate([
            'nip' => 'NIP-001',
            'name' => 'Test User',
            'email' => 'user@example.test',
            'password' => 'password123',
            'is_blocked' => 'invalid',
            'is_developer' => 'invalid',
        ]);

        $this->assertArrayHasKey('is_blocked', $errors);
        $this->assertArrayHasKey('is_developer', $errors);
    }
}
