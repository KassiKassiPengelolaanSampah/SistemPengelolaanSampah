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
        return $this->route('waste_type') ? $this->user()->isSystemAdmin() : Gate::allows('manage-catalog');
    }

    public function rules(): array
    {
        $category = WasteCategory::find(filter_var($this->input('kategori_id'), FILTER_VALIDATE_INT) ?: 0);

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('jenis_sampah', 'nama_jenis')
                ->where('kategori_id', $category?->id)->ignore($this->route('waste_type'))],
            'kategori_id' => ['required', 'integer', 'exists:kategori_sampah,id'],
            'bernilai_jual' => ['required', 'boolean', Rule::when(! in_array($category?->kode, WasteType::INORGANIC, true), ['in:0'])],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
