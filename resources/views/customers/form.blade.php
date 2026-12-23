@extends('layouts.app')
@section('title', 'Data nasabah')
@section('content')
    @php
        $customerRw = $customer->exists ? $customer->rw : $bank?->registrationRw();
        $requiresBankRw = !$customer->exists && $customerRw === null;
    @endphp
    <div class="page-heading">
        <div><span class="eyebrow">NASABAH BANK SAMPAH</span>
            <h1>{{ $customer->exists ? 'Ubah data nasabah' : 'Daftarkan nasabah' }}</h1>
            @unless ($customer->exists)
                <p class="muted">Satu nomor induk nasabah berlaku untuk setoran di semua bank sampah Kassi-Kassi.</p>
            @endunless
        </div>
    </div>
    <form class="panel form-stack form-panel" method="post"
        action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}">@csrf
        @if ($customer->exists)
            @method('put')
        @endif
        @if (!$bank)
            <p class="notice">Hubungi Kelurahan untuk memastikan akun ini terhubung ke satu bank sampah.</p>
        @elseif ($requiresBankRw)
            <p class="notice">
                Isi RW dengan 1 sampai 3 angka di profil bank sampah sebelum mendaftarkan nasabah.
                <a class="text-link" href="{{ route('banks.edit', $bank) }}">Ubah profil bank</a>
            </p>
        @endif
        <div class="form-grid">
            <label>Nama lengkap<input name="name" value="{{ old('name', $customer->name) }}" required maxlength="255"></label>
            <label>Nomor KK<input name="no_kk" value="{{ old('no_kk', $customer->no_kk) }}" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" required></label>
        </div>
        <label>Jumlah anggota KK <input type="number" name="jumlah_anggota_kk"
                value="{{ old('jumlah_anggota_kk', $customer->jumlah_anggota_kk ?? 1) }}" min="1"
                max="1000" required></label>
        <label>Alamat
            <textarea name="address" required maxlength="2000">{{ old('address', $customer->address) }}</textarea>
        </label>
        <div class="form-grid">
            <label>RT
                <input name="rt" value="{{ old('rt', $customer->rt) }}" inputmode="numeric" pattern="[0-9]{1,3}" maxlength="3" required>
            </label>
            <label>RW
                <input id="customer-rw" value="{{ $customerRw }}" disabled aria-describedby="customer-rw-help">
                <small id="customer-rw-help" class="muted">{{ $customer->exists ? 'RW yang tercatat saat pendaftaran.' : 'Diisi otomatis dari profil bank sampah.' }}</small>
            </label>
        </div>
        <label>Nomor HP untuk masuk<input name="phone" value="{{ old('phone', $customer->phone) }}" type="tel" maxlength="16" required></label>
        <h2>{{ $customer->user_id ? 'Ganti kata sandi (opsional)' : 'Aktifkan akun warga' }}</h2>
        <div class="form-grid">
            <label>Kata sandi<input name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" @required(!$customer->user_id)></label>
            <label>Ulangi kata sandi<input name="password_confirmation" type="password" autocomplete="new-password" @required(!$customer->user_id)></label>
        </div>
        <div class="actions"><button class="button" @disabled(!$bank || $requiresBankRw)>Simpan nasabah</button><a
                class="button button-secondary" href="{{ route('customers.index') }}">Kembali</a></div>
    </form>
@endsection
