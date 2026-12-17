@extends('layouts.app')
@section('title', 'Penjualan ke Unit')
@section('content')
    <div class="page-heading">
        <h1>Penjualan ke Unit</h1>
    </div>
    @if (auth()->user()->role === 'pengelola')
        <form class="panel form-panel form-stack" method="post"
            action="{{ route('sales.store') }}" data-operation-form>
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
            <label>Nama pembeli <input name="destination"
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
                            <label>Harga jual per kg (Rp) <input type="number"
                                    name="items[{{ $index }}][price_per_kg]"
                                    value="{{ $item['price_per_kg'] ?? '' }}" min="0.01" max="10000000"
                                    step="0.01" required></label>
                        <button type="button" class="remove-item" data-operation-remove>
                            <x-workspace-icon name="trash" />Hapus
                        </button>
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
                        <th>Pembeli</th>
                        <th>Rincian</th>
                        <th class="number">Total penjualan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td>{{ $record->tanggal }}</td>
                            <td>{{ $record->nama_bank_sampah }}</td>
                            <td>{{ $record->nama_pembeli }}<small>{{ $record->keterangan }}</small>
                            </td>
                            <td>
                                @foreach ($details->get($record->id, []) as $detail)
                                    <div>{{ $detail->nama_jenis }} ·
                                        {{ number_format((float) $detail->berat_kg, 3, ',', '.') }} kg
                                            · Rp
                                            {{ number_format((float) $detail->harga_per_kg, 2, ',', '.') }}/kg
                                    </div>
                                @endforeach
                            </td>
                            <td class="number">Rp {{ number_format((float) $record->total_harga, 2, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty">Belum ada catatan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>{{ $records->links() }}
    </section>
@endsection
