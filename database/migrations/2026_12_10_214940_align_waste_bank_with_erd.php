<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_sampah', function (Blueprint $table): void {
            $table->id();
            $table->string('nomor_induk', 50)->nullable()->unique();
            $table->string('nama_bank_sampah');
            $table->string('rw', 10)->nullable();
            $table->text('alamat')->nullable();
            $table->string('no_telepon', 25)->nullable();
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('bank_sampah_id')->nullable()->constrained('bank_sampah')->restrictOnDelete();
        });
        Schema::create('bank_sampah_user', function (Blueprint $table): void {
            $table->foreignId('bank_sampah_id')->constrained('bank_sampah')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['bank_sampah_id', 'user_id']);
        });
        Schema::create('nasabah', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bank_sampah_id')->constrained('bank_sampah')->restrictOnDelete();
            $table->string('no_induk', 50);
            $table->string('nama');
            $table->text('alamat')->nullable();
            $table->string('no_telepon', 25)->nullable();
            $table->unsignedInteger('jumlah_anggota_kk')->default(1);
            $table->string('rt', 3)->nullable();
            $table->string('rw', 3)->nullable();
            $table->timestamps();
            $table->unique(['bank_sampah_id', 'no_induk']);
        });
        Schema::create('kategori_sampah', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama_kategori', 50);
            $table->timestamps();
        });
        Schema::create('jenis_sampah', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kategori_id')->constrained('kategori_sampah')->restrictOnDelete();
            $table->string('nama_jenis');
            $table->boolean('bernilai_jual')->default(false);
            $table->string('satuan', 20)->default('Kg');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['kategori_id', 'nama_jenis']);
        });
        Schema::create('harga_sampah', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bank_sampah_id')->constrained('bank_sampah')->restrictOnDelete();
            $table->foreignId('jenis_sampah_id')->constrained('jenis_sampah')->restrictOnDelete();
            $table->decimal('harga_per_kg', 15, 2);
            $table->date('berlaku_mulai');
            $table->date('berlaku_sampai')->nullable();
            $table->timestamps();
            $table->unique(['bank_sampah_id', 'jenis_sampah_id', 'berlaku_mulai'], 'harga_bank_jenis_mulai_unique');
        });
        Schema::create('setoran_sampah', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bank_sampah_id')->constrained('bank_sampah')->restrictOnDelete();
            $table->foreignId('nasabah_id')->constrained('nasabah')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('tanggal');
            $table->decimal('total_berat', 14, 3);
            $table->decimal('total_harga', 16, 2);
            $table->string('metode_pembayaran', 20)->nullable();
            $table->string('status', 20)->default('selesai');
            $table->text('keterangan')->nullable();
            $table->uuid('request_key')->nullable();
            $table->string('request_hash', 64)->nullable();
            $table->timestamps();
            $table->unique(['recorded_by', 'request_key']);
            $table->index(['bank_sampah_id', 'tanggal']);
        });
        foreach (['detail_setoran_sampah', 'detail_setoran_non_nilai'] as $detail) {
            Schema::create($detail, function (Blueprint $table) use ($detail): void {
                $table->id();
                $table->foreignId('setoran_id')->constrained('setoran_sampah')->cascadeOnDelete();
                $table->foreignId('jenis_sampah_id')->constrained('jenis_sampah')->restrictOnDelete();
                $table->decimal('berat_kg', 12, 3);
                $table->string('item_name');
                $table->string('category', 20);
                $table->timestamps();
                if ($detail === 'detail_setoran_sampah') {
                    $table->decimal('harga_per_kg', 15, 2);
                    $table->decimal('subtotal', 16, 2);
                } else {
                    $table->text('keterangan')->nullable();
                }
            });
        }
        Schema::create('mutasi_tabungan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bank_sampah_id')->constrained('bank_sampah')->restrictOnDelete();
            $table->foreignId('nasabah_id')->constrained('nasabah')->restrictOnDelete();
            $table->foreignId('setoran_id')->nullable()->unique()->constrained('setoran_sampah')->restrictOnDelete();
            $table->dateTime('tanggal');
            $table->string('jenis_mutasi', 20);
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('kredit', 18, 2)->default(0);
            $table->decimal('saldo', 18, 2);
            $table->string('status', 20)->default('berhasil');
            $table->foreignId('dikonfirmasi_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('dikonfirmasi_pada')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->index(['bank_sampah_id', 'nasabah_id', 'tanggal'], 'mutasi_bank_nasabah_tanggal_index');
        });
        Schema::create('penjualan_sampah', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bank_sampah_id')->constrained('bank_sampah')->restrictOnDelete();
            $table->dateTime('tanggal')->index();
            $table->string('nama_pembeli', 150);
            $table->decimal('total_berat', 14, 3);
            $table->decimal('total_harga', 16, 2);
            $table->string('status', 20)->default('selesai');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
        Schema::create('detail_penjualan_sampah', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('penjualan_id')->constrained('penjualan_sampah')->cascadeOnDelete();
            $table->foreignId('jenis_sampah_id')->constrained('jenis_sampah')->restrictOnDelete();
            $table->decimal('berat_kg', 12, 3);
            $table->decimal('harga_per_kg', 15, 2);
            $table->decimal('subtotal', 16, 2);
        });
        Schema::create('pengangkutan_sampah', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bank_sampah_id')->constrained('bank_sampah')->restrictOnDelete();
            $table->dateTime('tanggal_angkut');
            $table->string('tujuan', 150);
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->index(['bank_sampah_id', 'tanggal_angkut']);
        });
        Schema::create('detail_pengangkutan_sampah', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pengangkutan_id')->constrained('pengangkutan_sampah')->cascadeOnDelete();
            $table->foreignId('jenis_sampah_id')->constrained('jenis_sampah')->restrictOnDelete();
            $table->decimal('berat_kg', 12, 3);
        });
    }

    public function down(): void
    {
        foreach (['detail_pengangkutan_sampah', 'pengangkutan_sampah', 'detail_penjualan_sampah', 'penjualan_sampah', 'mutasi_tabungan', 'detail_setoran_non_nilai', 'detail_setoran_sampah', 'setoran_sampah', 'harga_sampah', 'jenis_sampah', 'kategori_sampah', 'nasabah', 'bank_sampah_user'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('bank_sampah_id'));
        Schema::dropIfExists('bank_sampah');
    }
};
