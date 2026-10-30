<?php

namespace Tests\Unit\Http\Requests\Api\V1\User;

use App\Http\Requests\Api\V1\User\AssignUserRoleRequest;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class AssignUserRoleRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validate(array $data): array
    {
        $request = new AssignUserRoleRequest;

        return Validator::make(
            $data,
            $request->rules()
        )->errors()->toArray();
    }

    public function test_valid_role_id_passes_validation(): void
    {
        $role = Role::factory()->create();

        $errors = $this->validate([
            'role_id' => $role->id,
        ]);

        $this->assertSame([], $errors);
    }

    public function test_role_id_is_required(): void
    {
        $errors = $this->validate([]);

        $this->assertArrayHasKey('role_id', $errors);
    }

    public function test_role_id_must_be_integer(): void
    {
        $errors = $this->validate([
            'role_id' => 'invalid',
        ]);

        $this->assertArrayHasKey('role_id', $errors);
    }

    public function test_role_id_must_exist(): void
    {
        $errors = $this->validate([
            'role_id' => 999999,
        ]);

        $this->assertArrayHasKey('role_id', $errors);
    }
}
