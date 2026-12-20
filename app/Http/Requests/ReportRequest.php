<?php

namespace App\Http\Requests;

use App\Models\Bank;
use Illuminate\Foundation\Http\FormRequest;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->filled('bank_id') || Bank::query()->receivingFor($this->user())->whereKey($this->input('bank_id'))->exists();
    }

    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'search' => ['nullable', 'string', 'max:100'],
            'type_id' => ['nullable', 'integer', 'exists:jenis_sampah,id'],
            'bank_id' => ['nullable', 'integer', 'exists:bank_sampah,id'],
        ];
    }
}
