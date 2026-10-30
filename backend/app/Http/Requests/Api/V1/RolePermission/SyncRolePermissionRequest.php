<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\RolePermission;

use Illuminate\Foundation\Http\FormRequest;

final class SyncRolePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'permission_ids' => [
                'present',
                'array',
            ],

            'permission_ids.*' => [
                'integer',
                'distinct',
                'exists:permissions,id',
            ],
        ];
    }
}
