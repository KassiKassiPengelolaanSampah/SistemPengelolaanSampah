
@extends('layouts.app')

@section('title', 'Informasi Bank Sampah - Kassi-Kassi')

@section('content')

@php
    // Data sementara, sesuaikan dengan data mitra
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
@endphp

<style>
    .landing {
        max-width: 1100px;
        margin: auto;
        padding: 45px 35px;
    }

    .landing * {
        box-sizing: border-box;
    }

    .eyebrow {
        color: #668b62;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 2px;
    }

    /* HERO */

    .landing h1 {
        font-size: clamp(38px, 5vw, 60px);
        line-height: 1.12;
        color: #203b30;
        margin: 22px 0 15px;
    }

    .landing h1 span {
        color: #7c9c63;
    }

    .landing-intro {
        color: #718078;
        font-size: 15px;
        line-height: 1.8;
        max-width: 700px;
        margin-bottom: 22px;
    }

    .landing .button {
        display: inline-block;
        background: #286044;
        color: white;
        padding: 14px 22px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        transition: background .2s;
    }

    .landing .button:hover {
        background: #1d4933;
    }

    .landing-facts {
        display: flex;
        gap: 55px;
        margin: 35px 0 25px;
        flex-wrap: wrap;
    }

    .landing-facts strong {
        display: block;
        font-size: 30px;
        color: #668b62;
    }

    .landing-facts span {
        font-size: 12px;
        color: #718078;
    }

    /* SECTION */

    .landing-section {
        margin-top: 55px;
        scroll-margin-top: 30px;
    }

    .landing-section h2 {
        color: #203b30;
        font-size: 25px;
        margin: 10px 0;
    }

    .section-description {
        color: #718078;
        font-size: 13px;
        line-height: 1.7;
        margin-bottom: 20px;
    }

    /* LOKASI BANK SAMPAH - HORIZONTAL */

    .location-grid {
        display: flex;
        gap: 15px;
        overflow-x: auto;
        padding: 5px 2px 15px;
        scroll-snap-type: x mandatory;
        scrollbar-width: thin;
        scrollbar-color: #a6b99b #edf1e9;
        -webkit-overflow-scrolling: touch;
    }

    .location-card {
        flex: 0 0 255px;
        scroll-snap-align: start;
        border: 1px solid #dce6d7;
        border-radius: 12px;
        padding: 20px;
        background: white;
        transition: transform .2s, box-shadow .2s;
    }

    .location-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(32, 59, 48, .08);
    }

    .location-number {
        display: inline-block;
        background: #eef3e9;
        color: #668b62;
        padding: 5px 10px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
        margin-bottom: 12px;
    }

    .location-card h3 {
        color: #286044;
        font-size: 16px;
        margin: 0 0 12px;
    }

    .location-card p {
        color: #718078;
        font-size: 12px;
        line-height: 1.7;
        margin: 7px 0;
    }

    /* CARA MENJADI NASABAH */

    .steps-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 15px;
    }

    .info-card {
        border: 1px solid #dce6d7;
        border-radius: 12px;
        padding: 18px;
        background: white;
    }

    .step-number {
        font-size: 25px;
        font-weight: 700;
        color: #7c9c63;
    }

    .info-card h3 {
        color: #286044;
        font-size: 14px;
        margin: 8px 0;
    }

    .info-card p {
        color: #718078;
        font-size: 12px;
        line-height: 1.7;
        margin: 0;
    }

    /* PANDUAN PEMILAHAN */

    .sorting-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 15px;
    }

    .sorting-card {
        background: #f0f4ee;
        border: 1px solid #dce6d7;
        padding: 20px;
        border-radius: 12px;
    }

    .sorting-card h3 {
        color: #286044;
        font-size: 15px;
        margin: 0 0 10px;
    }

    .sorting-card p {
        color: #718078;
        font-size: 12px;
        line-height: 1.7;
        margin: 5px 0;
    }

    /* FOOTER */

    .landing-footer {
        margin-top: 55px;
        padding: 25px;
        background: #203b30;
        color: white;
        border-radius: 12px;
        text-align: center;
    }

    .landing-footer h2 {
        font-size: 21px;
        margin: 0 0 8px;
        color: white;
    }

    .landing-footer p {
        color: #d2ded4;
        font-size: 13px;
        margin-bottom: 18px;
    }

    .landing-footer .button {
        background: #7c9c63;
    }

    /* RESPONSIVE */

    @media (max-width: 650px) {
        .landing {
            padding: 35px 20px;
        }

        .landing-facts {
            gap: 25px;
        }

        .steps-grid,
        .sorting-grid {
            grid-template-columns: 1fr;
        }

        .location-card {
            flex-basis: 230px;
        }

        .landing-section {
            margin-top: 40px;
        }
    }
</style>


