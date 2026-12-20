@extends('layouts.app')
@section('title', 'Buku rekap anorganik')
@section('content')
    <div class="page-heading">
        <div>
            <h1>Buku rekap anorganik</h1>
            <p class="muted">Rincian sampah anorganik dari setoran yang sudah selesai.</p>
        </div>
        <a class="button" data-book-export
            href="{{ route('book-b.export', ['month' => $month, ...request()->only('bank_id', 'type_id', 'search')]) }}">Unduh Excel ↓</a>
    </div>
    <form class="filter-bar" method="get">
        <label>Periode <input type="month" name="month" value="{{ $month }}" required></label>

        @include('partials.bank-filter')
        @if (auth()->user()->role === 'pengelola')
            <label>Jenis anorganik
                <input type="search" name="search" value="{{ request('search') }}" maxlength="100"
                    placeholder="Cari jenis, misalnya botol" data-book-search aria-controls="book-results">
            </label>
        @else
            <label>Jenis anorganik <select name="type_id">
                    <option value="">Semua jenis</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->id }}" @selected(request('type_id') == $type->id)>{{ $type->name }}</option>
                    @endforeach
                </select></label>
        @endif
        <button class="button">Tampilkan</button>
    </form>
    <section class="panel" id="book-results" aria-live="polite">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal setoran</th>
                        <th>Bank penerima</th>
                        <th>Jenis</th>
                        <th class="number">Berat (kg)</th>
                        <th class="number">Harga per kg</th>
                        <th class="number">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td>{{ $row->tanggal }}</td>
                            <td>{{ $row->nama_bank_sampah }}</td>
                            <td>{{ $row->item_name }}</td>
                            <td class="number">{{ number_format((float) $row->berat_kg, 3, ',', '.') }}</td>
                            <td class="number">
                                {{ $row->harga_per_kg === null ? '—' : 'Rp ' . number_format((float) $row->harga_per_kg, 2, ',', '.') }}
                            </td>
                            <td class="number">Rp {{ number_format((float) $row->subtotal, 2, ',', '.') }}</td>
                        </tr>
                    @empty <tr>
                            <td colspan="6" class="empty">Tidak ada setoran untuk filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>{{ $rows->links() }}
    </section>
@endsection
