<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $now = now();
            foreach (['plastik' => 'Plastik', 'non_plastik' => 'Nonplastik', 'organik' => 'Organik', 'residu' => 'Residu'] as $code => $name) {
                DB::table('kategori_sampah')->insert(['kode' => $code, 'nama_kategori' => $name, 'created_at' => $now, 'updated_at' => $now]);
            }
            $categories = DB::table('kategori_sampah')->pluck('id', 'kode');
            $this->copy('banks', 'bank_sampah', ['code' => 'nomor_induk', 'name' => 'nama_bank_sampah', 'address' => 'alamat']);
            DB::table('bank_sampah_user')->insertUsing(['bank_sampah_id', 'user_id', 'created_at', 'updated_at'], DB::table('bank_user')->select('bank_id', 'user_id', 'created_at', 'updated_at'));
            DB::table('bank_user')->select('user_id')->selectRaw('MIN(bank_id) AS bank_id')->groupBy('user_id')->havingRaw('COUNT(*) = 1')->orderBy('user_id')->each(function ($row): void {
                DB::table('users')->where('role', 'pengelola')->where('id', $row->user_id)->update(['bank_sampah_id' => $row->bank_id]);
            });
            $this->copy('customers', 'nasabah', ['bank_id' => 'bank_sampah_id', 'name' => 'nama', 'address' => 'alamat', 'phone' => 'no_telepon', 'rt' => 'rt', 'rw' => 'rw'], fn ($row): array => ['no_induk' => 'NSB-'.str_pad((string) $row->id, 5, '0', STR_PAD_LEFT)]);
            $this->copy('waste_types', 'jenis_sampah', ['name' => 'nama_jenis', 'is_active' => 'is_active'], function ($row) use ($categories): array {
                $category = $this->category($row->category, $row->name);

                return ['kategori_id' => $categories[$category], 'bernilai_jual' => $row->category === 'anorganik' && $row->price_per_kg > 0];
            });
            $bankIds = DB::table('bank_sampah')->pluck('id');
            DB::table('waste_types')->where('category', 'anorganik')->where('price_per_kg', '>', 0)->orderBy('id')->each(function ($type) use ($bankIds, $now): void {
                foreach ($bankIds as $bankId) {
                    DB::table('harga_sampah')->insert(['bank_sampah_id' => $bankId, 'jenis_sampah_id' => $type->id, 'harga_per_kg' => $type->price_per_kg, 'berlaku_mulai' => $now->toDateString(), 'created_at' => $now, 'updated_at' => $now]);
                }
            });
            $this->copy('deposits', 'setoran_sampah', ['bank_id' => 'bank_sampah_id', 'customer_id' => 'nasabah_id', 'recorded_by' => 'recorded_by', 'deposited_at' => 'tanggal', 'total_weight' => 'total_berat', 'total_amount' => 'total_harga', 'notes' => 'keterangan']);
            DB::table('deposit_items')->orderBy('id')->each(function ($row): void {
                $values = [
                    'id' => $row->id, 'setoran_id' => $row->deposit_id, 'jenis_sampah_id' => $row->waste_type_id,
                    'item_name' => $row->item_name, 'category' => $this->category($row->category, $row->item_name),
                    'berat_kg' => $row->weight_kg, 'created_at' => $row->created_at, 'updated_at' => $row->updated_at,
                ];
                if ($row->price_per_kg > 0) {
                    DB::table('detail_setoran_sampah')->insert($values + ['harga_per_kg' => $row->price_per_kg, 'subtotal' => $row->subtotal]);
                } else {
                    DB::table('detail_setoran_non_nilai')->insert($values);
                }
            });
        });
    }

    public function down(): void
    {
        if (DB::table('bank_sampah')->exists() || DB::table('jenis_sampah')->exists()) {
            throw new RuntimeException('Gunakan pemulihan backup untuk rollback migrasi ERD yang berisi data.');
        }
        DB::table('kategori_sampah')->delete();
    }

    private function copy(string $source, string $target, array $columns, ?Closure $extra = null): void
    {
        DB::table($source)->orderBy('id')->each(function ($row) use ($target, $columns, $extra): void {
            $values = ['id' => $row->id, 'created_at' => $row->created_at, 'updated_at' => $row->updated_at];
            foreach ($columns as $from => $to) {
                $values[$to] = $row->{$from};
            }
            DB::table($target)->insert($values + ($extra ? $extra($row) : []));
        });
    }

    private function category(string $category, string $name): string
    {
        if ($category !== 'anorganik') {
            return $category;
        }

        return preg_match('/plastik|\bPET\b|\bHDPE\b|\bPP\b/i', $name) ? 'plastik' : 'non_plastik';
    }
};
