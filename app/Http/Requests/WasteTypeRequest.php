<?php

namespace App\Http\Requests;

use App\Models\WasteCategory;
use App\Models\WasteType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class WasteTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($type = $this->route('waste_type')) {
            return Gate::allows('edit-type', $type);
        }

        return Gate::allows('manage-catalog') && (! $this->filled('bank_sampah_id') || $this->user()->canAccessBank($this->integer('bank_sampah_id')));
    }

    protected function prepareForValidation(): void
    {
        if (! $this->route('waste_type') && ! $this->filled('bank_sampah_id') && $this->user()?->role === 'pengelola') {
            $this->merge(['bank_sampah_id' => $this->user()->banks()->first()?->id]);
        }
    }

    public function rules(): array
    {
        $category = WasteCategory::find(filter_var($this->input('kategori_id'), FILTER_VALIDATE_INT) ?: 0);

        $type = $this->route('waste_type');
        $bankId = $type ? $type->bank_sampah_id : $this->input('bank_sampah_id');

        return [
            'bank_sampah_id' => $type ? ['exclude'] : ['required', 'integer', 'exists:bank_sampah,id'],
            'name' => ['required', 'string', 'max:100', Rule::unique('jenis_sampah', 'nama_jenis')
                ->where('kategori_id', $category?->id)->where('bank_sampah_id', $bankId)->ignore($this->route('waste_type'))],
            'kategori_id' => ['required', 'integer', 'exists:kategori_sampah,id'],
            'bernilai_jual' => ['required', 'boolean', Rule::when(! in_array($category?->kode, WasteType::INORGANIC, true), ['in:0'])],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
