# Bank Sampah Kassi-Kassi

Aplikasi untuk delapan titik Bank Sampah Kelurahan Kassi-Kassi. Pengelola mendaftarkan nasabah, mencatat setoran dan tabungan, serta mencatat penjualan ke Unit dan pengangkutan. Kelurahan membaca rekap lintas bank. Admin sistem mengelola master bank, katalog, dan penugasan.

- **Buku A** mencatat beberapa timbangan per setoran. Harga mengikuti bank dan tanggal setoran. Detail menyimpan harga saat transaksi.
- **Buku B** merekap anorganik dari setoran selesai per tanggal, bank, jenis, dan harga. Barang anorganik tanpa nilai tetap dihitung beratnya. Penjualan aktual ke Unit dicatat di menu tersendiri.
- **Buku C** menyimpan nomor induk nasabah dan bank pendaftarannya.
- **Buku D** mencatat kredit setoran tabungan. Setoran tunai tidak mengubah saldo.
- **Monitoring** menghitung berat diterima pada bulan setoran dan berat diangkut pada bulan pengangkutan.

Lihat [laporan migrasi](MIGRASI-SIPS.md) untuk pemetaan modul, perbedaan ERD, dan keputusan yang masih diperlukan.

## Menjalankan aplikasi

Gunakan PHP **8.3 atau lebih baru**, Composer, MySQL, dan Node.js. Di laptop ini PHP 8.4.28 ada di `D:\tools\php84`. Jika terminal memilih PHP 8.2 dari XAMPP, aktifkan PHP 8.4 untuk sesi PowerShell tersebut. Baris PHPRC menunjuk konfigurasi pengujian sementara yang disiapkan pada laptop ini.

```powershell
$env:Path = "D:\tools\php84;$env:Path"
$env:PHPRC = "$env:TEMP\kassi-php84"
php -v
composer -V
composer install
composer check-platform-reqs --lock
npm.cmd ci --ignore-scripts
npm.cmd run build
```

Untuk instalasi baru, salin `.env.example` menjadi `.env`, buat database MySQL kosong, isi konfigurasi database, lalu jalankan `php artisan key:generate`. Untuk database pengembangan yang sudah ada, simpan cadangan sebelum menjalankan migrasi.

```powershell
php artisan migrate
php artisan db:seed
php artisan serve
```

Seeder hanya membuat data demo pada lingkungan lokal atau testing, dengan kata sandi sesuai `DEMO_PASSWORD`. Admin demo `admin@kassi.test`, Kelurahan `kelurahan@kassi.test`, dan pengelola `pengelola1@kassi.test` sampai `pengelola8@kassi.test`. Nama, alamat, dan penugasan resmi perlu diisi sesuai data lapangan. Pada upgrade, akun Kelurahan tetap berperan sebagai Kelurahan. Jalankan seeder pada lingkungan demo bila memerlukan akun admin demo.

## Pengujian

```powershell
composer validate --strict
php artisan route:list
php artisan test
```

Pengujian default memakai SQLite in-memory. Bila menggunakan MySQL, arahkan `DB_CONNECTION` dan `DB_DATABASE` ke database khusus pengujian. Suite memakai `RefreshDatabase`, yang dapat membuat ulang tabel pada database itu.
