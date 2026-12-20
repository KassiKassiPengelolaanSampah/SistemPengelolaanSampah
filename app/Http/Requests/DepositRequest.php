<?php

namespace App\Http\Requests;

use App\Models\Deposit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DepositRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->has('bank_id')) {
            $banks = $this->user()->banks()->limit(2)->get();
            if ($banks->count() === 1) {
                $this->merge(['bank_id' => $banks->first()->id]);
            }
        }
    }

    public function authorize(): bool
    {
        $bankId = filter_var($this->input('bank_id'), FILTER_VALIDATE_INT);

        return Gate::allows('create', Deposit::class)
            && (! $bankId || $this->user()->canAccessBank($bankId));
    }

    public function rules(): array
    {
        return [
            'bank_id' => ['required', 'integer', 'exists:bank_sampah,id'],
            'customer_id' => ['required', 'integer', 'exists:nasabah,id'],
            'customer_token' => ['nullable', 'string', 'size:64'],
            'customer_number' => ['nullable', 'string', 'max:50'],
            'customer_phone' => ['nullable', 'string', 'max:25'],
            'sorted' => ['accepted'],
            'deposited_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'request_key' => ['required', 'uuid'],
            'metode_pembayaran' => ['nullable', Rule::in(['tunai', 'tabungan'])],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*' => ['required', 'array:waste_type_id,weight_kg,category_id,item_name,price_per_kg'],
            'items.*.category_id' => ['required_without:items.*.waste_type_id', 'integer', 'exists:kategori_sampah,id'],
            'items.*.item_name' => ['required_without:items.*.waste_type_id', 'string', 'max:100'],
            'items.*.price_per_kg' => ['required_without:items.*.waste_type_id', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999'],
            'items.*.waste_type_id' => ['sometimes', 'prohibits:items.*.category_id,items.*.item_name,items.*.price_per_kg', 'integer', Rule::exists('jenis_sampah', 'id')],
            'items.*.weight_kg' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:100000'],
        ];
    }

    protected function passedValidation(): void
    {
        abort_unless($this->user()->canAccessBank((int) $this->validated('bank_id')), 403);
    }
}
