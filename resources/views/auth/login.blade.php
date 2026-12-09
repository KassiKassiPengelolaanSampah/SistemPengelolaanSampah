@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
    <div class="login-grid">
        <div><span class="eyebrow">SELAMAT DATANG KEMBALI</span>
            <h1>Kelola sampah.<br><span>Tumbuhkan perubahan.</span></h1>
            <p class="lead">Masuk sebagai pengelola bank sampah atau petugas Kelurahan Kassi-Kassi.</p>
        </div>
        <section class="panel login-panel"><span class="eyebrow">RUANG KELOLA</span>
            <h2>Masuk ke akun Anda</h2>
            <p class="muted">Gunakan akun yang telah didaftarkan oleh Kelurahan.</p>
            <form action="{{ route('login.store') }}" method="post" class="form-stack">@csrf<label>Email<input
                        type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                        autofocus></label><label>Kata sandi<input type="password" name="password" required
                        autocomplete="current-password"></label><button class="button">Masuk →</button></form>
        </section>
    </div>
@endsection
