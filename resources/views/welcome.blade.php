<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bank Sampah Kassi-Kassi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="kk-landing" data-kk-landing>
    @php
        $bankSampah = [
            ['nama' => 'Bank Sampah 01', 'alamat' => 'Alamat Bank Sampah 01', 'jam' => 'Jam layanan'],
            ['nama' => 'Bank Sampah 02', 'alamat' => 'Alamat Bank Sampah 02', 'jam' => 'Jam layanan'],
            ['nama' => 'Bank Sampah 03', 'alamat' => 'Alamat Bank Sampah 03', 'jam' => 'Jam layanan'],
            ['nama' => 'Bank Sampah 04', 'alamat' => 'Alamat Bank Sampah 04', 'jam' => 'Jam layanan'],
            ['nama' => 'Bank Sampah 05', 'alamat' => 'Alamat Bank Sampah 05', 'jam' => 'Jam layanan'],
            ['nama' => 'Bank Sampah 06', 'alamat' => 'Alamat Bank Sampah 06', 'jam' => 'Jam layanan'],
            ['nama' => 'Bank Sampah 07', 'alamat' => 'Alamat Bank Sampah 07', 'jam' => 'Jam layanan'],
            ['nama' => 'Bank Sampah 08', 'alamat' => 'Alamat Bank Sampah 08', 'jam' => 'Jam layanan'],
        ];
        $kategori = [
            'plastik' => [
                'Plastik',
                'Pisahkan botol, gelas, dan wadah plastik yang dapat didaur ulang.',
                'Botol PET, tutup botol, dan gelas plastik bersih.',
                'Kosongkan isinya, bilas seperlunya, lalu keringkan.',
            ],
            'nonplastik' => [
                'Nonplastik',
                'Kumpulkan bahan anorganik selain plastik yang dapat dimanfaatkan kembali.',
                'Kertas, kardus, dan kaleng.',
                'Jaga kertas dan kardus tetap kering. Pisahkan kaleng dari kertas.',
            ],
            'organik' => [
                'Organik',
                'Sampah yang mudah terurai dan dapat dipisahkan untuk diolah.',
                'Sisa makanan, kulit buah, daun, dan sayuran.',
                'Gunakan wadah tersendiri agar sampah kering tetap bersih.',
            ],
            'residu' => [
                'Residu',
                'Sampah sisa yang tidak dapat didaur ulang atau dikomposkan melalui pengolahan biasa.',
                'Popok sekali pakai dan kemasan multilapis tertentu.',
                'Bungkus dengan rapi dan pisahkan dari bahan yang bisa dimanfaatkan.',
            ],
        ];
        $langkah = [
            ['Pilih bank sampah', 'Temukan titik layanan terdekat dari tempat tinggalmu.'],
            ['Hubungi pengelola', 'Tanyakan jadwal layanan dan ketentuan pendaftaran.'],
            ['Daftar sebagai nasabah', 'Datang ke bank yang dipilih dan lengkapi data pendaftaran.'],
        ];
        $ruangKelola = route(auth()->check() ? 'dashboard' : 'login');
        $heroPhoto = asset('images/kassi-volunteer.webp');
        $sortingPhoto = asset('images/kassi-sorting.webp');
        $guidePhoto = asset('images/kassi-materials.webp');
    @endphp

    <a class="kk-skip" href="#konten">Lewati ke isi halaman</a>
    <main class="kk-site" id="konten">
        <section class="kk-hero" id="beranda" aria-labelledby="judul-utama">
            <header class="kk-header">
                <a class="kk-brand" href="#beranda" aria-label="Bank Sampah Kassi-Kassi, beranda">
                    <span class="kk-brand-mark" aria-hidden="true">♻</span>
                    <span>KASSI-KASSI<small>BANK SAMPAH</small></span>
                </a>
                <nav class="kk-nav" aria-label="Navigasi halaman">
                    <a href="#lokasi">Lokasi</a>
                    <a href="#panduan">Panduan pilah</a>
                    <a href="#nasabah">Cara daftar</a>
                </nav>
                <a class="kk-pill kk-pill-dark kk-header-entry"
                    href="{{ $ruangKelola }}">{{ auth()->check() ? 'Dashboard' : 'Masuk' }} <span
                        aria-hidden="true">↗</span></a>
            </header>

            <div class="kk-hero-copy">
                <span class="kk-kicker"><i></i> BANK SAMPAH KELURAHAN KASSI-KASSI</span>
                <h1 id="judul-utama">PILAH DARI RUMAH.<br><span>UBAH KASSI-KASSI.</span></h1>
                <div class="kk-hero-actions">
                    <a class="kk-pill kk-pill-dark" href="#lokasi">Temukan bank <span
                            aria-hidden="true">↗</span></a>
                    <a class="kk-pill kk-pill-light" href="#panduan">Panduan pilah <span
                            aria-hidden="true">↓</span></a>
                </div>
            </div>

            <div class="kk-orbit" aria-hidden="true"><i></i><i></i><i></i></div>
            <div class="kk-hero-visual">
                <img class="kk-hero-photo" src="{{ $heroPhoto }}"
                    alt="Relawan bank sampah membawa peti berisi botol dan kardus" width="950"
                    height="950" fetchpriority="high">
            </div>

            <div class="kk-hero-note">
                <div class="kk-hero-figures">
                    <div><strong>08</strong><span>Titik layanan</span></div>
                    <div><strong>04</strong><span>Kategori pilah</span></div>
                </div>
                <p>Pisahkan sampah dari rumah, temukan titik layanan, dan mulai menyetor di lingkunganmu.</p>
            </div>

            <a class="kk-quick" href="#nasabah" data-kk-open-steps>
                <img src="{{ $sortingPhoto }}" alt="" width="360" height="225">
                <span class="kk-quick-icon" aria-hidden="true">↗</span>
                <span class="kk-quick-title">Cara jadi nasabah</span>
            </a>
            <a class="kk-scroll" href="#lokasi" aria-label="Gulir ke lokasi bank sampah">↓</a>
        </section>

        <section class="kk-locations kk-panel" id="lokasi" aria-labelledby="judul-lokasi">
            <div class="kk-section-heading">
                <div>
                    <span class="kk-kicker"><i></i> INFORMASI LAYANAN</span>
                    <h2 id="judul-lokasi">Temukan bank<br>sampah terdekat.</h2>
                </div>
                <p>Lihat alamat dan jam layanan delapan titik Bank Sampah di Kelurahan Kassi-Kassi.</p>
            </div>
            <div class="kk-locations-layout">
                <figure class="kk-location-photo">
                    <img src="{{ $sortingPhoto }}"
                        alt="Relawan memilah botol, kardus, dan kaleng di meja pengumpulan" loading="lazy"
                        width="900" height="600">
                    <figcaption>KASSI-KASSI, MAKASSAR</figcaption>
                </figure>
                <div class="kk-carousel" data-kk-carousel>
                    <div class="kk-carousel-head">
                        <div>
                            <h3>Daftar lokasi</h3>
                            <p>Alamat dan jam layanan masih berupa data contoh.</p>
                        </div>
                        <div class="kk-carousel-controls">
                            <button type="button" data-kk-prev aria-label="Lokasi sebelumnya"
                                aria-controls="daftar-lokasi">←</button>
                            <button type="button" data-kk-next aria-label="Lokasi berikutnya"
                                aria-controls="daftar-lokasi">→</button>
                        </div>
                    </div>
                    <div class="kk-location-track" id="daftar-lokasi" tabindex="0"
                        aria-label="Daftar titik bank sampah">
                        @foreach ($bankSampah as $index => $bank)
                            <article class="kk-location-card">
                                <span>TITIK {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                <h4>{{ $bank['nama'] }}</h4>
                                <dl>
                                    <div>
                                        <dt>Alamat</dt>
                                        <dd>{{ $bank['alamat'] }}</dd>
                                    </div>
                                    <div>
                                        <dt>Jam layanan</dt>
                                        <dd>{{ $bank['jam'] }}</dd>
                                    </div>
                                </dl>
                            </article>
                        @endforeach
                    </div>
                    <div class="kk-carousel-footer">
                        <div class="kk-progress" aria-hidden="true"><span data-kk-progress></span></div>
                        <span data-kk-count>01 /
                            {{ str_pad(count($bankSampah), 2, '0', STR_PAD_LEFT) }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="kk-guide kk-panel" id="panduan" aria-labelledby="judul-panduan">
            <div class="kk-guide-type" aria-hidden="true">PILAH&nbsp; PILAH&nbsp; PILAH</div>
            <div class="kk-guide-copy">
                <span class="kk-kicker"><i></i> PANDUAN PEMILAHAN</span>
                <h2 id="judul-panduan">Kenali jenis<br>sampahmu.</h2>
                <div class="kk-tabs" data-kk-tabs aria-label="Kategori sampah">
                    @foreach ($kategori as $slug => [$label])
                        <button type="button" id="tab-{{ $slug }}"
                            data-kk-tab="{{ $slug }}">{{ $label }}</button>
                    @endforeach
                </div>
                @foreach ($kategori as $slug => [$label, $description, $examples, $tip])
                    <div class="kk-guide-detail" id="panduan-{{ $slug }}"
                        data-kk-tab-panel="{{ $slug }}">
                        <h3>{{ $label }}</h3>
                        <p>{{ $description }}</p>
                        <p><strong>Contoh:</strong> {{ $examples }}</p>
                        <p><strong>Sebelum menyetor:</strong> {{ $tip }}</p>
                    </div>
                @endforeach
            </div>
            <figure class="kk-guide-photo" aria-hidden="true">
                <div class="kk-guide-art" data-kk-guide-art="plastik">
                    <img src="{{ $guidePhoto }}" alt="" loading="lazy" width="1200"
                        height="1200">
                </div>
                <figcaption data-kk-guide-caption>Contoh plastik</figcaption>
            </figure>
        </section>

        <section class="kk-join kk-panel" id="nasabah" aria-labelledby="judul-nasabah">
            <div class="kk-section-heading">
                <div><span class="kk-kicker"><i></i> PENDAFTARAN</span>
                    <h2 id="judul-nasabah">Cara jadi nasabah.</h2>
                </div>
                <a class="kk-pill kk-pill-dark" href="#lokasi">Pilih lokasi <span
                        aria-hidden="true">↗</span></a>
            </div>
            <ol class="kk-steps">
                @foreach ($langkah as $i => [$title, $copy])
                    <li><span aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                        <h3>{{ $title }}</h3>
                        <p>{{ $copy }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        <footer class="kk-footer">
            <a class="kk-brand" href="#beranda"><span class="kk-brand-mark"
                    aria-hidden="true">♻</span><span>KASSI-KASSI<small>BANK SAMPAH</small></span></a>
            <a class="kk-footer-link" href="{{ $ruangKelola }}">Masuk ke ruang kelola ↗</a>
        </footer>

        <dialog class="kk-dialog" data-kk-steps aria-labelledby="judul-panduan-daftar">
            <form method="dialog"><button type="submit" class="kk-dialog-close"
                    aria-label="Tutup panduan">×</button></form>
            <h2 id="judul-panduan-daftar">Cara jadi nasabah</h2>
            <ol class="kk-steps">
                @foreach ($langkah as $i => [$title, $copy])
                    <li><span aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                        <h3>{{ $title }}</h3>
                        <p>{{ $copy }}</p>
                    </li>
                @endforeach
            </ol>
            <a class="kk-pill kk-pill-dark" href="#lokasi" data-kk-dialog-location>Lihat lokasi <span
                    aria-hidden="true">↗</span></a>
        </dialog>
    </main>
</body>

</html>
