<?php

namespace App\Http\Requests;

use App\Models\Bank;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class BankRequest extends FormRequest
{
    public function authorize(): bool
    {
        $bank = $this->route('bank');

        return $bank ? $this->user()->can('update', $bank) : $this->user()->can('create', Bank::class);
    }

    public function changingAccount(): bool
    {
        return $this->route('bank') && $this->user()->role === 'pengelola'
            && (($this->has('email') && $this->input('email') !== $this->user()->email)
                || $this->filled('password') || $this->filled('password_confirmation'));
    }

    public function rules(): array
    {
        return [
            ...($this->changingAccount() ? [
                'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users')->ignore($this->user())],
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['nullable', 'required_with:password_confirmation', 'string', 'confirmed', 'different:current_password', Password::min(12)],
            ] : []),
            'code' => ['prohibited'],
            'nomor_induk' => ['prohibited'],
            'name' => ['required', 'string', 'max:255'],
            'rw' => ['nullable', 'string', 'max:10'],
            'no_telepon' => ['nullable', 'string', 'max:25'],
            'address' => ['required', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=5000,max_height=5000'],
            'remove_photo' => ['sometimes', 'boolean', 'prohibits:photo'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.prohibited' => 'Kode bank ditentukan otomatis dan tidak dapat diubah.',
            'nomor_induk.prohibited' => 'Kode bank ditentukan otomatis dan tidak dapat diubah.',
            'current_password.required' => 'Masukkan kata sandi saat ini untuk mengubah email atau kata sandi.',
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'password.confirmed' => 'Konfirmasi kata sandi baru belum cocok.',
            'photo.image' => 'Pilih file foto JPG, PNG, atau WebP.',
            'photo.mimes' => 'Foto bank harus berformat JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.dimensions' => 'Lebar dan tinggi foto maksimal 5.000 piksel.',
            'remove_photo.prohibits' => 'Pilih satu tindakan, ganti foto atau hapus foto.',
        ];
    }
}
