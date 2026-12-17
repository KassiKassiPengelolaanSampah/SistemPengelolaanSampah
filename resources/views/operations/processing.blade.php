@extends('layouts.app')
@section('title', 'Residu ke TPA')
@section('content')
    <div class="page-heading">
        <h1>Residu ke TPA</h1>
    </div>
    @if (auth()->user()->role === 'pengelola' && $banks->isNotEmpty())
        <form class="panel form-panel form-stack" method="post" action="{{ route('processing.store') }}">
            @csrf
            <h2>Catat pembuangan residu</h2>
            <div class="form-grid">
                @if ($banks->count() === 1)
                    <input type="hidden" name="bank_id" value="{{ $banks->first()->id }}">
                    <label>Bank sampah<input readonly value="{{ $banks->first()->name }}"></label>
                @else
                    <label>Bank sampah
                        <select name="bank_id" required>
                            @foreach ($banks as $bank)
                                <option value="{{ $bank->id }}" @selected(old('bank_id') == $bank->id)>{{ $bank->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <label>Tanggal pembuangan
                    <input type="date" name="date" value="{{ old('date', today()->toDateString()) }}"
                        max="{{ today()->toDateString() }}" required>
                </label>
                <label>Jenis residu
                    <select name="type_id" required>
                        <option value="">Pilih jenis residu</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->id }}" @selected(old('type_id') == $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Berat residu (kg)
                    <input type="number" name="weight" min="0.001" step="0.001" max="100000"
                        value="{{ old('weight') }}" required>
                </label>
                <label>Nama TPA tujuan
                    <input name="destination" maxlength="150" value="{{ old('destination') }}" required>
                </label>
                <label>Catatan (opsional)<input name="notes" maxlength="2000" value="{{ old('notes') }}"></label>
            </div>
            <div class="actions">
                <button type="submit" class="button" @disabled($types->isEmpty())>Simpan catatan</button>
                @if ($types->isEmpty())
                    <small>Hubungi admin sistem untuk menambahkan jenis residu terlebih dahulu.</small>
                @endif
            </div>
        </form>
    @endif
    <section class="panel">
        <div class="section-heading"><h2>Riwayat pembuangan residu</h2></div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Bank sampah</th>
                        <th>Jenis residu</th>
                        <th class="number">Berat (kg)</th>
                        <th>TPA tujuan</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td>{{ $record->tanggal }}</td>
                            <td>{{ $record->nama_bank_sampah }}</td>
                            <td>{{ $record->nama_jenis }}</td>
                            <td class="number">{{ number_format($record->berat_kg, 3, ',', '.') }}</td>
                            <td>{{ $record->tujuan }}</td>
                            <td>{{ $record->keterangan ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td class="empty" colspan="6">Belum ada pembuangan residu ke TPA.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $records->links() }}
    </section>
@endsection
