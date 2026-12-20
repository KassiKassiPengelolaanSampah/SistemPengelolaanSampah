@extends('layouts.app')
@section('title', 'Data nasabah')
@section('content')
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
        @if ($customer->exists || $banks->count() === 1)
            <label>Bank sampah<input readonly value="{{ $banks->first()->name }}"></label>
        @else
            <label>Bank tempat registrasi<select name="bank_id" required>
                <option value="">Pilih titik layanan</option>
                @foreach ($banks as $bank)
                    <option value="{{ $bank->id }}" @selected(old('bank_id') == $bank->id)>{{ $bank->name }}</option>
                @endforeach
            </select></label>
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
        <div class="form-grid"><label>RT<input name="rt" value="{{ old('rt', $customer->rt) }}"
                    inputmode="numeric" pattern="[0-9]{1,3}" maxlength="3" required></label><label>RW<input name="rw"
                    value="{{ old('rw', $customer->rw) }}" inputmode="numeric" pattern="[0-9]{1,3}"
                    maxlength="3" required></label></div>
        <label>Nomor HP untuk masuk<input name="phone" value="{{ old('phone', $customer->phone) }}" type="tel" maxlength="16" required></label>
        <h2>{{ $customer->user_id ? 'Ganti kata sandi (opsional)' : 'Aktifkan akun warga' }}</h2>
        <div class="form-grid">
            <label>Kata sandi<input name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" @required(!$customer->user_id)></label>
            <label>Ulangi kata sandi<input name="password_confirmation" type="password" autocomplete="new-password" @required(!$customer->user_id)></label>
        </div>
        <div class="actions"><button class="button" @disabled(!$customer->exists && $banks->isEmpty())>Simpan nasabah</button><a
                class="button button-secondary" href="{{ route('customers.index') }}">Kembali</a></div>
    </form>
@endsection
