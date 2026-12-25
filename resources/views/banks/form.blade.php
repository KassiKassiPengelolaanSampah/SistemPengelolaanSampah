@extends('layouts.app')
@section('title', 'Data bank')
@section('content')
    <div class="page-heading">
        <h1>{{ $bank->exists ? 'Ubah bank sampah' : 'Tambah bank sampah' }}</h1>
        @if ($bank->exists)
            <div class="actions">
                <a class="button button-secondary" href="{{ route('banks.index') }}">Kembali</a>
            </div>
        @endif
    </div>
    <form class="panel form-panel bank-editor" method="post" enctype="multipart/form-data" data-bank-photo-form
        action="{{ $bank->exists ? route('banks.update', $bank) : route('banks.store') }}">
        @csrf
        @if ($bank->exists)
            @method('put')
        @endif

        <div class="form-stack">
            <label>Kode bank
                @if ($bank->exists)
                    <input name="code" value="{{ old('code', $bank->code) }}" maxlength="50" required>
                @else
                    <input value="{{ $nextCode }}" readonly aria-describedby="bank-code-help">
                    <small id="bank-code-help" class="muted">Kode ditentukan otomatis saat bank disimpan.</small>
                @endif
            </label>
            <label>Nama bank<input name="name" value="{{ old('name', $bank->name) }}" maxlength="255" required></label>
            <div class="form-grid">
                <label>RW <input name="rw" value="{{ old('rw', $bank->rw) }}" maxlength="10"></label>
                <label>Nomor telepon <input type="tel" name="no_telepon" value="{{ old('no_telepon', $bank->no_telepon) }}" maxlength="25"></label>
            </div>
            <label>Alamat
                <textarea name="address" required maxlength="2000">{{ old('address', $bank->address) }}</textarea>
            </label>
        </div>

        <div class="bank-editor-photo">
            <h2>Foto bank sampah</h2>
            @include('partials.bank-photo', ['preview' => true])
            <label for="bank-photo-input">{{ $bank->photo_path ? 'Ganti foto' : 'Pilih foto (opsional)' }}
                <input type="file" id="bank-photo-input" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="bank-photo-help">
            </label>
            <small class="muted" id="bank-photo-help">JPG, PNG, atau WebP hingga 2 MB.</small>
            @if ($bank->photo_path)
                <label class="sorted-confirm">
                    <input type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo'))> Hapus foto saat disimpan
                </label>
            @endif
        </div>

        @if ($bank->exists && auth()->user()->role === 'pengelola')
            <section class="form-stack bank-account-editor">
                <h2>Akun bank</h2>
                <p class="muted">Isi kata sandi saat ini hanya jika ingin mengubah email atau kata sandi akun yang sedang digunakan.</p>
                <label>Email masuk
                    <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}"
                        autocomplete="username" maxlength="255" required>
                </label>
                <label>Kata sandi saat ini
                    <input type="password" name="current_password" autocomplete="current-password">
                </label>
                <p class="muted">Kosongkan kedua kolom berikut jika kata sandi tetap sama.</p>
                <div class="form-grid">
                    <label>Kata sandi baru
                        <input type="password" name="password" autocomplete="new-password" minlength="12" placeholder="Minimal 12 karakter">
                    </label>
                    <label>Konfirmasi kata sandi baru
                        <input type="password" name="password_confirmation" autocomplete="new-password">
                    </label>
                </div>
            </section>
        @endif

        <div class="actions bank-editor-actions">
            <button class="button" type="submit">{{ $bank->exists ? 'Simpan perubahan' : 'Simpan bank' }}</button>
            @unless ($bank->exists)
                <a class="button button-secondary" href="{{ route('banks.index') }}">Kembali</a>
            @endunless
        </div>
    </form>
@endsection
