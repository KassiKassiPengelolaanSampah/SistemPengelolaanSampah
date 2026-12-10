<?php

namespace Database\Seeders;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\User;
use App\Models\WasteCategory;
use App\Models\WastePrice;
use App\Models\WasteType;
use App\Services\RecordDeposit;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }
        $password = config('kassi.demo_password');
        if (! is_string($password) || strlen($password) < 12) {
            throw new \RuntimeException('Isi DEMO_PASSWORD minimal 12 karakter untuk membuat data contoh lokal.');
        }
        $this->account('kelurahan@kassi.test', 'Kelurahan Kassi-Kassi (Contoh)', 'kelurahan', $password);
        $this->account('admin@kassi.test', 'Admin Sistem (Contoh)', 'admin_sistem', $password);
        $types = [];
        foreach ([['Sisa dapur (contoh)', 'organik', 0], ['Botol PET (contoh)', 'plastik', 3000], ['Kardus (contoh)', 'non_plastik', 1500], ['Residu rumah tangga (contoh)', 'residu', 0]] as [$name, $category, $price]) {
            $type = WasteType::firstOrCreate(['nama_jenis' => $name], [
                'kategori_id' => WasteCategory::where('kode', $category)->sole()->id, 'bernilai_jual' => $price > 0, 'is_active' => true,
            ]);
            $types[] = [$type, $price];
        }
        $date = now()->startOfMonth()->toDateString();
        for ($number = 1; $number <= 8; $number++) {
            $code = 'KK-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT);
            $bank = Bank::firstOrCreate(['nomor_induk' => $code], ['name' => 'Bank Sampah Contoh '.$number, 'address' => 'Alamat contoh Kelurahan Kassi-Kassi.']);
            $manager = $this->account('pengelola'.$number.'@kassi.test', 'Pengelola Contoh '.$number, 'pengelola', $password);
            if (! $manager->banks()->exists()) {
                $manager->bank_sampah_id = $bank->id;
                $manager->save();
                $manager->banks()->attach($bank);
            }
            foreach ($types as [$type, $price]) {
                if ($price > 0 && ! WastePrice::where('bank_sampah_id', $bank->id)->where('jenis_sampah_id', $type->id)->exists()) {
                    WastePrice::create(['bank_sampah_id' => $bank->id, 'jenis_sampah_id' => $type->id, 'harga_per_kg' => $price, 'berlaku_mulai' => $date]);
                }
            }
            $customer = Customer::firstOrCreate(['bank_sampah_id' => $bank->id, 'nama' => 'Nasabah Contoh '.$number], [
                'no_induk' => 'NSB-DEMO-'.$number, 'address' => 'Alamat nasabah contoh', 'rt' => '01', 'rw' => '01',
            ]);
            if (! Deposit::where('nasabah_id', $customer->id)->exists() && $manager->canAccessBank($bank->id)) {
                app(RecordDeposit::class)->handle($manager, [
                    'bank_id' => $bank->id, 'customer_id' => $customer->id, 'deposited_at' => $date,
                    'metode_pembayaran' => 'tunai', 'notes' => 'Data contoh untuk demonstrasi.',
                    'items' => [
                        ['waste_type_id' => $types[0][0]->id, 'weight_kg' => '2.000'],
                        ['waste_type_id' => $types[1][0]->id, 'weight_kg' => '1.250'],
                        ['waste_type_id' => $types[3][0]->id, 'weight_kg' => '0.500'],
                    ],
                ]);
            }
        }
    }

    private function account(string $email, string $name, string $role, string $password): User
    {
        $user = User::firstOrNew(['email' => $email]);
        if (! $user->exists) {
            $user->fill(compact('name', 'password'));
            $user->role = $role;
            $user->save();
        }

        return $user;
    }
}
