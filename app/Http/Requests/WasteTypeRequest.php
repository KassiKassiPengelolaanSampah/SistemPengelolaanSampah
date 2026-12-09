<?php

namespace App\Http\Requests;

use App\Models\WasteType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WasteTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isKelurahan();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('waste_types')->ignore($this->route('waste_type'))],
            'category' => ['required', Rule::in(WasteType::CATEGORIES)],
            'price_per_kg' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:10000000', Rule::when($this->input('category') !== 'anorganik', ['in:0'])],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
