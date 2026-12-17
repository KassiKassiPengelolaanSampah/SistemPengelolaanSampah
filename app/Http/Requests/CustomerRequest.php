<?php

namespace App\Http\Requests;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\User;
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

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => User::normalizePhone($this->input('phone'))]);
        }
        if (! $this->route('customer') && ! $this->has('bank_id') && $this->user()?->banks()->count() === 1) {
            $this->merge(['bank_id' => $this->user()->banks()->first()->id]);
        }
    }

    public function rules(): array
    {
        $customer = $this->route('customer');

        return [
            'no_kk' => ['required', 'digits:16', Rule::unique('nasabah')->ignore($customer)],
            'password' => [$customer?->user_id ? 'nullable' : 'required', 'string', 'min:8', 'max:72', 'confirmed'],
            'bank_id' => $this->route('customer') ? ['prohibited'] : ['required', 'integer', 'exists:bank_sampah,id'],
            'no_induk' => ['nullable', 'string', 'max:50', Rule::unique('nasabah')->where('bank_sampah_id', $this->route('customer')?->bank_id ?? (int) $this->input('bank_id'))->ignore($this->route('customer'))],
            'jumlah_anggota_kk' => ['required', 'integer', 'min:1', 'max:1000'],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:2000'],
            'phone' => ['required', 'string', 'regex:/^08[0-9]{8,11}$/', Rule::unique('users', 'no_hp')->ignore($customer?->user_id)],
            'rt' => ['required', 'digits_between:1,3'],
            'rw' => ['required', 'digits_between:1,3'],
        ];
    }

    public function messages(): array
    {
        return [
            'no_kk.unique' => 'Nomor KK sudah terdaftar. Gunakan rekening yang ada untuk setoran lintas bank.',
            'no_kk.digits' => 'Nomor KK harus terdiri dari 16 angka.',
            'phone.unique' => 'Nomor HP ini sudah dipakai untuk masuk.',
            'phone.regex' => 'Masukkan nomor HP Indonesia, misalnya 081234567890.',
            'password.confirmed' => 'Konfirmasi kata sandi belum cocok.',
        ];
    }
}
