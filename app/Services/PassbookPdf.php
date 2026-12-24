<?php

namespace App\Services;

use App\Models\SavingsEntry;
use Illuminate\Support\Collection;

class PassbookPdf
{
    public function render(Collection $entries, Collection $customers, Collection $banks): string
    {
        $pages = $entries->groupBy(fn (SavingsEntry $entry): string => $entry->nasabah_id.'-'.$entry->bank_sampah_id)
            ->flatMap(fn (Collection $account): Collection => $account->chunk(23));
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];
        $references = [];
        foreach ($pages as $index => $rows) {
            $account = $rows->first();
            $customer = $customers[$account->nasabah_id];
            $bank = $banks[$account->bank_sampah_id];
            $number = $index + 1;
            $content = "0.07 0.23 0.18 rg 0 490 842 105 re f\n1 1 1 rg\n";
            $content .= $this->text(32, 559, 20, 'Kassi-Kassi   /   Buku tabungan');
            $content .= $this->text(32, 533, 12, mb_strimwidth($customer->name, 0, 60, '...').'   /   '.$customer->no_induk);
            $content .= $this->text(32, 511, 12, mb_strimwidth($bank->name, 0, 85, '...'));
            $content .= "0.07 0.23 0.18 rg\n";
            $columns = [32, 124, 323, 491, 659];
            foreach (['Tanggal', 'Transaksi', 'Masuk (Rp)', 'Keluar (Rp)', 'Saldo (Rp)'] as $column => $label) {
                $content .= $this->text($columns[$column], 467, 11, $label);
            }
            $y = 444;
            foreach ($rows as $row) {
                $values = [$row->tanggal->format('d/m/Y'), $row->setoran_id ? 'Setoran #'.$row->setoran_id : ucfirst($row->jenis_mutasi)];
                foreach (['kredit', 'debit', 'saldo'] as $field) {
                    $values[] = number_format((float) $row->$field, 2, ',', '.');
                }
                foreach ($values as $column => $value) {
                    $content .= $this->text($columns[$column], $y, 10, $value);
                }
                $y -= 17;
            }
            $content .= $this->text(32, 30, 11, 'Saldo akhir halaman   Rp '.number_format((float) $rows->last()->saldo, 2, ',', '.'));
            $content .= $this->text(690, 30, 10, "Halaman $number / ".$pages->count());
            $id = count($objects) + 1;
            $references[] = "$id 0 R";
            $objects[$id] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R >> >> /Contents '.($id + 1).' 0 R >>';
            $objects[$id + 1] = '<< /Length '.strlen($content)." >>\nstream\n".$content.'endstream';
        }
        $objects[2] = '<< /Type /Pages /Count '.count($references).' /Kids [ '.implode(' ', $references).' ] >>';
        $pdf = "%PDF-1.4\n";
        $count = count($objects) + 1;
        $xref = "xref\n0 $count\n0000000000 65535 f \n";
        foreach ($objects as $id => $body) {
            $xref .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "$id 0 obj\n$body\nendobj\n";
        }

        return $pdf.$xref."trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    }

    private function text(int $x, int $y, int $size, string $value): string
    {
        $hex = bin2hex(mb_convert_encoding($value, 'Windows-1252', 'UTF-8'));

        return "BT /F1 $size Tf $x $y Td <$hex> Tj ET\n";
    }
}
