<?php

namespace Database\Seeders;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\User;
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

        $kelurahan = User::firstOrNew(['email' => 'kelurahan@kassi.test']);
        if (! $kelurahan->exists) {
            $kelurahan->fill(['name' => 'Kelurahan Kassi-Kassi (Contoh)', 'password' => $password]);
            $kelurahan->role = 'kelurahan';
            $kelurahan->save();
        }

        $types = [];
        foreach ([
            ['Sisa dapur (contoh)', 'organik', 0],
            ['Botol PET (contoh)', 'anorganik', 3000],
            ['Kardus (contoh)', 'anorganik', 1500],
            ['Residu rumah tangga (contoh)', 'residu', 0],
        ] as [$name, $category, $price]) {
            $types[] = WasteType::firstOrCreate(['name' => $name], ['category' => $category, 'price_per_kg' => $price, 'is_active' => true]);
        }
        for ($number = 1; $number <= 8; $number++) {
            $code = 'KK-'.str_pad($number, 2, '0', STR_PAD_LEFT);
            $bank = Bank::firstOrCreate(['code' => $code], ['name' => 'Bank Sampah Contoh '.$number, 'address' => 'Alamat contoh Kelurahan Kassi-Kassi. Ganti dengan data titik resmi.']);
            $manager = User::firstOrNew(['email' => 'pengelola'.$number.'@kassi.test']);
            if (! $manager->exists) {
                $manager->fill(['name' => 'Pengelola Contoh '.$number, 'password' => $password]);
                $manager->role = 'pengelola';
                $manager->save();
            }
            $manager->banks()->syncWithoutDetaching([$bank->id]);
            $customer = Customer::firstOrCreate(['bank_id' => $bank->id, 'name' => 'Nasabah Contoh '.$number], ['address' => 'Alamat nasabah contoh', 'rt' => '01', 'rw' => '01']);
            if (! Deposit::where('customer_id', $customer->id)->exists()) {
                app(RecordDeposit::class)->handle($manager, [
                    'bank_id' => $bank->id, 'customer_id' => $customer->id,
                    'deposited_at' => now()->startOfMonth()->toDateString(), 'notes' => 'Data contoh untuk demonstrasi.',
                    'items' => [
                        ['waste_type_id' => $types[0]->id, 'weight_kg' => '2.000'],
                        ['waste_type_id' => $types[1]->id, 'weight_kg' => '1.250'],
                        ['waste_type_id' => $types[3]->id, 'weight_kg' => '0.500'],
                    ],
                ]);
            }
        }
    }
}
