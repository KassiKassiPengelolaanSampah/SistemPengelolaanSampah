<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('bank') ? $this->user()->can('update', $this->route('bank')) : $this->user()->isSystemAdmin();
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('bank_sampah', 'nomor_induk')->ignore($this->route('bank'))],
            'name' => ['required', 'string', 'max:255'],
            'rw' => ['nullable', 'string', 'max:10'],
            'no_telepon' => ['nullable', 'string', 'max:25'],
            'address' => ['required', 'string', 'max:2000'],
        ];
    }
}
