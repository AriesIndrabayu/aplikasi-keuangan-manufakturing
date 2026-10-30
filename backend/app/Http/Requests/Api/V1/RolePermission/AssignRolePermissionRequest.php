<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\RolePermission;

use Illuminate\Foundation\Http\FormRequest;

final class AssignRolePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'permission_id' => [
                'required',
                'integer',
                'exists:permissions,id',
            ],
        ];
    }
}
