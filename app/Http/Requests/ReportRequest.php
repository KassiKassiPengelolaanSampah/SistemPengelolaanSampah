<?php

namespace App\Http\Requests;

use App\Models\Bank;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->filled('bank_id') || Bank::query()->receivingFor($this->user())->whereKey($this->input('bank_id'))->exists();
    }

    public function rules(): array
    {
        $rules = [
            'month' => ['nullable', 'date_format:Y-m'],
            'search' => ['nullable', 'string', 'max:100'],
            'type_id' => ['nullable', 'integer', 'exists:jenis_sampah,id'],
            'bank_id' => ['nullable', 'integer', 'exists:bank_sampah,id'],
        ];

        if ($this->routeIs('deposits.index') && $this->user()->role === 'pengelola') {
            $rules['customer_origin'] = ['nullable', 'string', Rule::in(['internal', 'external'])];
        }

        return $rules;
    }
}
