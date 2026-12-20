@extends('layouts.app')
@section('title', auth()->user()->isResident() ? 'Tabungan saya' : 'Buku tabungan nasabah')
@section('content')
    <div class="page-heading">
        <div><h1>@yield('title')</h1>
        <p class="muted">Saldo terpisah di tiap bank. Pencairan dilakukan langsung di bank penerima setoran.</p></div>
    </div>
    @if (auth()->user()->isResident())
        <div class="financial-summary">
            <span>Total saldo keseluruhan <strong>Rp {{ number_format((float) $totalBalance, 2, ',', '.') }}</strong></span>
            <small>Gabungan saldo dari semua bank sampah.</small>
        </div>
        <h2 class="savings-balances-title">Rincian saldo per bank</h2>
    @endif
    <form class="filter-bar" method="get">
        @unless(auth()->user()->isResident())
            <label>Nasabah<select name="customer_id">
                <option value="">Semua nasabah</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(request('customer_id') == $customer->id)>{{ $customer->name }} · {{ $customer->no_induk }}</option>
                @endforeach
            </select></label>
        @endunless
        <label>Bank penerima<select name="bank_id">
            <option value="">Semua bank</option>
            @foreach ($banks as $bank)
                <option value="{{ $bank->id }}" @selected(request('bank_id') == $bank->id)>{{ $bank->name }}</option>
            @endforeach
        </select></label><button class="button">Tampilkan</button>
    </form>
    <div class="account-grid">
        @forelse ($accounts as $account)
            @php($owner = $customers[$account->nasabah_id])
            <article class="panel form-stack">
                <div><p class="eyebrow">{{ $banks[$account->bank_sampah_id]->name }}</p>
                    <h2>{{ $owner->name }}</h2><small>{{ $owner->no_induk }}</small></div>
                <div>Saldo tersedia<strong class="balance">Rp {{ number_format((float) $account->saldo, 2, ',', '.') }}</strong></div>
                <a class="button button-secondary" href="{{ route('savings.pdf', ['bank_id' => $account->bank_sampah_id, 'customer_id' => $owner->id]) }}">Unduh buku PDF ↓</a>
                @if(auth()->user()->isResident() && $account->saldo > 0)
                    <details>
                        <summary>Cara mencairkan saldo</summary>
                        <p>Tunjukkan nomor induk {{ $owner->no_induk }} kepada pengelola {{ $banks[$account->bank_sampah_id]->name }} dan sebutkan jumlah yang ingin dicairkan.</p>
                        <p class="muted">{{ $banks[$account->bank_sampah_id]->address }}</p>
                    </details>
                @endif
                @if(auth()->user()->role === 'pengelola' && $account->saldo > 0)
                    <details><summary>Catat pencairan</summary>
                        <form class="form-stack" action="{{ route('savings.withdraw') }}" method="post">
                            @csrf
                            <input type="hidden" name="bank_id" value="{{ $account->bank_sampah_id }}">
                            <input type="hidden" name="customer_id" value="{{ $owner->id }}">
                            <input type="hidden" name="request_key" value="{{ Illuminate\Support\Str::uuid() }}">
                            <label>Jumlah yang diserahkan (Rp)<input type="number" name="amount" min="0.01" step="0.01" max="{{ $account->saldo }}" required></label>
                            <button class="button">Konfirmasi pencairan</button>
                        </form>
                    </details>
                @endif
            </article>
        @empty
            <p class="muted">Belum ada rekening tabungan untuk pilihan ini.</p>
        @endforelse
    </div>
    {{ $accounts->links() }}
    <section class="panel">
        <div class="section-heading"><h2>Riwayat mutasi</h2></div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nasabah / bank</th>
                        <th>Transaksi</th>
                        <th class="number">Kredit</th>
                        <th class="number">Debit</th>
                        <th class="number">Saldo</th>
                        <th class="actions-column">Penarikan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td>{{ $entry->tanggal->format('d/m/Y') }}</td>
                            <td>{{ $customers[$entry->nasabah_id]->name }}<small>{{ $banks[$entry->bank_sampah_id]->name }}</small></td>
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
                            <td class="number">{{ $entry->kredit > 0 ? 'Rp '.number_format((float) $entry->kredit, 2, ',', '.') : '—' }}</td>
                            <td class="number">{{ $entry->debit > 0 ? 'Rp '.number_format((float) $entry->debit, 2, ',', '.') : '—' }}</td>
                            <td class="number">Rp {{ number_format((float) $entry->saldo, 2, ',', '.') }}</td>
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
                    @empty <tr>
                            <td colspan="7" class="empty">Belum ada mutasi tabungan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>{{ $entries->links() }}
    </section>
    <p class="notice">Urutan saldo mengikuti waktu pencatatan.</p>
@endsection
