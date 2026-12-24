@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
    <div class="login-grid">
        <div><span class="eyebrow">SELAMAT DATANG KEMBALI</span>
            <h1>Kelola sampah.<br><span>Tumbuhkan perubahan.</span></h1>
            <p class="lead">Warga dapat melihat setoran dan saldo di setiap bank. Daftar langsung di satu titik bank sampah.</p>
        </div>
        <section class="panel login-panel"><span class="eyebrow">KASSI-KASSI</span>
            <h2>Masuk ke akun Anda</h2>
            <p class="muted">Warga masuk dengan nomor HP dan petugas dengan email. Kelurahan juga bisa memakai username.</p>
            <form action="{{ route('login.store') }}" method="post" class="form-stack">@csrf<label>Nomor HP, email, atau username<input
                        type="text" name="email" value="{{ old('email') }}" required autocomplete="username"
                        autofocus></label><label>Kata sandi<input type="password" name="password" required
                        autocomplete="current-password"></label><button class="button">Masuk →</button></form>
        </section>
    </div>
@endsection
