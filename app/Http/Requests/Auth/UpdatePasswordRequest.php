<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['sometimes', 'email', 'exists:users,email'],
            'old_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'different:old_password'],
        ];
    }

    public function messages(): array
    {
        return [
            'new_password.min' => 'Password baru minimal 8 karakter.',
            'new_password.different' => 'Password baru tidak boleh sama dengan password lama.',
        ];
    }
}
