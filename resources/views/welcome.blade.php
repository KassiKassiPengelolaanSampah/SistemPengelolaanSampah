<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bank Sampah Kassi-Kassi</title>
    <link rel="icon" type="image/svg+xml" sizes="any" href="{{ asset('images/recycle.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="kk-landing" data-kk-landing>
    @php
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
                'Sampah sisa yang dipisahkan untuk dibuang ke TPA.',
                'Popok sekali pakai dan kemasan multilapis tertentu.',
                'Bungkus dengan rapi dan pisahkan dari bahan yang bisa dimanfaatkan.',
            ],
        ];
        $langkah = [
            ['Pilih bank sampah', 'Temukan titik layanan terdekat dari tempat tinggalmu.'],
            ['Hubungi pengelola', 'Tanyakan jadwal layanan dan ketentuan pendaftaran.'],
            ['Daftar sebagai nasabah', 'Bawa nomor KK dan nomor HP ke bank pilihanmu. Pengelola akan membuatkan akun untuk melihat saldo dan setoran.'],
        ];
        $heroPhoto = asset('images/kassi-hero.png');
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
                @auth
                    <form class="kk-header-entry" method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="kk-pill kk-pill-dark" type="submit">
                            Login
                        </button>
                    </form>
                @else
                    <a class="kk-pill kk-pill-dark kk-header-entry" href="{{ route('login') }}">
                        Login
                    </a>
                @endauth
            </header>

            <div class="kk-hero-copy">
                <span class="kk-kicker"><i></i> BANK SAMPAH KELURAHAN KASSI-KASSI</span>
                <h1 id="judul-utama">PILAH DARI RUMAH.<br><span>UBAH KASSI-KASSI.</span></h1>
                <div class="kk-hero-actions">
                    <a class="kk-pill kk-pill-dark" href="#lokasi">Temukan bank
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <circle cx="10.5" cy="10.5" r="7" />
                            <path d="m16 16 5 5" />
                        </svg>
                    </a>
                    <a class="kk-pill kk-pill-light" href="#panduan">Panduan pilah <span
                            aria-hidden="true">↓</span></a>
                </div>
            </div>

            <div class="kk-orbit" aria-hidden="true"><i></i><i></i><i></i></div>
            <div class="kk-hero-visual">
                <img class="kk-hero-photo" src="{{ $heroPhoto }}"
                    alt="Maskot kuskus Kassi-Kassi memegang daun di antara tiga tempat sampah" width="1536"
                    height="1024" fetchpriority="high">
            </div>

            <div class="kk-hero-note">
                <div class="kk-hero-figures">
                    <div><strong>{{ str_pad($bankSampah->count(), 2, '0', STR_PAD_LEFT) }}</strong><span>Titik layanan</span></div>
                    <div><strong>04</strong><span>Kategori pilah</span></div>
                </div>
                <p>Pisahkan sampah dari rumah, temukan titik layanan, dan mulai menyetor di lingkunganmu.</p>
            </div>

            <a class="kk-quick" href="#nasabah" data-kk-open-steps>
                <img class="kk-quick-recycle" src="{{ asset('images/recycle.svg') }}" alt="" width="36" height="36">
                <span class="kk-quick-title">Cara jadi nasabah</span>
                <span class="kk-quick-icon" aria-hidden="true">↗</span>
            </a>
        </section>

        <section class="kk-locations kk-panel" id="lokasi" aria-labelledby="judul-lokasi">
            <div class="kk-section-heading">
                <div>
                    <span class="kk-kicker"><i></i> INFORMASI LAYANAN</span>
                    <h2 id="judul-lokasi">Temukan bank<br>sampah terdekat.</h2>
                </div>
                <p>Daftar langsung di satu bank sampah. Setelah terdaftar, kamu bisa menyetor sampah terpilah di semua titik Kassi-Kassi.</p>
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
                            <p>{{ $bankSampah->isEmpty() ? 'Lokasi belum tersedia.' : 'Bawa nomor induk saat menyetor di titik lain.' }}</p>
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
                                @include('partials.bank-photo', ['photoUrl' => $locationPhotos->get($bank->id, '')])
                                <span>TITIK {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                <h4>{{ $bank->name }}</h4>
                                <dl>
                                    <div>
                                        <dt>Alamat</dt>
                                        <dd>{{ $bank->address ?: 'Belum tersedia' }}</dd>
                                    </div>
                                    <div>
                                        <dt>RW</dt>
                                        <dd>{{ $bank->rw ?: '—' }}</dd>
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

        <section class="kk-guide-layout kk-panel" id="panduan" aria-labelledby="judul-panduan">
            <div class="kk-guide">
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
            </div>
            <aside class="kk-guide-aside">
                <div class="kk-guide-mascot">
                    <img src="{{ asset('images/maskot kassi kassi.png') }}" width="1024" height="1024" loading="lazy" alt="">
                    <p>Yuk, pilah dari rumah! <strong>Pilah mudah bersama Kuskus Kassi-Kassi!</strong></p>
                </div>
                <div class="kk-guide-note">
                    <strong>🌱 14 RW Terintegrasi di Kassi-Kassi</strong>
                    <p>Bawa sampah terpilah ke bank sampah terdekat dan tukarkan dengan saldo.</p>
                </div>
            </aside>
        </section>

        <section class="kk-join kk-panel" id="nasabah" aria-labelledby="judul-nasabah">
            <div class="kk-section-heading">
                <div><span class="kk-kicker"><i></i> PENDAFTARAN</span>
                    <h2 id="judul-nasabah">Cara jadi nasabah.</h2>
                </div>
                <a class="kk-pill kk-pill-dark" href="#lokasi">Pilih lokasi
                    <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round">
                        <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
                        <circle cx="12" cy="10" r="2.75" />
                    </svg>
                </a>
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
            <div class="kk-footer-info">
                <a class="kk-brand" href="#beranda"><span class="kk-brand-mark" aria-hidden="true">♻</span><span>KASSI-KASSI<small>BANK SAMPAH</small></span></a>
                <p>Kelurahan Kassi-Kassi<br>Makassar, Sulawesi Selatan</p>
            </div>
            <nav aria-label="Navigasi footer">
                <h2>Jelajahi</h2>
                <a href="#lokasi">Lokasi bank sampah</a>
                <a href="#panduan">Panduan pilah</a>
                <a href="#nasabah">Cara jadi nasabah</a>
            </nav>
            <div class="kk-social" role="group" aria-label="Media sosial">
                <svg role="img" aria-label="WhatsApp" viewBox="0 0 24 24" fill="currentColor">
                    <path fill="none" stroke="currentColor" stroke-width="1.7" d="M4 17a10 10 0 1 1 3 3l-5 1.5Z"/>
                    <path d="M8 6.6c.5-.1 1 0 1.2.5l1 2.3c.2.5-.4 1-1 1.7.9 1.7 2 2.6 3.8 3.4l1.2-1.4c.3-.3.6-.3 1-.1l2.4 1.2c.5.3.3 1.7-.4 2.4-1.3 1.3-3.6 1-6.7-.9S5.1 10 6.6 7.6c.4-.6.8-1 1.4-1Z"/>
                </svg>
                <svg role="img" aria-label="Instagram" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="2.5" y="2.5" width="19" height="19" rx="5.5"/>
                    <circle cx="12" cy="12" r="4.5"/>
                    <circle cx="17.7" cy="6.3" r="1.2" fill="currentColor" stroke="none"/>
                </svg>
                <svg role="img" aria-label="TikTok" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M13 2h3.6A5.6 5.6 0 0 0 22 7.4V11a9 9 0 0 1-5.4-1.8v6.3a6.7 6.7 0 1 1-7.8-6.6v3.7a3.1 3.1 0 1 0 4.2 2.9Z"/>
                </svg>
                <svg role="img" aria-label="Facebook" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M22 12a10 10 0 1 0-11.56 9.88v-7H7.9V12h2.54V9.8c0-2.51 1.5-3.9 3.78-3.9 1.1 0 2.24.2 2.24.2v2.46H15.2c-1.24 0-1.64.77-1.64 1.56V12h2.79l-.45 2.88h-2.34v7A10 10 0 0 0 22 12Z"/>
                </svg>
            </div>
            <div class="kk-footer-base">
                <small>© {{ now()->year }} Bank Sampah Kassi-Kassi</small>
                <a href="#beranda">Kembali ke atas <span aria-hidden="true">↑</span></a>
            </div>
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
