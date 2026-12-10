@extends('layouts.app')
@section('title', 'Periode harga')
@section('content')
    <div class="page-heading">
        <h1>Periode harga per bank</h1><a class="button button-secondary"
            href="{{ route('waste-types.index') }}">Katalog jenis</a>
    </div>
    <form class="panel form-panel form-stack" action="{{ route('prices.store') }}" method="post">
        @csrf
        <div class="form-grid">
            <label>Bank <select name="bank_id" required>
                    @foreach ($banks as $bank)
                        <option value="{{ $bank->id }}" @selected(old('bank_id') == $bank->id)>{{ $bank->name }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>Jenis bernilai jual <select name="jenis_sampah_id" required>
                    @foreach ($types as $type)
                        <option value="{{ $type->id }}" @selected(old('jenis_sampah_id') == $type->id)>{{ $type->name }}
                        </option>
                    @endforeach
                </select></label>
            <label>Mulai berlaku <input type="date" name="berlaku_mulai"
                    value="{{ old('berlaku_mulai', today()->toDateString()) }}" required></label>
            <label>Harga per kg (Rp) <input type="number" name="harga_per_kg" value="{{ old('harga_per_kg') }}"
                    min="0.01" max="10000000" step="0.01" required></label>
        </div>
        <button class="button" @disabled($banks->isEmpty() || $types->isEmpty())>Simpan harga</button>
    </form>
    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Bank</th>
                        <th>Jenis</th>
                        <th>Mulai berlaku</th>
                        <th>Akhir (inklusif)</th>
                        <th class="number">Harga per kg</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($prices as $price)
                        <tr>
                            <td>{{ $price->nama_bank_sampah }}</td>
                            <td>{{ $price->nama_jenis }}</td>
                            <td>{{ $price->berlaku_mulai }}</td>
                            <td>{{ $price->berlaku_sampai ?? 'Berlanjut' }}</td>
                            <td class="number">Rp {{ number_format((float) $price->harga_per_kg, 2, ',', '.') }}
                            </td>
                        </tr>
                    @empty <tr>
                            <td colspan="5" class="empty">Belum ada periode harga.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>{{ $prices->links() }}
    </section>
@endsection
