<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

abstract class ReportWorkbook
{
    protected const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    protected const Title = 1;

    protected const Metadata = 2;

    protected const Weight = 3;

    protected const Total = 5;

    protected const TotalWeight = 6;

    protected const Date = 8;

    protected const Rupiah = 9;

    protected const TotalRupiah = 10;

    protected const Heading = 11;

    protected const Description = 12;

    protected function textCell(string $ref, string $value, int $style = 0): string
    {
        $text = htmlspecialchars($value, ENT_XML1 | ENT_DISALLOWED | ENT_SUBSTITUTE, 'UTF-8');

        return '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t>'.$text.'</t></is></c>';
    }

    protected function package(string $sheet, string $sheetName): string
    {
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
            $zip->addFromString('xl/workbook.xml', '<workbook xmlns="'.self::NS.'" xmlns:r="'.self::REL.'"><sheets><sheet name="'.htmlspecialchars($sheetName, ENT_XML1 | ENT_QUOTES, 'UTF-8').'" sheetId="1" r:id="rId1"/></sheets></workbook>');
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

    private function styles(): string
    {
        return '<styleSheet xmlns="'.self::NS.'">
            <numFmts count="3"><numFmt numFmtId="164" formatCode="#,##0.000"/>
            <numFmt numFmtId="165" formatCode="dd/mm/yyyy"/>
            <numFmt numFmtId="166" formatCode="&quot;Rp &quot;#,##0.00"/></numFmts>
            <fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="15"/><color rgb="FFFFFFFF"/></font><font><b/><sz val="11"/><color rgb="FF123D30"/></font></fonts>
            <fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF123D30"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFD8EDBE"/></patternFill></fill></fills>
            <borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
            <cellXfs count="13"><xf xfId="0"/><xf xfId="0" fontId="1" fillId="2" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" indent="1" horizontal="left"/></xf><xf xfId="0" fontId="2" fillId="3" applyFont="1" applyFill="1"/>
            <xf xfId="0" numFmtId="164" applyNumberFormat="1" applyAlignment="1"><alignment vertical="center"/></xf><xf xfId="0" numFmtId="4" applyNumberFormat="1"/>
            <xf xfId="0" fontId="2" fillId="3" applyFont="1" applyFill="1"/>
            <xf xfId="0" fontId="2" fillId="3" numFmtId="164" applyFont="1" applyFill="1" applyNumberFormat="1"/>
            <xf xfId="0" fontId="2" fillId="3" numFmtId="4" applyFont="1" applyFill="1" applyNumberFormat="1"/>
            <xf xfId="0" numFmtId="165" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
            <xf xfId="0" numFmtId="166" applyNumberFormat="1" applyAlignment="1"><alignment vertical="center"/></xf>
            <xf xfId="0" fontId="2" fillId="3" numFmtId="166" applyFont="1" applyFill="1" applyNumberFormat="1"/>
            <xf xfId="0" fontId="2" fillId="3" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
            <xf xfId="0" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf></cellXfs>
            <cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }
}
