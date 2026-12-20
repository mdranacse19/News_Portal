<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use App\Services\RoleService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProfileDeleteRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
        ];
    }

    /**
     * The last Admin deleting themselves would leave nobody able to manage
     * users, roles or settings.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var User $user */
                $user = $this->user();

                if ($user->hasRole(RoleService::ADMIN)
                    && User::role(RoleService::ADMIN)->whereKeyNot($user->id)->doesntExist()) {
                    $validator->errors()->add(
                        'password',
                        'You are the only admin. Make someone else an admin before deleting your account.',
                    );
                }
            },
        ];
    }
}
