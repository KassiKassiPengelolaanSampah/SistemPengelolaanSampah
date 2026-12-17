<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

class MonthlyWorkbook
{
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    public function render(Collection $rows, string $month, User $user): string
    {
        $columns = [
            'count' => 'Setoran', 'organik' => 'Organik (kg)', 'plastik' => 'Plastik (kg)',
            'non_plastik' => 'Nonplastik (kg)', 'residu' => 'Residu (kg)', 'weight' => 'Total (kg)',
            'cash' => 'Tunai (Rp)', 'saved' => 'Ditabung (Rp)', 'amount' => 'Nilai (Rp)', 'withdrawn' => 'Pencairan (Rp)',
        ];
        if (! $user->isResident()) {
            $columns += ['disposed' => 'Ke TPA (kg)', 'compost' => 'Kompos (kg)'];
        }
        $last = chr(66 + count($columns));
        $sheet = '<worksheet xmlns="'.self::NS.'"><sheetViews><sheetView workbookViewId="0" showGridLines="0"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>
            <cols><col min="1" max="1" width="16" customWidth="1"/><col min="2" max="2" width="36" customWidth="1"/><col min="3" max="14" width="20" customWidth="1"/></cols><sheetData>';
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

        $file = tempnam(sys_get_temp_dir(), 'kassi-');
        if ($file === false) {
            throw new RuntimeException('Berkas sementara Excel gagal dibuat.');
        }
        try {
            $zip = new ZipArchive;
            if ($zip->open($file, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Berkas Excel gagal dibuka.');
            }
            $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
                <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
                <Default Extension="xml" ContentType="application/xml"/>
                <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
                <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
                <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
            $relations = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $zip->addFromString('_rels/.rels', $relations.'<Relationship Id="rId1" Type="'.self::REL.'/officeDocument" Target="xl/workbook.xml"/></Relationships>');
            $zip->addFromString('xl/workbook.xml', '<workbook xmlns="'.self::NS.'" xmlns:r="'.self::REL.'"><sheets><sheet name="Setoran" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', $relations.'<Relationship Id="rId1" Type="'.self::REL.'/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="'.self::REL.'/styles" Target="styles.xml"/></Relationships>');
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
            $zip->addFromString('xl/styles.xml', $this->styles());
            if (! $zip->close()) {
                throw new RuntimeException('Berkas Excel gagal disimpan.');
            }

            return file_get_contents($file);
        } finally {
            unlink($file);
        }
    }

    private function row(int $index, array $values, int $style): string
    {
        $xml = '<row r="'.$index.'" ht="'.($index === 1 ? 32 : 22).'" customHeight="1">';
        foreach ($values as $column => $value) {
            $ref = chr(65 + $column).$index;
            if ($index <= 4 || $column < 2) {
                $text = htmlspecialchars((string) $value, ENT_XML1 | ENT_DISALLOWED | ENT_SUBSTITUTE, 'UTF-8');
                $xml .= '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t>'.$text.'</t></is></c>';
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

    private function styles(): string
    {
        return '<styleSheet xmlns="'.self::NS.'">
            <numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.000"/></numFmts>
            <fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="15"/><color rgb="FFFFFFFF"/></font><font><b/><sz val="11"/><color rgb="FF123D30"/></font></fonts>
            <fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF123D30"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFD8EDBE"/></patternFill></fill></fills>
            <borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
            <cellXfs count="8"><xf xfId="0"/><xf xfId="0" fontId="1" fillId="2" applyFont="1" applyFill="1"/><xf xfId="0" fontId="2" fillId="3" applyFont="1" applyFill="1"/>
            <xf xfId="0" numFmtId="164" applyNumberFormat="1"/><xf xfId="0" numFmtId="4" applyNumberFormat="1"/>
            <xf xfId="0" fontId="2" fillId="3" applyFont="1" applyFill="1"/>
            <xf xfId="0" fontId="2" fillId="3" numFmtId="164" applyFont="1" applyFill="1" applyNumberFormat="1"/>
            <xf xfId="0" fontId="2" fillId="3" numFmtId="4" applyFont="1" applyFill="1" applyNumberFormat="1"/></cellXfs>
            <cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }
}
