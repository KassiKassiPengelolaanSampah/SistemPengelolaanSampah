@extends('layouts.app')
@section('title', 'Bersama untuk lingkungan')
@section('content')
    <div class="landing"><span class="eyebrow">ABDIMAS · KASSI-KASSI</span>
        <h1>Langkah kecil.<br><span>Lingkungan lebih baik.</span></h1>
        <p>Ruang bersama untuk mengelola delapan titik Bank Sampah di Kelurahan Kassi-Kassi. Catat setoran, layani
            nasabah, dan pantau hasil pemilahan dalam satu tempat.</p><a class="button"
            href="{{ auth()->check() ? route('dashboard') : route('login') }}">Masuk ke ruang kelola ↗</a>
        <div class="landing-facts">
            <div><strong>08</strong><span>Titik bank sampah</span></div>
            <div><strong>04</strong><span>Kategori pemilahan</span></div>
            <div><strong>01</strong><span>Kelurahan bergerak bersama</span></div>
        </div>
        <div class="notice">Plastik · Nonplastik · Organik · Residu</div>
    </div>
@endsection
