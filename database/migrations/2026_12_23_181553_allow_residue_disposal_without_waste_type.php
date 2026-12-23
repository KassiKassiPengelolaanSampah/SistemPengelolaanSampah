<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengolahan_sampah', function (Blueprint $table): void {
            $table->unsignedBigInteger('jenis_sampah_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('pengolahan_sampah')->whereNull('jenis_sampah_id')->exists()) {
            throw new RuntimeException('Ada catatan pembuangan residu tanpa jenis katalog.');
        }

        Schema::table('pengolahan_sampah', function (Blueprint $table): void {
            $table->unsignedBigInteger('jenis_sampah_id')->nullable(false)->change();
        });
    }
};
