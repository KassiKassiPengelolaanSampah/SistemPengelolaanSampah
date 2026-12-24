@extends('layouts.app')
@section('title', 'Detail setoran')
@section('content')
    <div class="page-heading receipt-heading">
        <div>
            <span class="eyebrow">BUKTI PENCATATAN</span>
            <h1>Setoran #{{ str_pad($deposit->id, 6, '0', STR_PAD_LEFT) }}</h1>
            <p class="muted">{{ $deposit->deposited_at->format('d/m/Y') }} · Dicatat oleh
                {{ $deposit->recorder->name }}</p>
        </div>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('deposits.index') }}">Kembali ke riwayat</a>
            <button type="button" class="button" data-print-receipt>Cetak bukti setoran</button>
        </div>
    </div>
    <div class="stat-grid stat-grid-three receipt-summary">
        <div class="stat-card">
            <span>Bank penerima</span>
            <h2>{{ $deposit->bank->name }}</h2>
            <small>{{ $deposit->bank->code }}</small>
        </div>
        <div class="stat-card">
            <span>Nasabah</span>
            <h2>{{ $deposit->customer->name }}</h2>
            <small>{{ $deposit->customer->no_induk }}</small>
        </div>
        <div class="stat-card">
            <span>Berat diterima</span>
            <strong>{{ number_format((float) $deposit->total_weight, 3, ',', '.') }} <em>kg</em></strong>
        </div>
    </div>
    <section class="panel receipt-items">
        <div class="section-heading">
            <h2>Rincian timbangan</h2><span class="badge">{{ $deposit->allItems()->count() }} item</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Kategori</th>
                        <th class="number">Berat (kg)</th>
                        <th class="number">Harga saat setoran / kg</th>
                        <th class="number">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($deposit->allItems() as $item)
                        <tr>
                            <td>{{ $item->item_name }}</td>
                            <td data-label="Kategori">{{ ucfirst(str_replace('_', '', $item->category)) }}</td>
                            <td class="number" data-label="Berat (kg)">{{ number_format((float) $item->weight_kg, 3, ',', '.') }}</td>
                            @if($item->price_per_kg !== null)
                                <td class="number" data-label="Harga saat setoran / kg">Rp {{ number_format((float) $item->price_per_kg, 2, ',', '.') }}</td>
                                <td class="number" data-label="Subtotal">Rp {{ number_format((float) $item->subtotal, 2, ',', '.') }}</td>
                            @else
                                <td colspan="2" class="number">Tanpa nilai jual</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4">Total nilai sampah</th>
                        <th class="number">Rp {{ number_format((float) $deposit->total_amount, 2, ',', '.') }}
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
        @if ($deposit->notes)
            <p class="detail-notes"><strong>Catatan:</strong> {{ $deposit->notes }}</p>
        @endif
    </section>
    <div class="notice">Status: {{ ucfirst($deposit->status) }}. Pembayaran:
        {{ $deposit->metode_pembayaran ? ucfirst($deposit->metode_pembayaran) : 'Tidak tercatat / tanpa nilai jual' }}.
        @if ($deposit->status === 'selesai' && $deposit->metode_pembayaran === 'tabungan')
            Setoran masuk ke tabungan di {{ $deposit->bank->name }}. Pencairan dilakukan di bank tersebut.
        @endif
    </div>
@endsection
