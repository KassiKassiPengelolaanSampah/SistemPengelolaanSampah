<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

class MonthlyWorkbook extends ReportWorkbook
{
    public function render(Collection $rows, string $month, User $user): string
    {
        $columns = [
            'count' => 'Jumlah Transaksi', 'organik' => 'Organik (kg)', 'plastik' => 'Plastik (kg)',
            'non_plastik' => 'Nonplastik (kg)', 'residu' => 'Residu (kg)', 'weight' => 'Total Berat (kg)',
            'cash' => 'Dibayar Tunai (Rp)', 'saved' => 'Masuk Tabungan (Rp)', 'amount' => 'Total Nilai Setoran (Rp)', 'withdrawn' => 'Pencairan (Rp)',
        ];
        if (! $user->isResident()) {
            $columns['disposed'] = 'Residu ke TPA (kg)';
        }
        $last = chr(66 + count($columns));
        $sheet = '<worksheet xmlns="'.self::NS.'"><sheetViews><sheetView workbookViewId="0" showGridLines="0"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>
            <cols><col min="1" max="1" width="16" customWidth="1"/><col min="2" max="2" width="36" customWidth="1"/>
            <col min="3" max="8" width="20" customWidth="1"/><col min="9" max="11" width="27" customWidth="1"/>
            <col min="12" max="13" width="20" customWidth="1"/></cols><sheetData>';
        $sheet .= $this->row(1, ['KASSI-KASSI    /    Laporan setoran bank sampah'], 1);
        $sheet .= $this->row(2, ['Periode '.$month.'    |    '.$user->name.'    |    '.count($rows).' titik layanan'], 2);
        $sheet .= $this->row(4, ['Kode', 'Bank penerima', ...array_values($columns)], 2);
        $index = 5;
        foreach ($rows as $row) {
            $values = [(string) $row['bank']->code, $row['bank']->name];
            foreach ($columns as $key => $label) {
                $values[] = $row[$key];
            }
            $sheet .= $this->row($index++, $values, 0);
        }
        $totals = ['', 'TOTAL'];
        foreach ($columns as $key => $label) {
            $totals[] = $rows->sum($key);
        }
        $sheet .= $this->row($index, $totals, 5);
        $sheet .= '</sheetData><autoFilter ref="A4:'.$last.($index - 1).'"/><mergeCells count="2"><mergeCell ref="A1:'.$last.'1"/><mergeCell ref="A2:'.$last.'2"/></mergeCells><pageSetup orientation="landscape" fitToWidth="1"/></worksheet>';

        return $this->package($sheet, 'Setoran');
    }

    private function row(int $index, array $values, int $style): string
    {
        $xml = '<row r="'.$index.'" ht="'.($index === 1 ? 32 : 22).'" customHeight="1">';
        foreach ($values as $column => $value) {
            $ref = chr(65 + $column).$index;
            if ($index <= 4 || $column < 2) {
                $xml .= $this->textCell($ref, (string) $value, $style);
            } else {
                $numericStyle = match (true) {
                    $column === 2 => $style,
                    $column >= 8 && $column <= 11 => $style === 5 ? 7 : 4,
                    default => $style === 5 ? 6 : 3,
                };
                $xml .= '<c r="'.$ref.'" s="'.$numericStyle.'"><v>'.$value.'</v></c>';
            }
        }

        return $xml.'</row>';
    }
}
