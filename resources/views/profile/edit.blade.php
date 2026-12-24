@extends('layouts.app')
@section('title', 'Profil saya')
@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">AKUN KELURAHAN</span>
            <h1>Profil saya</h1>
        </div>
    </div>
    <form class="panel form-stack form-panel" action="{{ route('profile.update') }}" method="post">
        @csrf
        @method('patch')
        <h2>Informasi akun</h2>
        <label>Nama tampilan
            <input name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name">
        </label>
        <div class="form-grid">
            <label>Username (opsional)
                <input name="username" value="{{ old('username', $user->username) }}" minlength="3" maxlength="50"
                    autocomplete="username" autocapitalize="none" spellcheck="false">
                <small class="muted">Awali dengan huruf. Gunakan 3–50 karakter berupa huruf, angka, - atau _.</small>
            </label>
            <label>Email
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email">
                <small class="muted">Anda bisa masuk dengan email atau username.</small>
            </label>
        </div>
        <h2>Ubah kata sandi</h2>
        <p class="muted">Kosongkan kedua kolom ini jika tetap memakai kata sandi lama.</p>
        <div class="form-grid">
            <label>Kata sandi baru
                <input type="password" name="password" minlength="12" autocomplete="new-password" placeholder="Minimal 12 karakter">
            </label>
            <label>Konfirmasi kata sandi baru
                <input type="password" name="password_confirmation" autocomplete="new-password">
            </label>
        </div>
        <label>Kata sandi saat ini
            <input type="password" name="current_password" required autocomplete="current-password">
            <small class="muted">Wajib diisi untuk menyimpan perubahan profil.</small>
        </label>
        <div class="actions">
            <button class="button" type="submit">Simpan perubahan</button>
            <a class="button button-secondary" href="{{ route('dashboard') }}">Kembali</a>
        </div>
    </form>
@endsection
