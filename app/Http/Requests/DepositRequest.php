<?php

namespace App\Http\Requests;

use App\Models\Bank;
use App\Models\Deposit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DepositRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Deposit::class)
            && (! $this->filled('bank_id') || Bank::query()->accessibleTo($this->user())->whereKey($this->input('bank_id'))->exists());
    }

    public function rules(): array
    {
        return [
            'bank_id' => ['required', 'integer', 'exists:banks,id'],
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->where('bank_id', $this->input('bank_id'))],
            'deposited_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*' => ['required', 'array:waste_type_id,weight_kg'],
            'items.*.waste_type_id' => ['required', 'integer', Rule::exists('waste_types', 'id')->where('is_active', true)],
            'items.*.weight_kg' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.exists' => 'Pilih nasabah dari bank penerima. Setoran lintas bank menunggu validasi.',
            'items.*.weight_kg.min' => 'Berat minimal 0,001 kg.',
            'items.*.weight_kg.decimal' => 'Berat maksimal tiga angka di belakang koma.',
        ];
    }
}
