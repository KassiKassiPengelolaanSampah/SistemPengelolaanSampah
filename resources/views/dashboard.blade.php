@extends('layouts.app')
@section('title', 'Ringkasan')
@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">BERSAMA MEMILAH, BERSAMA BERDAMPAK</span>
            <h1>Ringkasan kegiatan</h1>
            <p class="muted">
                {{ auth()->user()->isKelurahan() ? 'Pantau kegiatan seluruh bank sampah di Kelurahan Kassi-Kassi.' : 'Pantau aktivitas bank sampah yang ditugaskan kepada Anda.' }}
            </p>
        </div>
        @can('create', App\Models\Deposit::class)
            <a class="button" href="{{ route('deposits.create') }}">+ Catat setoran</a>
        @endcan
    </div>
    <div class="hero-strip">
        <div><span class="eyebrow">SETIAP KILOGRAM BERARTI</span>
            <h2>Sampah terpilah,<br>manfaat bertambah.</h2>
            <p>Catatan yang rapi membantu kita melihat perubahan.</p>
        </div>
        <div class="hero-symbol" aria-hidden="true">♻</div>
    </div>
    <form class="filter-bar" method="get"><label>Periode ringkasan<input type="month" name="month"
                value="{{ $month }}" required></label><button
            class="button button-secondary">Tampilkan</button></form>
    <div class="stat-grid">
        <div class="stat-card"><span>Bank dalam akses
                Anda</span><strong>{{ str_pad($bankCount, 2, '0', STR_PAD_LEFT) }}</strong><small>Titik bank
                sampah</small></div>
        <div class="stat-card"><span>Nasabah terdaftar</span><strong>{{ $customerCount }}</strong><small>Dalam
                bank yang dapat diakses</small></div>
        <div class="stat-card"><span>Sampah
                diterima</span><strong>{{ number_format($rows->sum('weight'), 3, ',', '.') }}
                <em>kg</em></strong><small>Periode {{ $month }}</small></div>
        <div class="stat-card"><span>Nilai sampah anorganik</span><strong class="money">Rp
                {{ number_format($rows->sum('amount'), 2, ',', '.') }}</strong><small>Nilai pencatatan periode
                {{ $month }}</small></div>
    </div>
    <section class="panel">
        <div class="section-heading">
            <div>
                <h2>Aktivitas per bank</h2>
                <p class="muted">Berat yang diterima selama {{ $month }}</p>
            </div><a class="text-link" href="{{ route('reports.index', ['month' => $month]) }}">Lihat rekap →</a>
        </div>@include('partials.report-table')
    </section>
    <section class="panel">
        <div class="section-heading">
            <h2>Setoran terbaru</h2><a class="text-link" href="{{ route('deposits.index') }}">Semua setoran →</a>
        </div>@include('partials.deposit-table', ['deposits' => $recentDeposits])
    </section>
    <div class="notice">Nilai sampah merupakan nilai pencatatan. Mekanisme tunai atau saldo, setoran lintas bank,
        iuran, dan poin masih menunggu validasi. Berat diangkut belum dicatat.</div>
@endsection
