@extends('layouts.app')
@section('title', 'Profil bank')
@section('content')
    @forelse ($banks as $bank)
        <section class="bank-profile" aria-labelledby="bank-{{ $bank->id }}">
            <div class="page-heading">
                <div>
                    <span class="eyebrow">KODE BANK · {{ $bank->code }}</span>
                    <h1 id="bank-{{ $bank->id }}">{{ $bank->name }}</h1>
                </div>
                <div class="actions">
                    <a class="button button-secondary" href="{{ route('banks.show', $bank) }}">Lihat Detail</a>
                    @can('update', $bank)
                        <a class="button button-secondary bank-edit-button" href="{{ route('banks.edit', $bank) }}">
                            <x-workspace-icon name="edit" /> Ubah data bank
                        </a>
                    @endcan
                </div>
            </div>
            @if ($bank->photo_path)
                <div class="bank-profile-photo">
                    @include('partials.bank-photo')
                </div>
            @endif
            <div class="bank-profile-section">
                <h2><x-workspace-icon name="bank" /> Lokasi dan kontak</h2>
                <dl>
                    <dt>Alamat</dt>
                    <dd>{{ $bank->address ?: 'Belum diisi' }}</dd>
                    <dt>RW</dt>
                    <dd>{{ $bank->rw ?: 'Belum diisi' }}</dd>
                    <dt>Nomor telepon</dt>
                    <dd>{{ $bank->no_telepon ?: 'Belum diisi' }}</dd>
                </dl>
            </div>
            <div class="bank-profile-section">
                <h2><x-workspace-icon name="people" /> Pengelola dan nasabah</h2>
                <dl>
                    <dt>Pengelola</dt>
                    <dd>{{ $bank->managers->pluck('name')->join(', ') }}</dd>
                    <dt>Nasabah terdaftar</dt>
                    <dd>{{ $bank->customers_count }} orang</dd>
                </dl>
            </div>
        </section>
    @empty
        <div class="page-heading">
            <div>
                <h1>Profil bank</h1>
                <p>Akun Anda belum ditugaskan ke bank sampah. Hubungi Kelurahan untuk mendapatkan akses.</p>
            </div>
        </div>
    @endforelse
@endsection
