# Bank Sampah Kassi-Kassi

Aplikasi pengelolaan delapan titik Bank Sampah untuk Abdimas Kelurahan Kassi-Kassi. Laravel 13, Blade, Vite/Tailwind, dan koneksi MySQL. Antarmuka menggunakan Bahasa Indonesia dan zona waktu Asia/Makassar.

## Fitur yang tersedia

- Login berbasis session, pembatasan percobaan login, dan logout.
- Kelurahan mengelola data bank, akun pengelola, penugasan, jenis sampah, serta harga.
- Pengelola mendaftarkan dan memperbarui nasabah pada bank penugasannya.
- Satu setoran memuat beberapa detail timbangan: organik, anorganik, dan residu.
- Harga, nama item, kategori, berat, serta subtotal disimpan pada detail transaksi. Perubahan katalog tidak mengubah setoran terdahulu.
- Perhitungan memakai gram dan sen dalam bilangan bulat; subtotal dibulatkan ke dua desimal dengan aturan setengah ke atas. Penyimpanan setoran dan detail dilakukan dalam satu transaksi database.
- Riwayat dan detail setoran, dashboard bulanan, rekap per kategori dan bank, serta unduhan CSV.
- Filter, pembacaan detail, perubahan nasabah, dan ekspor dibatasi di server sesuai penugasan bank. Kelurahan dapat membaca seluruh bank.
- Tampilan responsif, pemilihan nasabah sesuai bank, serta tambah/hapus item dan perkiraan nilai pada formulir setoran.

Kelurahan bertugas mengelola master dan membaca laporan; input nasabah/setoran dilakukan pengelola. Setoran yang sudah disimpan dipertahankan sebagai riwayat dan belum menyediakan fitur koreksi/penghapusan.

## Runtime dan dependensi

- PHP minimum **8.3**, dengan konfigurasi Composer `require.php=^8.3` dan `config.platform.php=8.3.0`.
- Laravel yang terkunci: **13.45.0**; PHPUnit **12.5.47**; Laravel Boost **2.11.1**.
- Symfony dikunci pada seri **7.4** agar instalasi mendukung PHP 8.3. Semua dependensi pengembangan ikut diperiksa.
- Node.js dan npm untuk build frontend. Build diverifikasi dengan Node **24.14.1**.
- Ekstensi PHP: openssl, mbstring, fileinfo, PDO/pdo_mysql, dom, xml, xmlwriter, tokenizer, filter, session, serta ekstensi standar yang diperiksa Composer. Untuk tes SQLite aktifkan pdo_sqlite/sqlite3. curl dan zip membantu instalasi Composer.

`config.platform.php` merupakan target resolusi dependensi. Verifikasi runtime tetap memakai `composer check-platform-reqs --lock`; jangan mengabaikan persyaratan platform.

## Menjalankan aplikasi

Pastikan `php -v` dan `composer -V` menunjukkan runtime yang sama dan PHP minimal 8.3.

```powershell
composer install
npm.cmd ci --ignore-scripts
Copy-Item .env.example .env
php artisan key:generate
```

Buat database MySQL kosong bernama `kassi_kassi`, lalu sesuaikan DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD pada `.env`.

```powershell
php artisan migrate --seed
npm.cmd run build
php artisan serve
```

Jangan menimpa `.env` yang sudah ada. Pada instalasi lokal ini, `.env`, application key, database `kassi_kassi`, migrasi, dan data demo sudah disiapkan.

Terminal awal mesin ini memilih PHP 8.2.12 dari XAMPP. PHP 8.4.28 tersedia di `D:\tools\php84`. Untuk menggunakan konfigurasi ekstensi yang telah disiapkan selama pekerjaan ini pada terminal PowerShell baru:

```powershell
$env:Path = "D:\tools\php84;$env:Path"
$env:PHPRC = "$env:TEMP\kassi-php84"
php -v
composer -V
composer check-platform-reqs --lock
```

PHPRC tersebut menunjuk konfigurasi sementara lokal, tidak disimpan ke Git. Untuk setup permanen, aktifkan ekstensi yang dibutuhkan pada php.ini PHP pilihan Anda.

## Data demonstrasi

Seeder hanya berjalan pada lingkungan `local` atau `testing`, memerlukan `DEMO_PASSWORD` minimal 12 karakter, dan bisa dijalankan kembali tanpa menggandakan data.

- Kelurahan: `kelurahan@kassi.test`.
- Pengelola: `pengelola1@kassi.test` sampai `pengelola8@kassi.test`.
- Kata sandi contoh: nilai `DEMO_PASSWORD` pada `.env` (contoh bawaan `KassiDemo!2026`).
- Delapan bank memakai kode KK-01 sampai KK-08. Setiap pengelola ditugaskan ke satu bank, dengan satu nasabah dan satu setoran contoh.
- Nama bank, alamat, nasabah, serta harga merupakan **data contoh**, bukan data resmi delapan titik Kassi-Kassi. Ganti melalui menu master dan nasabah.

