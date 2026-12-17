@extends('layouts.app')
@section('title', 'Buku rekap anorganik')
@section('content')
    <div class="page-heading">
        <div>
            <h1>Buku rekap anorganik</h1>
            <p class="muted">Rincian sampah anorganik dari setoran yang sudah selesai.</p>
        </div>
        <a class="button button-secondary"
            href="{{ route('book-b.export', array_filter(['month' => $month, 'bank_id' => request('bank_id'), 'type_id' => request('type_id')])) }}">Unduh
            CSV</a>
    </div>
    <form class="filter-bar" method="get">
        <label>Periode <input type="month" name="month" value="{{ $month }}" required></label>
        <label>Bank penerima <select name="bank_id">
                <option value="">Semua bank dalam akses</option>
                @foreach ($banks as $bank)
                    <option value="{{ $bank->id }}" @selected(request('bank_id') == $bank->id)>{{ $bank->name }}</option>
                @endforeach
            </select></label>
        <label>Jenis anorganik <select name="type_id">
                <option value="">Semua jenis</option>
                @foreach ($types as $type)
                    <option value="{{ $type->id }}" @selected(request('type_id') == $type->id)>{{ $type->name }}</option>
                @endforeach
            </select></label>
        <button class="button">Tampilkan</button>
    </form>
    <section class="panel">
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
