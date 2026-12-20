@extends('layouts.app')
@section('title', 'Bank sampah')
@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">TITIK PERUBAHAN</span>
            <h1>Bank sampah</h1>
            <p class="muted">Data bank dan penugasan pengelola.</p>
        </div>
        @can('manage-master')
            <a class="button" href="{{ route('banks.create') }}">+ Tambah bank</a>
        @endcan
    </div>
    <div class="bank-grid">
        @forelse($banks as $bank)
            <section class="panel bank-card" data-card-hover><span class="badge">{{ $bank->code }}</span>
                <h2>{{ $bank->name }}</h2>
                <p class="muted">{{ $bank->address }}</p>
                <dl>
                    <dt>Nasabah</dt>
                    <dd>{{ $bank->customers_count }} terdaftar</dd>
                    <dt>Pengelola</dt>
                    <dd>{{ $bank->managers->pluck('name')->join(', ') ?: 'Belum ditugaskan' }}</dd>
                </dl>
                <div class="actions bank-card-actions">
                    <a class="button" href="{{ route('banks.show', $bank) }}">
                        Lihat Detail <span class="sr-only">{{ $bank->name }}</span><x-workspace-icon name="arrow" />
                    </a>
                    @can('update', $bank)
                        <a class="text-link" href="{{ route('banks.edit', $bank) }}">Ubah data bank →</a>
                    @endcan
                </div>
            </section>
        @empty<div class="panel empty">Belum ada bank yang dapat diakses. Hubungi Kelurahan untuk penugasan.
            </div>
        @endforelse
    </div>
@endsection
