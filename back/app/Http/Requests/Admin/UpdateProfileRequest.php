<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // access is enforced by the auth:sanctum route group
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $user = $this->user();

        // changing the email or the password needs the current password (protects a stolen session)
        $sensitive = $this->filled('password') || ($this->filled('email') && $this->input('email') !== $user->email);

        return [
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'email' => ['sometimes', 'required', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::min(10)->letters()->numbers()],
            'current_password' => $sensitive ? ['required', 'current_password:sanctum'] : ['nullable'],
        ];
    }
}
