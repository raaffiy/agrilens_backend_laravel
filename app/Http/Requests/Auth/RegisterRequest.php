<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isSeller = fn () => $this->input('role') === 'seller';

        return [
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['sometimes', 'string', Rule::in(['buyer', 'seller'])],
            'phone' => [Rule::requiredIf($isSeller), 'nullable', 'string', 'max:30'],
            'store_name' => [Rule::requiredIf($isSeller), 'nullable', 'string', 'max:255'],
            'address' => [Rule::requiredIf($isSeller), 'nullable', 'string', 'max:500'],
            'bio' => [Rule::requiredIf($isSeller), 'nullable', 'string', 'max:2000'],
            'logo' => [Rule::requiredIf($isSeller), 'nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'role.in' => 'Role yang dipilih harus buyer atau seller.',
            'phone.required' => 'Nomor HP wajib diisi untuk pendaftaran Seller.',
            'store_name.required' => 'Nama toko wajib diisi untuk pendaftaran Seller.',
            'address.required' => 'Alamat greenhouse / toko wajib diisi untuk pendaftaran Seller.',
            'bio.required' => 'Biografi atau deskripsi toko wajib diisi untuk pendaftaran Seller.',
            'logo.required' => 'Logo / foto toko wajib diunggah untuk pendaftaran Seller.',
            'logo.image' => 'Logo toko harus berupa file gambar.',
            'logo.mimes' => 'Logo toko harus berformat jpeg, jpg, png, atau webp.',
        ];
    }
}
