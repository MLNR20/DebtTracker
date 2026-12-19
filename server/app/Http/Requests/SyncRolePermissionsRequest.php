<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncRolePermissionsRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'page_permissions' => ['present', 'array'],
            'page_permissions.*.page_id' => ['required', 'uuid', 'distinct', 'exists:pages,page_id'],
            'page_permissions.*.permission_ids' => ['present', 'array'],
            'page_permissions.*.permission_ids.*' => ['uuid', 'exists:permissions,permission_id'],
        ];
    }
}
