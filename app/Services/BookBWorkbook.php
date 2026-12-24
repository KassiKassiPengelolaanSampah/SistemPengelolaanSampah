<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;

class BookBWorkbook extends ReportWorkbook
{
    public function render(iterable $rows, string $month, string $bank, string $type): string
    {
        $period = CarbonImmutable::createFromFormat('!Y-m', $month)->locale('id')->translatedFormat('F Y');
        $sheet = '<worksheet xmlns="'.self::NS.'">
            <sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>
            <sheetViews><sheetView workbookViewId="0" showGridLines="0">
                <pane ySplit="5" topLeftCell="A6" activePane="bottomLeft" state="frozen"/>
            </sheetView></sheetViews>
            <cols>
                <col min="1" max="1" width="23" customWidth="1"/>
                <col min="2" max="2" width="38" customWidth="1"/>
                <col min="3" max="3" width="32" customWidth="1"/>
                <col min="4" max="4" width="19" customWidth="1"/>
                <col min="5" max="6" width="24" customWidth="1"/>
            </cols><sheetData>';
        $sheet .= '<row r="1" ht="34" customHeight="1">'.$this->textCell('A1', 'KASSI-KASSI    /    Buku B   —   Rekap anorganik', self::Title).'</row>';
        $sheet .= '<row r="2" ht="22" customHeight="1">'.$this->textCell('A2', "Periode $period    |    Bank Sampah Kelurahan Kassi-Kassi", self::Metadata).'</row>';
        $sheet .= '<row r="3" ht="32" customHeight="1">'.$this->textCell('A3', 'Bank penerima', self::Metadata).$this->textCell('B3', $bank, self::Description).'</row>';
        $sheet .= '<row r="4" ht="26" customHeight="1">'.$this->textCell('A4', 'Jenis anorganik', self::Metadata).$this->textCell('B4', $type, self::Description).'</row>';
        $sheet .= '<row r="5" ht="26" customHeight="1">';
        foreach (['Tanggal setoran', 'Bank penerima', 'Jenis anorganik', 'Berat (kg)', 'Harga per kg', 'Subtotal'] as $column => $label) {
            $sheet .= $this->textCell(chr(65 + $column).'5', $label, self::Heading);
        }
        $sheet .= '</row>';

        $epoch = new DateTimeImmutable('1899-12-30', new DateTimeZone('UTC'));
        $index = 5;
        $weight = $amount = 0;
        foreach ($rows as $row) {
            $index++;
            $date = $epoch->diff(new DateTimeImmutable($row->tanggal, $epoch->getTimezone()))->days;
            $weight += $row->berat_kg;
            $amount += $row->subtotal;
            $lines = max(mb_strwidth($row->nama_bank_sampah) / 32, mb_strwidth($row->item_name) / 26);
            $height = max(22, 17 * ceil($lines));
            $sheet .= '<row r="'.$index.'" ht="'.$height.'" customHeight="1">'
                .$this->numberCell("A$index", $date, self::Date)
                .$this->textCell("B$index", $row->nama_bank_sampah, self::Description)
                .$this->textCell("C$index", BookB::displayName($row->item_name), self::Description)
                .$this->numberCell("D$index", $row->berat_kg, self::Weight)
                .($row->harga_per_kg === null ? $this->textCell("E$index", '—') : $this->numberCell("E$index", $row->harga_per_kg, self::Rupiah))
                .$this->numberCell("F$index", $row->subtotal, self::Rupiah).'</row>';
        }

        $total = $index + 1;
        $merges = ['A1:F1', 'A2:F2', 'B3:F3', 'B4:F4'];
        if ($index === 5) {
            $sheet .= '<row r="6" ht="26" customHeight="1">'.$this->textCell('A6', 'Tidak ada setoran untuk filter ini.', self::Description).'</row>';
            $merges[] = 'A6:F6';
            $total++;
        }
        $sheet .= '<row r="'.$total.'" ht="24" customHeight="1">'
            .$this->textCell("A$total", 'TOTAL', self::Total)
            .$this->textCell("B$total", '', self::Total).$this->textCell("C$total", '', self::Total)
            .$this->numberCell("D$total", round($weight, 3), self::TotalWeight, $index > 5 ? "SUBTOTAL(109,D6:D$index)" : null)
            .$this->textCell("E$total", '', self::Total)
            .$this->numberCell("F$total", round($amount, 2), self::TotalRupiah, $index > 5 ? "SUBTOTAL(109,F6:F$index)" : null)
            .'</row></sheetData>';
        if ($index > 5) {
            $sheet .= '<autoFilter ref="A5:F'.$index.'"/>';
        }
        $sheet .= '<mergeCells count="'.count($merges).'">';
        foreach ($merges as $range) {
            $sheet .= '<mergeCell ref="'.$range.'"/>';
        }
        $sheet .= '</mergeCells><pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>';

        return $this->package($sheet, 'Buku B');
    }

    private function numberCell(string $ref, float $value, int $style, ?string $formula = null): string
    {
        $calculation = $formula !== null ? '<f>'.$formula.'</f>' : '';

        return '<c r="'.$ref.'" s="'.$style.'">'.$calculation.'<v>'.$value.'</v></c>';
    }
}
