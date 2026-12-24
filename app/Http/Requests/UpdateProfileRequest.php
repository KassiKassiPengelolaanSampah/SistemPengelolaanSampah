<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->isKelurahan();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z][a-zA-Z0-9_-]*$/D', Rule::unique('users')->ignore($this->user())],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($this->user())],
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['nullable', 'string', 'confirmed', 'different:current_password', Password::min(12)],
        ];
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Username harus diawali huruf dan hanya boleh berisi huruf, angka, tanda hubung, atau garis bawah.',
            'username.unique' => 'Username sudah dipakai.',
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'password.confirmed' => 'Konfirmasi kata sandi baru belum cocok.',
        ];
    }
}
