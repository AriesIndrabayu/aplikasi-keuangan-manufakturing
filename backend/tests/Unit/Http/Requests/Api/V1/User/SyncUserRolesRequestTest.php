<?php

namespace Tests\Unit\Http\Requests\Api\V1\User;

use App\Http\Requests\Api\V1\User\SyncUserRolesRequest;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class SyncUserRolesRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validate(array $data): array
    {
        $request = new SyncUserRolesRequest;

        return Validator::make(
            $data,
            $request->rules()
        )->errors()->toArray();
    }

    public function test_valid_role_ids_pass_validation(): void
    {
        $roleA = Role::factory()->create();
        $roleB = Role::factory()->create();

        $errors = $this->validate([
            'role_ids' => [
                $roleA->id,
                $roleB->id,
            ],
        ]);

        $this->assertSame([], $errors);
    }

    public function test_role_ids_is_required(): void
    {
        $errors = $this->validate([]);

        $this->assertArrayHasKey('role_ids', $errors);
    }

    public function test_role_ids_must_be_array(): void
    {
        $errors = $this->validate([
            'role_ids' => 'invalid',
        ]);

        $this->assertArrayHasKey('role_ids', $errors);
    }

    public function test_each_role_id_must_exist(): void
    {
        $errors = $this->validate([
            'role_ids' => [999999],
        ]);

        $this->assertArrayHasKey(
            'role_ids.0',
            $errors
        );
    }

    public function test_role_ids_must_not_contain_duplicates(): void
    {
        $role = Role::factory()->create();

        $errors = $this->validate([
            'role_ids' => [
                $role->id,
                $role->id,
            ],
        ]);

        $this->assertArrayHasKey(
            'role_ids.1',
            $errors
        );
    }

    public function test_role_ids_must_contain_integers(): void
    {
        $errors = $this->validate([
            'role_ids' => [
                'invalid',
            ],
        ]);

        $this->assertArrayHasKey(
            'role_ids.0',
            $errors
        );
    }
}
