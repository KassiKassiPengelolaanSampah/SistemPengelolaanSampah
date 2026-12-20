<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BankDetailRequest extends FormRequest
{
    public const TABS = [
        'summary' => 'Ringkasan',
        'customers' => 'Nasabah',
        'deposits' => 'Setoran (Buku A)',
        'book-b' => 'Buku B (Rekap Anorganik)',
        'savings' => 'Tabungan',
        'residue' => 'Residu ke TPA',
        'reports' => 'Rekap Bulanan',
    ];

    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('bank'));
    }

    public function rules(): array
    {
        return [
            'tab' => ['sometimes', 'string', Rule::in(array_keys(self::TABS))],
            'date' => ['nullable', 'date_format:Y-m-d', 'prohibits:month,year'],
            'month' => ['nullable', 'date_format:Y-m', 'prohibits:year'],
            'year' => ['nullable', 'date_format:Y', 'integer', 'between:1000,9998'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /** @return array{start: CarbonImmutable, end: CarbonImmutable, period: string, filters: array<string, string>, periodLabel: string} */
    public function period(): array
    {
        $data = $this->validated();
        $period = isset($data['date']) ? 'date' : (isset($data['year']) ? 'year' : 'month');
        [$format, $label] = match ($period) {
            'date' => ['Y-m-d', 'j F Y'],
            'year' => ['Y', 'Y'],
            default => ['Y-m', 'F Y'],
        };
        $start = CarbonImmutable::createFromFormat('!'.$format, $data[$period] ?? now()->format($format))->locale('id');
        $end = match ($period) {
            'date' => $start->addDay(),
            'year' => $start->addYear(),
            default => $start->addMonth(),
        };

        return [
            'start' => $start, 'end' => $end, 'period' => $period,
            'filters' => [$period => $start->format($format)],
            'periodLabel' => $start->translatedFormat($label),
        ];
    }
}
