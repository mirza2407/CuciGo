<?php

namespace App\Http\Requests\Owner;

use App\Models\User;
use App\Support\BackupPassword;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $target = $this->route('admin');

        return $user?->role === User::ROLE_OWNER && $user->is_active
            && (! $target || $target->role === User::ROLE_ADMIN);
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if ($this->routeIs('owner.admins.store') && is_string($email)) {
            $this->merge(['email' => Str::lower(trim($email))]);
        }
    }

    public function rules(): array
    {
        if ($this->routeIs('owner.admins.status')) {
            return ['is_active' => ['required', 'boolean']];
        }

        $registration = $this->routeIs('owner.admins.store');
        $rules = ['password' => BackupPassword::rules(! $registration)];

        if ($registration) {
            $rules['name'] = ['required', 'string', 'max:120'];
            $rules['email'] = ['required', 'email:rfc', 'max:190', Rule::unique(User::class, 'email')];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return ['name' => 'nama', 'email' => 'email Google', 'password' => 'kata sandi', 'is_active' => 'status akun'];
    }
}
