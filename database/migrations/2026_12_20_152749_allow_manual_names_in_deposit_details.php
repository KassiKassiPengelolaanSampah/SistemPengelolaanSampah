<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['detail_setoran_sampah', 'detail_setoran_non_nilai'];

    public function up(): void
    {
        $this->changeTypeColumn(true);
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (DB::table($table)->whereNull('jenis_sampah_id')->exists()) {
                throw new RuntimeException('Setoran manual masih ada. Kolom jenis sampah belum bisa diwajibkan kembali.');
            }
        }

        $this->changeTypeColumn(false);
    }

    private function changeTypeColumn(bool $nullable): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) use ($nullable): void {
                $table->unsignedBigInteger('jenis_sampah_id')->nullable($nullable)->change();
            });
        }
    }
};
