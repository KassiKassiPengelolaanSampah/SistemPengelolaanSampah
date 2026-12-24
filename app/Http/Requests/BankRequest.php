<?php

namespace App\Http\Requests;

use App\Models\Bank;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BankRequest extends FormRequest
{
    public function authorize(): bool
    {
        $bank = $this->route('bank');

        return $bank ? $this->user()->can('update', $bank) : $this->user()->can('create', Bank::class);
    }

    public function rules(): array
    {
        return [
            'code' => [$this->route('bank') ? 'required' : 'nullable', 'string', 'max:50', Rule::unique('bank_sampah', 'nomor_induk')->ignore($this->route('bank'))],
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
            'photo.image' => 'Pilih file foto JPG, PNG, atau WebP.',
            'photo.mimes' => 'Foto bank harus berformat JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.dimensions' => 'Lebar dan tinggi foto maksimal 5.000 piksel.',
            'remove_photo.prohibits' => 'Pilih satu tindakan, ganti foto atau hapus foto.',
        ];
    }
}
