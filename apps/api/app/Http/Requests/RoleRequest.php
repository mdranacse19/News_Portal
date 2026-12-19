<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Rules\PermissionsExists;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can($this->isMethod('POST') ? 'role_create' : 'role_update');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $role = $this->route('role');

        $unique = Rule::unique(Role::class, 'name')->whereNull('deleted_at');

        if ($role instanceof Role) {
            $unique->ignore($role->id);
        }

        return [
            'roleName' => ['required', 'string', 'max:48', $unique],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array', new PermissionsExists],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['roleName' => 'role name'];
    }

    /**
     * @return list<string>
     */
    public function permissionKeys(): array
    {
        return array_map('strval', array_keys((array) $this->input('permissions', [])));
    }
}
