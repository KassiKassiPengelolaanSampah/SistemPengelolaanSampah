@extends('layouts.app')
@section('title', $sale ? 'Penjualan ke Unit' : 'Pengangkutan')
@section('content')
    <div class="page-heading">
        <h1>{{ $sale ? 'Penjualan ke Unit' : 'Pengangkutan sampah' }}</h1>
    </div>
    @if (auth()->user()->role === 'pengelola')
        <form class="panel form-panel form-stack" method="post"
            action="{{ route($sale ? 'sales.store' : 'transports.store') }}" data-operation-form>
            @csrf
            <div class="form-grid">
                <label>Bank asal
                    <select name="bank_id" required>
                        @foreach ($banks as $bank)
                            <option value="{{ $bank->id }}" @selected(old('bank_id') == $bank->id)>{{ $bank->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>Tanggal <input type="date" name="date"
                        value="{{ old('date', today()->toDateString()) }}" max="{{ today()->toDateString() }}"
                        required></label>
            </div>
            <label>{{ $sale ? 'Nama pembeli' : 'Tujuan angkut' }} <input name="destination"
                    value="{{ old('destination') }}" maxlength="150" required></label>
            <label>Catatan
                <textarea name="notes" maxlength="2000">{{ old('notes') }}</textarea>
            </label>
            <div data-operation-items>
                @foreach ((array) old('items', [[]]) ?: [[]] as $index => $item)
                    <div class="form-grid" data-operation-item>
                        <label>Jenis
                            <select name="items[{{ $index }}][waste_type_id]" required>
                                <option value="">Pilih jenis</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->id }}" @selected(($item['waste_type_id'] ?? null) == $type->id)>
                                        {{ $type->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Berat (kg) <input type="number" name="items[{{ $index }}][weight_kg]"
                                value="{{ $item['weight_kg'] ?? '' }}" min="0.001" step="0.001"
                                max="100000" required></label>
                        @if ($sale)
                            <label>Harga jual per kg (Rp) <input type="number"
                                    name="items[{{ $index }}][price_per_kg]"
                                    value="{{ $item['price_per_kg'] ?? '' }}" min="0.01" max="10000000"
                                    step="0.01" required></label>
                        @endif
                        <button type="button" class="button button-secondary" data-operation-remove>Hapus
                            item</button>
                    </div>
                @endforeach
            </div>
            <div class="actions"><button type="button" class="button button-secondary" data-operation-add>Tambah
                    item</button><button class="button" @disabled($banks->isEmpty() || $types->isEmpty())>Simpan</button></div>
        </form>
    @endif
    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Bank asal</th>
                        <th>{{ $sale ? 'Pembeli' : 'Tujuan' }}</th>
                        <th>Rincian</th>
                        @if ($sale)
                            <th>Total penjualan</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td>{{ $sale ? $record->tanggal : $record->tanggal_angkut }}</td>
                            <td>{{ $record->nama_bank_sampah }}</td>
                            <td>{{ $sale ? $record->nama_pembeli : $record->tujuan }}<small>{{ $record->keterangan }}</small>
                            </td>
                            <td>
                                @foreach ($details->get($record->id, []) as $detail)
                                    <div>{{ $detail->nama_jenis }} ·
                                        {{ number_format((float) $detail->berat_kg, 3, ',', '.') }} kg
                                        @if ($sale)
                                            · Rp
                                            {{ number_format((float) $detail->harga_per_kg, 2, ',', '.') }}/kg
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                            @if ($sale)
                                <td>Rp {{ number_format((float) $record->total_harga, 2, ',', '.') }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $sale ? 5 : 4 }}" class="empty">Belum ada catatan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>{{ $records->links() }}
    </section>
@endsection
