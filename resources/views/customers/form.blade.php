@extends('layouts.app')
@section('title', 'Data nasabah')
@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">NASABAH BANK SAMPAH</span>
            <h1>{{ $customer->exists ? 'Ubah data nasabah' : 'Daftarkan nasabah' }}</h1>
        </div>
    </div>
    <form class="panel form-stack form-panel" method="post"
        action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}">@csrf
        @if ($customer->exists)
            @method('put')
        @endif
        @if ($customer->exists)
            <div class="notice">Bank terdaftar: {{ $customer->bank->name }}. Perpindahan dan setoran lintas bank
            menunggu validasi.</div>@else<label>Bank terdaftar<select name="bank_id" required>
                    <option value="">Pilih bank</option>
                    @foreach ($banks as $bank)
                        <option value="{{ $bank->id }}" @selected(old('bank_id') == $bank->id)>{{ $bank->name }}
                        </option>
                    @endforeach
                </select></label>
        @endif
        <label>Nomor induk <input name="no_induk" value="{{ old('no_induk', $customer->no_induk) }}" maxlength="50"
                placeholder="Diisi otomatis jika kosong"></label>
        <label>Jumlah anggota KK <input type="number" name="jumlah_anggota_kk"
                value="{{ old('jumlah_anggota_kk', $customer->jumlah_anggota_kk ?? 1) }}" min="1"
                max="1000"></label>
        <label>Nama nasabah<input name="name" value="{{ old('name', $customer->name) }}" maxlength="255"
                required></label><label>Alamat
            <textarea name="address" required maxlength="2000">{{ old('address', $customer->address) }}</textarea>
        </label>
        <div class="form-grid"><label>RT<input name="rt" value="{{ old('rt', $customer->rt) }}"
                    inputmode="numeric" pattern="[0-9]{1,3}" maxlength="3"></label><label>RW<input name="rw"
                    value="{{ old('rw', $customer->rw) }}" inputmode="numeric" pattern="[0-9]{1,3}"
                    maxlength="3"></label></div>
        <label>Nomor telepon (opsional)<input name="phone" value="{{ old('phone', $customer->phone) }}"
                maxlength="25" type="tel"></label>
        <div class="actions"><button class="button" @disabled(!$customer->exists && $banks->isEmpty())>Simpan nasabah</button><a
                class="button button-secondary" href="{{ route('customers.index') }}">Kembali</a></div>
    </form>
@endsection
