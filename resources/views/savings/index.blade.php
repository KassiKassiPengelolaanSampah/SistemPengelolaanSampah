@extends('layouts.app')
@section('title', auth()->user()->isResident() ? 'Tabungan saya' : 'Buku tabungan')
@section('content')
    @php
        $resident = auth()->user()->isResident();
    @endphp

    <div class="page-heading passbook-heading">
        <div>
            <h1>@yield('title')</h1>
            <p class="muted">{{ $resident ? 'Saldo tiap bank hanya bisa dicairkan di bank penerima setoran.' : 'Ringkasan tabungan seluruh nasabah di bank yang Anda kelola.' }}</p>
        </div>
        @if ($resident)
            <div class="passbook-total">
                <span class="db-metric-icon"><x-workspace-icon name="wallet" /></span>
                <div>
                    <p>Total saldo keseluruhan</p>
                    <strong>Rp {{ number_format((float) $totalBalance, 2, ',', '.') }}</strong>
                    <small>Gabungan saldo semua bank</small>
                </div>
            </div>
        @endif
    </div>

    @unless ($resident)
        @php
            $summary = [
                ['Saldo tabungan warga', $totalBalance, 'Total yang belum dicairkan', 'wallet', 'balance'],
                ['Dana masuk bulan ini', $monthlyTotals->incoming, 'Kredit tabungan · '.$monthLabel, 'arrow', 'incoming'],
                ['Dana keluar bulan ini', $monthlyTotals->outgoing, 'Debit tabungan · '.$monthLabel, 'arrow', 'outgoing'],
            ];
        @endphp
        <section class="passbook-summary" aria-label="Ringkasan tabungan seluruh nasabah">
            @foreach ($summary as [$label, $amount, $description, $icon, $type])
                <div class="passbook-total passbook-{{ $type }}-total">
                    <span class="db-metric-icon"><x-workspace-icon :name="$icon" /></span>
                    <div>
                        <p>{{ $label }}</p>
                        <strong>Rp {{ number_format((float) $amount, 2, ',', '.') }}</strong>
                        <small>{{ $description }}</small>
                    </div>
                </div>
            @endforeach
        </section>
    @endunless

    <section class="passbook-section" aria-label="Buku tabungan">
        <div class="passbook-section-bar">
            @if ($resident)
                <h2>Rincian saldo per bank</h2>
                <form class="filter-bar" method="get">
                    @include('partials.bank-filter')
                    <button class="button" type="submit">Tampilkan</button>
                </form>
            @else
                <form class="filter-bar passbook-filters" method="get" action="{{ route('savings.index') }}">
                    <label>Nama nasabah
                        <input type="search" name="search" list="passbook-names" autocomplete="off" maxlength="320"
                            placeholder="Ketik nama nasabah" value="{{ $selectedCustomer ? $selectedCustomer->name.' · '.$selectedCustomer->no_induk : ($filters['search'] ?? '') }}">
                    </label>
                    <datalist id="passbook-names">
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->name }} · {{ $customer->no_induk }}" data-rt="{{ (int) $customer->rt }}">{{ $customer->rt ? 'RT '.$customer->rt : '' }}</option>
                        @endforeach
                    </datalist>
                    <label>RT
                        <select name="rt">
                            <option value="">Semua RT</option>
                            @foreach ($rtOptions as $rt)
                                <option value="{{ $rt }}" @selected(isset($filters['rt']) && (int) $filters['rt'] === $rt)>RT {{ $rt }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="button" type="submit">Tampilkan</button>
                    @if (request()->anyFilled(['search', 'rt', 'customer_id', 'bank_id']))
                        <a class="button button-secondary" href="{{ route('savings.index') }}">Reset filter</a>
                    @endif
                </form>
            @endif
        </div>

        @if ($accounts === null)
            <div class="passbook-cover passbook-overview" data-card-hover>
                <div class="passbook-issuer">
                    <span class="passbook-icon"><x-workspace-icon name="book" /></span>
                    <h2>Buku tabungan nasabah</h2>
                </div>
                @if ($entries->total())
                    <a class="button button-secondary" href="{{ route('savings.pdf', $filters) }}">
                        <x-workspace-icon name="download" /> Unduh buku PDF
                    </a>
                @endif
            </div>
        @elseif ($accounts->isEmpty())
            <div class="panel passbook-empty">
                <span class="db-metric-icon"><x-workspace-icon name="book" /></span>
                <p>Belum ada rekening tabungan untuk pilihan ini.</p>
            </div>
        @else
            <div class="passbook-grid">
                @foreach ($accounts as $account)
                    @php
                        $owner = $customers[$account->nasabah_id];
                        $bank = $banks[$account->bank_sampah_id];
                        $hasBalance = $account->saldo > 0;
                        $withdrawalError = $errors->has('amount') && old('bank_id') == $bank->id && old('customer_id') == $owner->id;
                    @endphp
                    <article class="panel passbook-account" aria-labelledby="passbook-{{ $account->id }}">
                        <div class="passbook-cover" data-card-hover>
                            <div class="passbook-issuer">
                                <span class="passbook-icon"><x-workspace-icon name="book" /></span>
                                <span>{{ $bank->name }}</span>
                            </div>
                            <div class="passbook-owner">
                                <h3 id="passbook-{{ $account->id }}">{{ $owner->name }}</h3>
                                <small>No. induk · {{ $owner->no_induk }}</small>
                            </div>
                        </div>
                        <div class="passbook-paper">
                            <div class="passbook-balance">
                                <span>Saldo tersedia</span>
                                <strong>Rp {{ number_format((float) $account->saldo, 2, ',', '.') }}</strong>
                            </div>
                            <div class="passbook-actions">
                                <a class="button button-secondary" href="{{ route('savings.pdf', ['bank_id' => $bank->id, 'customer_id' => $owner->id]) }}">
                                    <x-workspace-icon name="book" /> Unduh buku PDF
                                </a>
                                @if ($hasBalance)
                                    <details class="passbook-disclosure" @if ($withdrawalError) open @endif>
                                        <summary>{{ $resident ? 'Cara mencairkan saldo' : 'Catat pencairan' }} <x-workspace-icon name="next" /></summary>
                                        @if ($resident)
                                            <div class="passbook-disclosure-body">
                                                <p>Tunjukkan nomor induk {{ $owner->no_induk }} kepada pengelola {{ $bank->name }} saat mencairkan saldo.</p>
                                                @if ($bank->address)
                                                    <p class="muted">{{ $bank->address }}</p>
                                                @endif
                                            </div>
                                        @else
                                            <form class="passbook-disclosure-body" action="{{ route('savings.withdraw') }}" method="post">
                                                @csrf
                                                <input type="hidden" name="bank_id" value="{{ $bank->id }}">
                                                <input type="hidden" name="customer_id" value="{{ $owner->id }}">
                                                <input type="hidden" name="request_key" value="{{ Illuminate\Support\Str::uuid() }}">
                                                <label>Jumlah yang diserahkan (Rp)
                                                    <input type="number" name="amount" min="0.01" step="0.01" max="{{ $account->saldo }}"
                                                        value="{{ $withdrawalError ? old('amount') : '' }}" required>
                                                </label>
                                                <button class="button" type="submit">Konfirmasi pencairan</button>
                                            </form>
                                        @endif
                                    </details>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            {{ $accounts->links() }}
        @endif
    </section>

    <section class="panel db-records passbook-ledger" aria-labelledby="passbook-ledger-title">
        <div class="section-heading">
            <div>
                <h2 id="passbook-ledger-title">Riwayat mutasi</h2>
                <p class="muted">Urutan saldo mengikuti waktu pencatatan.</p>
            </div>
            <span class="db-metric-icon"><x-workspace-icon name="report" /></span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nasabah / bank</th>
                        <th>Transaksi</th>
                        <th class="number">Kredit</th>
                        <th class="number">Debit</th>
                        @if ($accounts !== null)
                            <th class="number">Saldo</th>
                        @endif
                        <th>Penarikan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td><time datetime="{{ $entry->tanggal->toDateString() }}">{{ $entry->tanggal->format('d/m/Y') }}</time></td>
                            <td>
                                @if ($accounts === null)
                                    <a class="text-link" href="{{ route('savings.index', ['customer_id' => $entry->nasabah_id, 'bank_id' => $entry->bank_sampah_id]) }}">{{ $customers[$entry->nasabah_id]->name }}</a>
                                @else
                                    <strong>{{ $customers[$entry->nasabah_id]->name }}</strong>
                                @endif
                                <small>{{ $banks[$entry->bank_sampah_id]->name }}</small>
                            </td>
                            <td>
                                @if ($deposit = $deposits->get($entry->setoran_id))
                                    <a class="text-link" href="{{ route('deposits.show', $deposit) }}">Setoran
                                        #{{ $deposit->id }}</a>
                                    @foreach ($deposit->allItems() as $item)
                                        <div>{{ $item->item_name }} ·
                                            {{ number_format((float) $item->weight_kg, 3, ',', '.') }} kg</div>
                                    @endforeach
                                @elseif ($entry->jenis_mutasi === 'pencairan')
                                    Penarikan tunai
                                @else
                                    {{ ucfirst($entry->jenis_mutasi) }}
                                @endif
                            </td>
                            <td class="number passbook-credit">{{ $entry->kredit > 0 ? 'Rp '.number_format((float) $entry->kredit, 2, ',', '.') : '—' }}</td>
                            <td class="number passbook-debit">{{ $entry->debit > 0 ? 'Rp '.number_format((float) $entry->debit, 2, ',', '.') : '—' }}</td>
                            @if ($accounts !== null)
                                <td class="number passbook-running-balance">Rp {{ number_format((float) $entry->saldo, 2, ',', '.') }}</td>
                            @endif
                            <td>
                                @if ($entry->jenis_mutasi === 'pencairan')
                                    <span class="badge">Penarikan tercatat</span>
                                    <small>{{ $entry->confirmedBy?->name ?? 'Petugas tidak tercatat' }}</small>
                                    @if ($entry->dikonfirmasi_pada)
                                        <small>{{ $entry->dikonfirmasi_pada->format('d/m/Y H:i') }}</small>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $accounts === null ? 6 : 7 }}" class="empty">Belum ada mutasi tabungan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $entries->links() }}
    </section>
@endsection
