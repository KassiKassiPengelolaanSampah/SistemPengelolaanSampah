@extends('layouts.app')
@section('title', 'Residu ke TPA')
@section('content')
    <div class="page-heading">
        <div>
            <h1>Residu ke TPA</h1>
            <p class="muted">Riwayat pembuangan residu dari bank sampah ke tempat pemrosesan akhir.</p>
        </div>
    </div>
    @if (auth()->user()->role === 'pengelola' && $banks->count() === 1)
        <form class="panel residue-form" method="post" action="{{ route('processing.store') }}" aria-labelledby="residue-form-title">
            @csrf
            <input type="hidden" name="bank_id" value="{{ $banks->first()->id }}">
            <div class="residue-form-cover">
                <span class="residue-form-icon"><x-workspace-icon name="truck" /></span>
                <div>
                    <h2 id="residue-form-title">Catat pembuangan residu</h2>
                    <p>Bank asal</p>
                    <strong>{{ $banks->first()->name }}</strong>
                </div>
            </div>
            <div class="residue-form-body">
                <div class="form-grid">
                    <label>Tanggal pembuangan
                        <input type="date" name="date" value="{{ old('date', today()->toDateString()) }}"
                            max="{{ today()->toDateString() }}" required>
                    </label>
                    <label>Berat residu (kg)
                        <input type="number" name="weight" min="0.001" step="0.001" max="100000"
                            value="{{ old('weight') }}" required>
                    </label>
                </div>
                <label>TPA tujuan
                    <input name="destination" maxlength="150" value="{{ old('destination') }}" required>
                </label>
                <label>Catatan (opsional)
                    <textarea name="notes" rows="2" maxlength="2000">{{ old('notes') }}</textarea>
                </label>
                <div class="residue-form-actions">
                    <span class="badge">Jenis sampah · Residu</span>
                    <button type="submit" class="button">Simpan catatan <x-workspace-icon name="arrow" /></button>
                </div>
            </div>
        </form>
    @endif
    <section class="panel db-records residue-history" aria-labelledby="residue-history-title">
        <div class="section-heading">
            <h2 id="residue-history-title">Riwayat pembuangan residu</h2>
            <span class="badge">{{ $records->total() }} catatan</span>
        </div>
        @include('partials.residue-table')
        {{ $records->links() }}
    </section>
@endsection