<div class="landing">

    {{-- HERO --}}

    <span class="eyebrow">ABDIMAS · KASSI-KASSI</span>

    <h1>
        Langkah kecil.<br>
        <span>Lingkungan lebih baik.</span>
    </h1>

    <p class="landing-intro">
        Kenali Bank Sampah di Kelurahan Kassi-Kassi.
        Temukan lokasi layanan, pelajari cara menjadi nasabah,
        dan mulai pilah sampah dari rumah.
    </p>

    <a class="button"
       href="{{ auth()->check() ? route('dashboard') : route('login') }}">
        Masuk ke ruang kelola ↗
    </a>

    <div class="landing-facts">
        <div>
            <strong>08</strong>
            <span>Titik Bank Sampah</span>
        </div>

        <div>
            <strong>03</strong>
            <span>Kategori Pemilahan</span>
        </div>

        <div>
            <strong>01</strong>
            <span>Kelurahan</span>
        </div>
    </div>


    {{-- LOKASI BANK SAMPAH --}}

    <section class="landing-section" id="lokasi">

        <span class="eyebrow">INFORMASI LAYANAN</span>

        <h2>Lokasi Bank Sampah</h2>

        <p class="section-description">
            Temukan alamat dan jam layanan delapan titik Bank Sampah
            di Kelurahan Kassi-Kassi.
        </p>

        <div class="location-grid">

            @foreach ($bankSampah as $index => $bank)

                <div class="location-card">

                    <span class="location-number">
                        TITIK {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}
                    </span>

                    <h3>{{ $bank['nama'] }}</h3>

                    <p>
                        <strong>⌖ Alamat</strong><br>
                        {{ $bank['alamat'] }}
                    </p>

                    <p>
                        <strong>◷ Jam layanan</strong><br>
                        {{ $bank['jam'] }}
                    </p>

                </div>

            @endforeach

        </div>

    </section>


    {{-- CARA MENJADI NASABAH --}}

    <section class="landing-section" id="nasabah">

        <span class="eyebrow">PENDAFTARAN</span>

        <h2>Cara Menjadi Nasabah</h2>

        <p class="section-description">
            Ikuti langkah sederhana untuk bergabung dengan Bank Sampah.
        </p>

        <div class="steps-grid">

            <div class="info-card">
                <span class="step-number">01</span>

                <h3>Pilih Bank Sampah</h3>

                <p>
                    Temukan Bank Sampah terdekat dari tempat tinggal Anda.
                </p>
            </div>

            <div class="info-card">
                <span class="step-number">02</span>

                <h3>Hubungi Pengelola</h3>

                <p>
                    Datangi atau hubungi pengelola untuk informasi pendaftaran.
                </p>
            </div>

            <div class="info-card">
                <span class="step-number">03</span>

                <h3>Daftar sebagai Nasabah</h3>

                <p>
                    Lengkapi data pendaftaran sesuai ketentuan Bank Sampah.
                </p>
            </div>

        </div>

    </section>


    {{-- PANDUAN PEMILAHAN SAMPAH --}}

    <section class="landing-section" id="panduan">

        <span class="eyebrow">EDUKASI LINGKUNGAN</span>

        <h2>Panduan Pemilahan Sampah</h2>

        <p class="section-description">
            Kenali tiga kategori sampah agar lebih mudah dipilah dari rumah.
        </p>

        <div class="sorting-grid">

            <div class="sorting-card">

                <h3>01. Organik</h3>

                <p>
                    Sampah yang mudah terurai secara alami.
                </p>

                <p>
                    <strong>Contoh:</strong>
                    Sisa makanan, kulit buah, daun, dan sayuran.
                </p>

            </div>

            <div class="sorting-card">

                <h3>02. Anorganik</h3>

                <p>
                    Sampah yang dapat dimanfaatkan kembali atau didaur ulang.
                </p>

                <p>
                    <strong>Contoh:</strong>
                    Botol plastik, kertas, kardus, dan kaleng.
                </p>

            </div>

            <div class="sorting-card">

                <h3>03. Residu</h3>

                <p>
                    Sampah yang tidak dapat didaur ulang atau dikomposkan
                    melalui proses pengolahan biasa.
                </p>

                <p>
                    <strong>Contoh:</strong>
                    Popok sekali pakai dan kemasan multilapis tertentu.
                </p>

            </div>

        </div>

    </section>


    {{-- FOOTER --}}

    <div class="landing-footer">

        <h2>Langkah kecil, dampak besar.</h2>

        <p>
            Mari bersama menjaga lingkungan Kelurahan Kassi-Kassi.
        </p>

        <a class="button"
           href="{{ auth()->check() ? route('dashboard') : route('login') }}">
            Masuk ke ruang kelola ↗
        </a>

    </div>

</div>

@endsection
