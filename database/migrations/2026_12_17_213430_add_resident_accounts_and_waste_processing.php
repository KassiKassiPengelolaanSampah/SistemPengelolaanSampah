<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('no_hp', 16)->nullable()->unique();
        });
        Schema::table('nasabah', function (Blueprint $table): void {
            $table->string('no_kk', 16)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });
        Schema::table('mutasi_tabungan', function (Blueprint $table): void {
            $table->uuid('request_key')->nullable()->unique();
        });
        Schema::table('jenis_sampah', function (Blueprint $table): void {
            $table->foreignId('bank_sampah_id')->nullable()->constrained('bank_sampah')->restrictOnDelete();
            $table->unique(['kategori_id', 'nama_jenis', 'bank_sampah_id'], 'jenis_per_bank_unique');
        });
        Schema::table('jenis_sampah', function (Blueprint $table): void {
            $table->dropUnique(['kategori_id', 'nama_jenis']);
        });
        Schema::create('pengolahan_sampah', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bank_sampah_id')->constrained('bank_sampah')->restrictOnDelete();
            $table->foreignId('jenis_sampah_id')->constrained('jenis_sampah')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->date('tanggal');
            $table->string('proses', 20);
            $table->string('tujuan', 150);
            $table->decimal('berat_kg', 12, 3);
            $table->decimal('hasil_kompos_kg', 12, 3)->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->index(['bank_sampah_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::table('jenis_sampah', function (Blueprint $table): void {
            $table->unique(['kategori_id', 'nama_jenis']);
        });
        Schema::table('jenis_sampah', function (Blueprint $table): void {
            $table->dropUnique('jenis_per_bank_unique');
            $table->dropConstrainedForeignId('bank_sampah_id');
        });
        Schema::dropIfExists('pengolahan_sampah');
        Schema::table('mutasi_tabungan', function (Blueprint $table): void {
            $table->dropUnique(['request_key']);
            $table->dropColumn('request_key');
        });
        Schema::table('nasabah', function (Blueprint $table): void {
            $table->dropUnique(['no_kk']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('no_kk');
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['no_hp']);
            $table->dropColumn('no_hp');
        });
    }
};
