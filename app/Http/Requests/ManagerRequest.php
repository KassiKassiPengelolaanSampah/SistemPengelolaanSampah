<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ManagerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-master');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($this->route('manager'))],
            'password' => [$this->route('manager') ? 'nullable' : 'required', 'confirmed', Password::min(12)],
            'bank_ids' => ['required', 'array', 'size:1'],
            'bank_ids.*' => ['required', 'integer', 'distinct', Rule::exists('bank_sampah', 'id')],
        ];
    }
}
