@extends('layouts.app')
@section('title', auth()->user()->isResident() ? 'Laporan Saya' : 'Rekap bulanan')
@section('content')
    @php
        $resident = auth()->user()->isResident();
        $periodLabel = Carbon\CarbonImmutable::createFromFormat('!Y-m', $month)->locale('id')->translatedFormat('F Y');
    @endphp
    <div class="page-heading report-heading">
        <div>
            <h1>@yield('title')</h1>
            <p class="muted">
                @if ($resident)
                    Setoran Anda di setiap bank penerima.
                @else
                    Berat sampah yang diterima pada {{ $periodLabel }}
                    @if (request()->filled('bank_id') && $rows->isNotEmpty())
                        · {{ $rows->first()['bank']->name }}
                    @endif
                @endif
            </p>
        </div>
    </div>

    @unless ($resident)
        <section class="db-metrics bank-categories report-categories" aria-label="Berat sampah per kategori pada {{ $periodLabel }}">
            @foreach ($categoryRows->except('unclassified') as $category)
                <div class="db-metric">
                    <span class="db-metric-label"><i style="background: var(--slice-{{ $category['tone'] }})" aria-hidden="true"></i>{{ $category['label'] }}</span>
                    <strong>{{ number_format($category['weight'], 3, ',', '.') }} <em>kg</em></strong>
                </div>
            @endforeach
        </section>
    @endunless

    <form class="filter-bar report-filters" method="get">
        <label>Periode
            <input type="month" name="month" value="{{ $month }}" required>
        </label>
        @if ($resident)
            <label>Bank penerima
                <select name="bank_id">
                    <option value="">Semua Bank Penerima</option>
                    @foreach ($banks as $bank)
                        <option value="{{ $bank->id }}" @selected(request('bank_id') == $bank->id)>{{ $bank->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <div class="report-actions">
            <button class="button" type="submit">Tampilkan rekap</button>
            <a class="button button-secondary" href="{{ route('reports.excel', ['month' => $month, 'bank_id' => request('bank_id')]) }}">
                <x-workspace-icon name="download" />Unduh Excel
            </a>
        </div>
    </form>
    <section class="panel db-records report-category-panel" aria-labelledby="report-receipts">
        <div class="section-heading">
            <h2 id="report-receipts">Penerimaan sampah · {{ $periodLabel }}</h2>
            <span class="badge">{{ $rows->count() === 1 ? $rows->first()['bank']->name : $rows->count().' bank' }}</span>
        </div>
        @include('partials.category-report-table')
    </section>
    @if ($rows->count() > 1)
        <details class="panel report-bank-breakdown">
            <summary>Rincian per bank</summary>
            @include('partials.report-table')
        </details>
    @endif
    <div class="notice report-note">
        <p>Satu setoran dapat mencakup beberapa kategori. Baris Total menghitung setiap setoran satu kali.</p>
        <p>Nilai setoran mengikuti tanggal penerimaan. Pencairan mengikuti tanggal pembayaran saldo.</p>
    </div>
@endsection
