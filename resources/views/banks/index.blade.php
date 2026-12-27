@extends('layouts.app')
@section('title', 'Bank sampah')
@section('content')
    <div class="page-heading">
        <div>
            <h1>Bank sampah</h1>
            <p class="muted">Lihat profil bank, nasabah, dan pengelola tiap titik layanan.</p>
        </div>
        @can('create', App\Models\Bank::class)
            <a class="button" href="{{ route('banks.create') }}"><x-workspace-icon name="plus" /> Tambah bank</a>
        @endcan
    </div>
    <div class="bank-grid bank-directory">
        @forelse ($banks as $bank)
            <article class="panel bank-card" data-card-hover aria-labelledby="directory-bank-{{ $bank->id }}">
                <div class="bank-card-media">
                    @include('partials.bank-photo')
                    @if ($bank->code)
                        <span class="bank-card-code">{{ $bank->code }}</span>
                    @endif
                </div>
                <div class="bank-card-body">
                    <h2 id="directory-bank-{{ $bank->id }}">{{ $bank->name }}</h2>
                    <p class="muted bank-card-address">
                        {{ $bank->address ?: 'Alamat belum diisi' }}@if ($bank->rw) <span>· RW {{ $bank->rw }}</span>@endif
                    </p>
                    <dl class="bank-card-info">
                        <div>
                            <dt><x-workspace-icon name="people" /> Nasabah</dt>
                            <dd>{{ $bank->customers_count }} terdaftar</dd>
                        </div>
                        <div>
                            <dt><x-workspace-icon name="manager" /> Pengelola</dt>
                            <dd>{{ $bank->managers->pluck('name')->join(', ') ?: 'Belum ditugaskan' }}</dd>
                        </div>
                    </dl>
                    <div class="bank-card-actions">
                        <a class="button" href="{{ route('banks.show', $bank) }}">
                            Lihat Detail <span class="sr-only">{{ $bank->name }}</span><x-workspace-icon name="arrow" />
                        </a>
                        @can('update', $bank)
                            <a class="button button-secondary edit-button" href="{{ route('banks.edit', $bank) }}"
                                title="Ubah data bank" aria-label="Ubah data bank {{ $bank->name }}">
                                <x-workspace-icon name="edit" />
                            </a>
                        @endcan
                    </div>
                </div>
            </article>
        @empty
            <div class="panel empty bank-directory-empty">Belum ada bank sampah.</div>
        @endforelse
    </div>
@endsection
