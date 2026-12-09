@extends('layouts.app')
@section('title', 'Rekap bulanan')
@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">DAMPAK YANG TERUKUR</span>
            <h1>Rekap bulanan</h1>
            <p class="muted">
                {{ auth()->user()->isKelurahan() ? 'Rekap lintas bank untuk Kelurahan Kassi-Kassi.' : 'Rekap bank sampah dalam penugasan Anda.' }}
            </p>
        </div><a class="button button-secondary"
            href="{{ route('reports.export', ['month' => $month, 'bank_id' => request('bank_id')]) }}">Unduh CSV
            ↓</a>
    </div>
    <form class="filter-bar" method="get"><label>Periode<input type="month" name="month"
                value="{{ $month }}" required></label><label>Bank penerima<select name="bank_id">
                <option value="">Semua bank dalam akses</option>
                @foreach ($banks as $bank)
                    <option value="{{ $bank->id }}" @selected(request('bank_id') == $bank->id)>{{ $bank->name }}</option>
                @endforeach
            </select></label><button class="button">Tampilkan rekap</button></form>
    <section class="panel">
        <div class="section-heading">
            <h2>Penerimaan sampah · {{ $month }}</h2><span class="badge">{{ $rows->count() }} bank</span>
        </div>@include('partials.report-table')
    </section>
    <div class="notice">Berat di atas adalah sampah yang diterima bank, bukan berat diangkut. Data pengangkutan
        belum dicatat. Nilai rupiah merupakan nilai sampah anorganik pada saat setoran, bukan laporan pembayaran.
    </div>
@endsection
