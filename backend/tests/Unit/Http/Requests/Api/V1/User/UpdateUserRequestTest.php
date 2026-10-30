<?php

namespace Tests\Unit\Http\Requests\Api\V1\User;

use App\Http\Requests\Api\V1\User\UpdateUserRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateUserRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validate(
        User $user,
        array $data
    ): array {
        $request = UpdateUserRequest::create(
            '/api/v1/users/'.$user->id,
            'PATCH',
            $data
        );

        $route = \Mockery::mock(
            Route::class
        );

        $route
            ->shouldReceive('parameter')
            ->with('user', null)
            ->andReturn($user);

        $request->setRouteResolver(
            fn () => $route
        );

        $validator = Validator::make(
            $data,
            $request->rules()
        );

        return $validator->errors()->toArray();
    }

    public function test_valid_partial_update_passes_validation(): void
    {
        $user = User::factory()->create([
            'nip' => 'NIP-001',
            'email' => 'user@example.test',
        ]);

        $errors = $this->validate($user, [
            'name' => 'Updated User',
        ]);

        $this->assertSame([], $errors);
    }

    public function test_all_update_fields_are_optional(): void
    {
        $user = User::factory()->create();

        $errors = $this->validate($user, []);

        $this->assertSame([], $errors);
    }

    public function test_existing_own_nip_is_allowed(): void
    {
        $user = User::factory()->create([
            'nip' => 'NIP-001',
        ]);

        $errors = $this->validate($user, [
            'nip' => 'NIP-001',
        ]);

        $this->assertSame([], $errors);
    }

    public function test_existing_own_email_is_allowed(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.test',
        ]);

        $errors = $this->validate($user, [
            'email' => 'user@example.test',
        ]);

        $this->assertSame([], $errors);
    }

    public function test_nip_belonging_to_another_user_is_rejected(): void
    {
        $user = User::factory()->create([
            'nip' => 'NIP-001',
        ]);

        User::factory()->create([
            'nip' => 'NIP-002',
        ]);

        $errors = $this->validate($user, [
            'nip' => 'NIP-002',
        ]);

        $this->assertArrayHasKey('nip', $errors);
    }

    public function test_email_belonging_to_another_user_is_rejected(): void
    {
        $user = User::factory()->create([
            'email' => 'user1@example.test',
        ]);

        User::factory()->create([
            'email' => 'user2@example.test',
        ]);

        $errors = $this->validate($user, [
            'email' => 'user2@example.test',
        ]);

        $this->assertArrayHasKey('email', $errors);
    }

    public function test_password_must_have_minimum_length(): void
    {
        $user = User::factory()->create();

        $errors = $this->validate($user, [
            'password' => 'short',
        ]);

        $this->assertArrayHasKey('password', $errors);
    }

    public function test_boolean_flags_must_be_boolean(): void
    {
        $user = User::factory()->create();

        $errors = $this->validate($user, [
            'is_blocked' => 'invalid',
            'is_developer' => 'invalid',
        ]);

        $this->assertArrayHasKey('is_blocked', $errors);
        $this->assertArrayHasKey('is_developer', $errors);
    }
}
