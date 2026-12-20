<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\User;
use App\Services\RoleService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target instanceof User
            ? (bool) $this->user()?->can('update', $target)
            : (bool) $this->user()?->can('create', User::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $target = $this->route('user');
        $creating = ! $target instanceof User;
        $isSelf = ! $creating && $this->user()?->is($target) === true;

        $assignable = app(RoleService::class)->assignableRoles($this->user() instanceof User ? $this->user() : null)
            ->pluck('id')
            ->all();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique(User::class)->ignore($creating ? null : $target->id),
            ],
            'phone' => ['nullable', 'string', 'max:32'],
            'is_active' => ['boolean'],
            'role_id' => $isSelf
                ? ['nullable', 'integer']
                : ['required', 'integer', Rule::exists(Role::class, 'id')->whereNull('deleted_at'), Rule::in($assignable)],
            'password' => $creating
                ? [Rule::requiredIf(! $this->boolean('send_invite')), 'nullable', 'string', Password::default(), 'confirmed']
                : ['nullable', 'string', Password::default(), 'confirmed'],
            'send_invite' => ['boolean'],
            'create_author' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['role_id.in' => 'You are not allowed to assign this role.'];
    }
}
