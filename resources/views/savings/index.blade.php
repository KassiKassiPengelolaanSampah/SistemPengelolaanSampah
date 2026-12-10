@extends('layouts.app')
@section('title', 'Buku D')
@section('content')
    <div class="page-heading">
        <h1>Buku D · Tabungan</h1>
    </div>
    <form class="filter-bar" method="get">
        <label>Nasabah <select name="customer_id">
                <option value="">Semua nasabah dalam akses</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(request('customer_id') == $customer->id)>{{ $customer->name }} ·
                        {{ $customer->bank->name }}</option>
                @endforeach
            </select></label><button class="button">Tampilkan</button>
    </form>
    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal setoran</th>
                        <th>Nasabah / bank</th>
                        <th>Detail setoran</th>
                        <th class="number">Kredit</th>
                        <th class="number">Saldo setelah pencatatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td>{{ $entry->tanggal->format('d/m/Y') }}</td>
                            <td>{{ $entry->nama }}<small>{{ $entry->nama_bank_sampah }}</small></td>
                            <td>
                                @if ($deposit = $deposits->get($entry->setoran_id))
                                    <a class="text-link" href="{{ route('deposits.show', $deposit) }}">Setoran
                                        #{{ $deposit->id }}</a>
                                    @foreach ($deposit->allItems() as $item)
                                        <div>{{ $item->item_name }} ·
                                            {{ number_format((float) $item->weight_kg, 3, ',', '.') }} kg</div>
                                    @endforeach
                                @endif
                            </td>
                            <td class="number">Rp {{ number_format((float) $entry->kredit, 2, ',', '.') }}</td>
                            <td class="number">Rp {{ number_format((float) $entry->saldo, 2, ',', '.') }}</td>
                        </tr>
                    @empty <tr>
                            <td colspan="5" class="empty">Belum ada mutasi tabungan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>{{ $entries->links() }}
    </section>
    <p class="notice">Tabungan dicatat di bank pendaftaran nasabah. Urutan saldo mengikuti waktu pencatatan.</p>
@endsection
