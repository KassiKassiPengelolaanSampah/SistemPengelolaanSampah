@extends('layouts.app')
@section('title', 'Detail bank sampah')
@section('content')
    @php
        $latitude = $bank->latitude ?? $bank->lat ?? null;
        $longitude = $bank->longitude ?? $bank->lng ?? null;
        $hasLocation = is_numeric($latitude) && is_numeric($longitude) && abs($latitude) <= 90 && abs($longitude) <= 180;
        $detailUrl = fn (string $section): string => route('banks.show', ['bank' => $bank, 'tab' => $section, ...$filters]);
    @endphp

    <div class="kk-dashboard bank-detail">
        <a class="text-link bank-back" href="{{ route('banks.index') }}">
            <x-workspace-icon name="previous" /> {{ auth()->user()->role === 'pengelola' ? 'Profil bank' : 'Daftar bank sampah' }}
        </a>
        <section class="bank-identity db-card" data-card-hover aria-labelledby="bank-name">
            <div>
                <p class="db-kicker"><i></i> {{ $bank->code ?: 'Bank sampah' }} · RW {{ $bank->rw ?: '—' }}</p>
                <h1 id="bank-name">{{ $bank->name }}</h1>
                <p>{{ $bank->address ?: 'Alamat belum diisi' }}</p>
                @if ($hasLocation)
                    <a class="text-link" target="_blank" rel="noopener noreferrer"
                        href="https://www.google.com/maps/search/?api=1&amp;query={{ $latitude }},{{ $longitude }}">Lihat lokasi di peta ↗</a>
                @endif
            </div>
            @if ($bank->photo_path)
                <div class="bank-detail-photo">
                    @include('partials.bank-photo')
                </div>
            @endif
            <dl>
                <dt>Pengelola</dt>
                <dd>{{ $bank->managers->pluck('name')->join(', ') ?: 'Belum ditugaskan' }}</dd>
                <dt>Kontak bank</dt>
                <dd>
                    @if ($bank->no_telepon)
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $bank->no_telepon) }}">{{ $bank->no_telepon }}</a>
                    @else
                        Belum diisi
                    @endif
                </dd>
            </dl>
        </section>

        <nav class="bank-tabs" aria-label="Detail bank sampah">
            @foreach ($tabs as $key => $label)
                <a href="{{ $detailUrl($key) }}" @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="db-period">
            <div>
                <p class="db-kicker"><i></i> {{ $periodLabel }}</p>
                <h2 id="bank-section">{{ $tabs[$tab] }}</h2>
            </div>
            <form class="db-period-form bank-period" method="get" action="{{ route('banks.show', $bank) }}">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <label><span class="sr-only">Jenis periode</span>
                    <select data-bank-period>
                        <option value="date" @selected($period === 'date')>Tanggal</option>
                        <option value="month" @selected($period === 'month')>Bulan</option>
                        <option value="year" @selected($period === 'year')>Tahun</option>
                    </select>
                </label>
                @foreach (['date' => 'Tanggal', 'month' => 'Bulan', 'year' => 'Tahun'] as $key => $label)
                    <label data-period-field="{{ $key }}" @if ($period !== $key) hidden @endif>
                        <span class="sr-only">{{ $label }}</span>
                        <input name="{{ $key }}" type="{{ $key === 'year' ? 'number' : $key }}"
                            @if ($key === 'year') min="1000" max="9998" @endif
                            value="{{ $start->format(['date' => 'Y-m-d', 'month' => 'Y-m', 'year' => 'Y'][$key]) }}"
                            required @disabled($period !== $key)>
                    </label>
                @endforeach
                <button class="button db-pill">Tampilkan</button>
            </form>
        </div>

        @if ($tab === 'summary')
            @include('banks.summary')
        @else
            <section class="panel db-records" aria-labelledby="bank-section">
                @switch($tab)
                    @case('customers')
                        <div class="section-heading"><p>Nasabah terdaftar di bank ini dan jumlah setoran selesai selama periode terpilih.</p></div>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>No. induk</th><th>Nasabah</th><th>RT / RW</th><th>Kontak</th><th class="number">Setoran</th></tr></thead>
                                <tbody>
                                    @forelse ($customers as $customer)
                                        <tr>
                                            <td>{{ $customer->no_induk }}</td><td>{{ $customer->name }}</td>
                                            <td>{{ $customer->rt ?: '—' }} / {{ $customer->rw ?: '—' }}</td>
                                            <td>{{ $customer->phone ?: '—' }}</td><td class="number">{{ $customer->deposits_count }}</td>
                                        </tr>
                                    @empty
                                        <tr><td class="empty" colspan="5">Belum ada nasabah terdaftar.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $customers->links() }}
                    @break
                    @case('deposits')
                        @include('partials.deposit-table')
                        {{ $deposits->links() }}
                    @break
                    @case('book-b')
                        @include('partials.book-b-table')
                        {{ $rows->links() }}
                    @break
                    @case('savings')
                        <div class="section-heading"><p>Mutasi berhasil pada periode ini</p><strong>Saldo akhir Rp {{ number_format($balance, 2, ',', '.') }}</strong></div>
                        <div class="table-wrap">
                            <table>
                                <thead><tr>
                                    <th>Tanggal</th><th>Nasabah</th><th>Mutasi</th>
                                    <th class="number">Masuk</th><th class="number">Keluar</th><th class="number">Saldo nasabah</th>
                                </tr></thead>
                                <tbody>
                                    @forelse ($entries as $entry)
                                        <tr>
                                            <td>{{ $entry->tanggal->format('d/m/Y') }}</td><td>{{ $entry->nama }}</td>
                                            <td>{{ ucfirst($entry->jenis_mutasi) }}</td>
                                            @foreach ([$entry->kredit, $entry->debit, $entry->saldo] as $amount)
                                                <td class="number">Rp {{ number_format((float) $amount, 2, ',', '.') }}</td>
                                            @endforeach
                                        </tr>
                                    @empty
                                        <tr><td class="empty" colspan="6">Belum ada mutasi pada periode ini.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $entries->links() }}
                    @break
                    @case('residue')
                        @include('partials.residue-table')
                        {{ $records->links() }}
                    @break
                    @case('reports')
                        @include('partials.report-table', ['byMonth' => true])
                    @break
                @endswitch
            </section>
        @endif
    </div>
@endsection
