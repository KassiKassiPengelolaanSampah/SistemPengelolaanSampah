@extends('layouts.app')
@section('title', 'Ringkasan')
@section('content')
    @php
        $user = auth()->user();
        $isManager = $user->role === 'pengelola';
        $period = Carbon\CarbonImmutable::createFromFormat('!Y-m', $month)->locale('id');
        $periodLabel = $period->translatedFormat('F Y');
        $weight = (float) $rows->sum('weight');
        $resident = $user->isResident();
        $kelurahan = $user->isKelurahan();
        $filters = ['month' => $month, 'bank_id' => request('bank_id')];
        $composition = [
            ['Organik', (float) $rows->sum('organik'), 'organic'],
            ['Plastik', (float) $rows->sum('plastik'), 'inorganic'],
            ['Nonplastik', (float) $rows->sum('non_plastik'), 'paper'],
            ['Residu', (float) $rows->sum('residu'), 'residue'],
        ];
        $actions = [
            ['Riwayat setoran', 'Buka rincian timbangan per transaksi.', route('deposits.index', $filters), 'box'],
            ['Unduh Excel', 'Rekap sesuai bulan dan bank terpilih.', route('reports.excel', $filters), 'report'],
        ];
        if ($resident || $isManager) {
            $actions[] = ['Buku tabungan', 'Lihat saldo per bank dan unduh PDF.', route('savings.index', ['bank_id' => request('bank_id')]), 'wallet'];
        }
        if ($isManager) {
            $actions[] = ['Daftarkan nasabah', 'Buat akun warga di titik layanan.', route('customers.create'), 'people'];
        }
        if (!$resident) {
            $actions[] = ['Residu ke TPA', $isManager ? 'Catat berat residu dan TPA tujuan.' : 'Lihat riwayat pembuangan residu per bank.', route('processing.index'), 'truck'];
        }
    @endphp

    <div class="kk-dashboard">
        @unless ($kelurahan)
            <section class="db-hero" aria-labelledby="db-hero-title">
                <div class="db-hero-orbits" aria-hidden="true"><i></i><i></i><i></i></div>
                <img class="db-hero-photo" src="{{ asset('images/kassi-volunteer.webp') }}" alt=""
                    fetchpriority="high" width="950" height="950">
                <div class="db-hero-copy">
                    <p class="db-kicker"><i></i>
                        {{ $resident ? 'Ruang warga' : ($user->isSystemAdmin() ? 'Admin sistem' : ucfirst($user->role)) }}
                    </p>
                    <h1 id="db-hero-title">{{ $resident ? 'Setoran' : 'Ringkasan' }} <span>{{ $resident ? 'saya.' : 'kegiatan.' }}</span></h1>
                    @if ($resident)
                        <p>{{ $user->customer?->no_induk }} · Terdaftar di {{ $user->customer?->bank?->name }}</p>
                    @else
                        <p>{{ $isManager ? 'Kelola setoran dan tabungan di titik layanan Anda.' : 'Pantau penerimaan dan pembayaran seluruh bank sampah Kassi-Kassi.' }}</p>
                    @endif
                    <div class="db-hero-actions">
                        @if ($resident)
                            <a class="button db-pill" href="{{ route('savings.index') }}">Lihat saldo <x-workspace-icon name="wallet" /></a>
                            <a class="button button-secondary db-pill" href="{{ route('deposits.index') }}">Riwayat setoran</a>
                        @elseif ($isManager)
                            <a class="button db-pill" href="{{ route('deposits.create') }}"><x-workspace-icon
                                    name="plus" /> Catat setoran</a>
                            <a class="button button-secondary db-pill"
                                href="{{ route('reports.index', $filters) }}">Lihat rekap <x-workspace-icon
                                    name="arrow" /></a>
                        @else
                            <a class="button db-pill" href="{{ route('reports.index', $filters) }}">Buka rekap
                                bulanan <x-workspace-icon name="arrow" /></a>
                            <a class="button button-secondary db-pill" href="{{ route('banks.index') }}">Lihat bank
                                sampah</a>
                        @endif
                    </div>
                </div>
            </section>
        @endunless

        <section class="db-period" aria-labelledby="db-period-title">
            <div>
                @if ($kelurahan)
                    <p class="db-kicker"><i></i> Kelurahan Kassi-Kassi · {{ $periodLabel }}</p>
                    <h1 id="db-period-title">Ringkasan setoran</h1>
                @else
                    <p class="db-kicker"><i></i> Ringkasan bulanan</p>
                    <h2 id="db-period-title">{{ $periodLabel }}</h2>
                @endif
            </div>
            <form class="db-period-form" method="get" action="{{ route('dashboard') }}">
                <label class="bank-filter"><span class="sr-only">Bank penerima</span>
                    <select name="bank_id">
                        <option value="">Semua bank</option>
                        @foreach($banks as $bank)
                            <option value="{{ $bank->id }}" @selected(request('bank_id') == $bank->id)>{{ $bank->name }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="db-month-step">
                    <a href="{{ route('dashboard', ['bank_id' => request('bank_id'), 'month' => $period->subMonth()->format('Y-m')]) }}"
                        aria-label="Bulan sebelumnya" title="Bulan sebelumnya"><x-workspace-icon
                            name="previous" /></a>
                    <a href="{{ route('dashboard', ['bank_id' => request('bank_id'), 'month' => $period->addMonth()->format('Y-m')]) }}"
                        aria-label="Bulan berikutnya" title="Bulan berikutnya"><x-workspace-icon
                            name="next" /></a>
                </div>
                <label class="db-month-field"><span class="sr-only">Periode ringkasan</span><input type="month"
                        name="month" value="{{ $month }}" required></label>
                <button class="button button-secondary db-pill">Tampilkan</button>
            </form>
        </section>

        @includeWhen($kelurahan, 'partials.kelurahan-charts')

        <div class="db-metrics">
            <a class="db-metric db-metric-accent" @if ($resident) data-card-hover @endif
                href="{{ route('deposits.index', $filters) }}">
                <span class="db-metric-icon"><x-workspace-icon name="box" /></span>
                <span class="db-metric-label">Sampah diterima</span>
                <strong>{{ number_format($weight, 3, ',', '.') }} <em>kg</em></strong>
                <small>{{ $rows->sum('count') }} setoran selesai</small>
            </a>
            @foreach (['cash' => 'Dibayar tunai saat setor', 'saved' => 'Masuk tabungan', 'withdrawn' => 'Pencairan tabungan'] as $key => $label)
                <a class="db-metric" @if ($resident) data-card-hover @endif href="{{ route('reports.index', $filters) }}">
                    <span class="db-metric-icon"><x-workspace-icon name="wallet" /></span>
                    <span class="db-metric-label">{{ $label }}</span>
                    <strong class="db-metric-money">Rp {{ number_format($rows->sum($key), 2, ',', '.') }}</strong>
                    <small>{{ $periodLabel }}</small><x-workspace-icon class="db-metric-arrow" name="arrow" />
                </a>
            @endforeach
        </div>

        <div class="financial-summary">
            <span>{{ $resident ? 'Total uang diterima' : 'Total dibayar ke warga' }} <strong>Rp {{ number_format($rows->sum('cash') + $rows->sum('withdrawn'), 2, ',', '.') }}</strong></span>
            <small>Tunai saat setor + pencairan pada {{ $periodLabel }}</small>
            @unless ($resident)
                <span>{{ $rows->count() }} bank · {{ $customerCount }} nasabah terdaftar</span>
            @endunless
        </div>

        <div class="{{ $kelurahan ? 'district-links' : 'db-insights' }}">
            @unless ($kelurahan)
                <section class="db-card db-chart" aria-labelledby="db-chart-title" data-db-tabs>
                    <div class="db-card-heading">
                        <div>
                            <p class="db-kicker"><i></i> {{ $periodLabel }}</p>
                            <h2 id="db-chart-title">Berat setoran</h2>
                        </div>
                        <div class="db-tabs" data-db-tablist aria-label="Grafik berat setoran">
                            @if ($rows->count() > 1)
                                <button id="db-movement-tab" type="button" data-db-tab="db-movement">Per bank</button>
                            @endif
                            <button id="db-composition-tab" type="button" data-db-tab="db-composition">Kategori</button>
                            @if ($rows->count() <= 1)
                                <button id="db-movement-tab" type="button" data-db-tab="db-movement">Per bank</button>
                            @endif
                        </div>
                    </div>
                    <div class="db-chart-panel" id="db-composition" data-db-panel>
                        @if ($weight > 0)
                            @foreach ($composition as [$label, $value, $tone])
                                @php($share = ($value / $weight) * 100)
                                <div class="db-bar-row">
                                    <div><span>{{ $label }}</span><strong>{{ number_format($value, 3, ',', '.') }}
                                            kg <small>· {{ number_format($share, 1, ',', '.') }}%</small></strong>
                                    </div>
                                    <div class="db-bar" aria-hidden="true"><span class="db-bar-{{ $tone }}"
                                            style="--db-length: {{ min(100, $share) }}%"></span></div>
                                </div>
                            @endforeach
                        @else
                            <p class="db-empty">Belum ada sampah diterima pada periode ini.</p>
                        @endif
                    </div>
                    <div class="db-chart-panel" id="db-movement" data-db-panel>
                        @forelse ($rows as $row)
                            <div class="db-bar-row">
                                <div><a class="text-link" href="{{ route('deposits.index', ['bank_id' => $row['bank']->id, 'month' => $month]) }}">{{ $row['bank']->name }}</a>
                                    <strong>{{ number_format($row['weight'], 3, ',', '.') }} kg</strong>
                                </div>
                                <div class="db-bar" aria-hidden="true"><span class="db-bar-organic"
                                    style="--db-length: {{ $weight ? 100 * $row['weight'] / $weight : 0 }}%"></span></div>
                            </div>
                        @empty
                            <p class="db-empty">Belum ada bank penerima.</p>
                        @endforelse
                    </div>
                </section>
            @endunless

            <section class="db-card db-shortcuts" aria-labelledby="db-shortcuts-title">
                <h2 id="db-shortcuts-title">Akses cepat</h2>
                <div class="db-action-list">
                    @foreach ($actions as [$label, $copy, $url, $icon])
                        <a @if ($resident) data-card-hover @endif href="{{ $url }}">
                            <span class="db-action-icon"><x-workspace-icon :name="$icon" /></span>
                            <span><strong>{{ $label }}</strong><small>{{ $copy }}</small></span>
                            <x-workspace-icon class="db-action-arrow" name="arrow" />
                        </a>
                    @endforeach
                </div>
            </section>
        </div>

        <section class="panel db-records" aria-labelledby="db-bank-activity">
            <div class="section-heading">
                <div>
                    <h2 id="db-bank-activity">Aktivitas per bank</h2>
                    <p class="muted">{{ $periodLabel }}</p>
                </div>
                <a class="text-link" href="{{ route('reports.index', $filters) }}">Lihat rekap →</a>
            </div>
            @include('partials.report-table')
        </section>
        <section class="panel db-records" aria-labelledby="db-recent">
            <div class="section-heading">
                <h2 id="db-recent">Setoran terbaru</h2>
                <a class="text-link" href="{{ route('deposits.index', $filters) }}">Semua setoran →</a>
            </div>
            @include('partials.deposit-table', ['deposits' => $recentDeposits])
        </section>
    </div>
@endsection
