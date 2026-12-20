<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use ZipArchive;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function firstWorksheet(string $excel, string $sheetName): string
    {
        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        try {
            file_put_contents($file, $excel);
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($file));
            $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
            $styles = $zip->getFromName('xl/styles.xml');
            $workbook = $zip->getFromName('xl/workbook.xml');
            $zip->close();

            foreach ([$sheet, $styles, $workbook] as $xml) {
                $this->assertNotFalse(simplexml_load_string($xml));
            }
            $this->assertStringContainsString('sheet name="'.$sheetName.'"', $workbook);

            $this->assertStringContainsString('Rp ', $styles);

            return $sheet;
        } finally {
            unlink($file);
        }
    }
}