## Keputusan bisnis yang masih diperlukan

1. Mekanisme pembayaran tunai atau saldo. Nilai rupiah saat ini hanya nilai pencatatan sampah, bukan pembayaran atau saldo.
2. Setoran lintas bank dan perpindahan nasabah. Saat ini nasabah hanya menyetor ke bank tempatnya terdaftar, termasuk saat pengelola memiliki beberapa penugasan.
3. Iuran, poin, dan leaderboard. Belum diaktifkan.
4. Pengangkutan. Belum ada sumber catatan berat diangkut; laporan secara eksplisit menampilkan berat **diterima**.
5. Nama/alamat resmi delapan bank, penugasan sebenarnya, serta katalog dan harga yang telah disetujui.

Organik dan residu dicatat berdasarkan berat tanpa nilai jual; anorganik dirinci per item bernilai jual. Harga katalog saat ini berlaku bersama untuk seluruh bank.

## Referensi SIPS dan adaptasi

Referensi: [SIPS branch develop](https://github.com/abdimas-gamifikasi-pemilahan-sampah/website-gamifikasi-pemilahan-sampah/tree/develop), commit `4341e8513b5f8d7d13401578349f7bc4b64be895`. Source diperiksa pada checkout terpisah di folder sementara, tanpa mengganti histori repo Kassi-Kassi.

Manifest SIPS menyatakan Laravel `^12.0`, PHP `^8.2`, Blade, dan dependensi spreadsheet. Manifest mencantumkan MIT, tetapi berkas LICENSE tersendiri tidak ditemukan pada root source yang diperiksa. Implementasi Kassi-Kassi ditulis mandiri berdasarkan kebutuhan; kode dan aset SIPS tidak disalin.

| Area SIPS yang diperiksa | Implementasi Kassi-Kassi |
| --- | --- |
| routes/web.php dan AuthController | Login session dan route bernama dengan middleware auth |
| Warga dan WargaController | Customer, registrasi dan perubahan nasabah per bank |
| Setoran, ItemSetoran, SetoranController | Deposit dan DepositItem, detail timbangan serta snapshot harga |
| TarifItem, RiwayatTarif, TarifController | WasteType untuk katalog; harga transaksi disimpan di DepositItem |
| PetugasController dan role | Penugasan bank_user, policy, FormRequest, serta scope accessibleTo |
| DashboardController, AnalitikController, EksporController | Dashboard, MonthlyReport, ReportController, ekspor CSV |
| resources/views dan public | Blade/CSS/JS baru dengan identitas Kassi-Kassi |
| Pembayaran, leaderboard, impor/OCR | Tidak diadaptasi; belum termasuk fitur inti yang disepakati |

Upgrade mempertimbangkan [panduan Laravel 13](https://laravel.com/docs/13.x/upgrade). Konfigurasi PDO MySQL kompatibel dengan PHP 8.3 dan 8.4.

## Pengujian

`phpunit.xml` menggunakan SQLite `:memory:`, session/cache array, serta kunci khusus testing. Tes tidak memakai database aplikasi. Untuk tes melalui MySQL, buat **database kosong khusus pengujian** dan isi variabel DB_CONNECTION, DB_DATABASE, DB_USERNAME, DB_PASSWORD pada environment proses sebelum menjalankan tes. RefreshDatabase dapat membuat ulang tabel di database pengujian.

```powershell
composer validate --strict
composer install
composer check-platform-reqs --lock
php artisan --version
php artisan route:list
php artisan test --compact
npm.cmd run build
```

Tes mencakup akses pengelola ke bank sendiri, penolakan URL dan kiriman formulir ke bank lain, pencabutan penugasan, nasabah lintas bank, perhitungan beberapa kategori, pembulatan, snapshot harga, filter periode, ekspor, autentikasi, serta seeder demo.

Verifikasi pekerjaan ini:

- PHP **8.3.37** dan **8.4.28**: instalasi normal dan pemeriksaan platform lock berhasil. **23 tes / 153 assertions** lulus pada masing-masing kombinasi PHP 8.3/8.4 dengan SQLite dan MariaDB (empat kombinasi).
- SQLite in-memory dan driver MySQL pada **MariaDB 10.4.32** lokal: database uji `kassi_codex_test_94a6c2`, terpisah dari `kassi_kassi`.
- Build Vite berhasil dan Laravel Pint dijalankan.
- Chrome headless: login pengelola/Kelurahan, filter nasabah per bank, tambah/hapus item, perkiraan nilai, tampilan 390 px, logout, dan rekap delapan bank berhasil diperiksa. Screenshot desktop dan ponsel ditinjau.
- MySQL 8 murni belum diverifikasi karena server lokal yang tersedia adalah MariaDB.
