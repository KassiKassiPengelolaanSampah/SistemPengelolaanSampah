<?php

namespace App\Http\Requests;

use App\Models\Bank;
use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $customer = $this->route('customer');
        if ($customer && ! Gate::allows('update', $customer)) {
            return false;
        }
        if (! $customer && ! Gate::allows('create', Customer::class)) {
            return false;
        }

        return ! $this->filled('bank_id') || Bank::query()->accessibleTo($this->user())->whereKey($this->input('bank_id'))->exists();
    }

    public function rules(): array
    {
        return [
            'bank_id' => $this->route('customer') ? ['prohibited'] : ['required', 'integer', 'exists:bank_sampah,id'],
            'no_induk' => ['nullable', 'string', 'max:50', Rule::unique('nasabah')->where('bank_sampah_id', $this->route('customer')?->bank_id ?? (int) $this->input('bank_id'))->ignore($this->route('customer'))],
            'jumlah_anggota_kk' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+() .-]+$/'],
            'rt' => ['nullable', 'digits_between:1,3'],
            'rw' => ['nullable', 'digits_between:1,3'],
        ];
    }
}
