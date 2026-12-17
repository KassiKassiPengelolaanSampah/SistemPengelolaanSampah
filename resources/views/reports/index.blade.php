@extends('layouts.app')
@section('title', 'Rekap bulanan')
@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">DAMPAK YANG TERUKUR</span>
            <h1>Rekap bulanan</h1>
            <p class="muted">
                {{ auth()->user()->isResident() ? 'Setoran Anda di setiap bank penerima.' : 'Setoran, pembayaran, dan pembuangan residu ke TPA per bank.' }}
            </p>
        </div><div class="actions">
        <a class="button" href="{{ route('reports.excel', ['month' => $month, 'bank_id' => request('bank_id')]) }}">Unduh Excel ↓</a>
        <a class="button button-secondary"
            href="{{ route('reports.export', ['month' => $month, 'bank_id' => request('bank_id')]) }}">Unduh CSV
            ↓</a></div>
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
    <div class="notice">Nilai setoran mengikuti tanggal penerimaan. Pencairan dihitung terpisah pada tanggal pembayaran saldo.</div>
@endsection
