@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
    <style>
        .guest-workspace:has(.login-page) {
            --login-ink: #392c20;
            --login-green: #58843d;
            --login-line: #e8dfd2;
            --login-link: #a55b08;
            color: var(--login-ink);
        }

        .guest-workspace:has(.login-page) .topbar {
            min-height: 78px;
            padding: 18px max(5.8%, (100% - 1190px) / 2);
            background: #fff;
            border-color: var(--login-line);
            font-size: 15px;
            font-weight: 600;
        }

        .guest-workspace:has(.login-page) .topbar .muted {
            color: inherit;
        }

        .guest-workspace:has(.login-page) .topbar > span::before {
            content: '♻';
            display: inline-block;
            margin-right: 12px;
            color: #7da95c;
            font-size: 32px;
            line-height: 1;
            vertical-align: middle;
        }

        .guest-workspace:has(.login-page) .brand-text {
            display: inline-block;
            color: #40672b;
            font-size: 16px;
            font-weight: 700;
        }

        .guest-workspace:has(.login-page) .brand-text::first-letter {
            padding: 4px 6px;
            border-radius: 50%;
            background: #40672b;
            color: white;
            font-size: 19px;
        }

        .guest-workspace:has(.login-page) .brand-text::after {
            content: 'Makassar';
            display: inline-block;
            margin-left: 12px;
            padding: 2px 8px;
            border: 1px solid var(--login-line);
            border-radius: 20px;
            background: #f8f5eb;
            color: #795a2b;
            font-size: 11px;
            font-weight: 500;
            vertical-align: middle;
        }

        .guest-workspace:has(.login-page) main {
            width: min(84.3%, 1132px);
            padding: 0;
        }

        .guest-workspace:has(.login-page) footer {
            display: none;
        }

        .login-page {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(380px, 42.5%);
            grid-template-areas: 'intro form' 'art form';
            align-content: center;
            align-items: center;
            column-gap: 6%;
            min-height: calc(100svh - 78px);
            padding: 48px 0;
        }

        .login-intro {
            grid-area: intro;
        }

        .login-page .eyebrow {
            color: var(--login-green);
            font-size: 11px;
            font-weight: 650;
            letter-spacing: .8px;
        }

        .login-intro .eyebrow {
            color: #b66a11;
        }

        .login-intro h1 {
            margin: 16px 0;
            font-size: clamp(32px, 3.42vw, 46px);
            line-height: 1.18;
            letter-spacing: -.9px;
            font-weight: 700;
        }

        .login-intro h1 span {
            display: block;
            color: var(--login-green);
        }

        .login-intro p {
            max-width: 470px;
            font-size: 15px;
        }

        .login-area {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 26px;
            padding: 6px 12px;
            border-radius: 24px;
            background: #f6f3e8;
            color: #40672b;
            font-size: 13px;
            font-weight: 600;
        }

        .login-art {
            grid-area: art;
            width: min(100%, 464px);
            aspect-ratio: 1.9;
            object-fit: cover;
            margin: 12px 0 0 -26px;
        }

        .login-card {
            grid-area: form;
            padding: 34px 33px 32px;
            border: 1px solid var(--login-line);
            border-radius: 14px;
            background: white;
            box-shadow: 0 14px 24px -9px #392c2026, 0 3px 6px #392c200a;
            font-size: 13px;
        }

        .login-card h2 {
            margin: 10px 0;
            font-size: 23px;
            font-weight: 700;
        }

        .login-card p {
            color: #645749;
        }

        .login-card form {
            display: grid;
            gap: 18px;
            margin-top: 27px;
        }

        .login-card label {
            display: block;
            font-size: inherit;
            font-weight: 600;
            color: inherit;
        }

        .login-field {
            position: relative;
            margin-top: 5px;
        }

        .login-field input {
            min-height: 40px;
            padding: 8px 12px 8px 35px;
            border-color: var(--login-line);
            border-radius: 7px;
            color: inherit;
            box-shadow: 0 1px 3px #392c200a;
        }

        .login-field input:focus {
            border-color: var(--login-green);
            outline-offset: 1px;
        }

        .login-field input::placeholder {
            color: #706b65;
        }

        .login-field svg {
            width: 17px;
            height: 17px;
            color: #696863;
        }

        .login-field > svg {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
        }

        .login-password-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .login-password input {
            padding-right: 42px;
        }

        .login-password button {
            position: absolute;
            inset: 0 0 0 auto;
            width: 40px;
            display: grid;
            place-items: center;
        }

        .login-password button[aria-pressed="true"] svg {
            color: var(--login-green);
        }

        .login-card a, .login-help {
            color: var(--login-link);
            font-weight: 600;
        }

        .login-card a:hover, .login-help:hover {
            text-decoration: underline;
        }

        .login-card .button {
            background: var(--login-green);
            font-size: 13px;
            min-height: 40px;
            padding: 8px;
        }

        .login-card .button:hover {
            background: #40672b;
        }

        .login-register {
            text-align: center;
            margin-top: 18px;
        }

        .login-card dialog {
            margin: auto;
            width: min(390px, 90%);
            padding: 24px;
            border-radius: 14px;
            color: inherit;
        }

        .login-card dialog::backdrop {
            background: #271e164d;
        }

        .login-card dialog .button {
            margin-top: 18px;
        }

        @media (max-width: 960px) {
            .guest-workspace:has(.login-page) main {
                width: 90%;
            }

            .login-page {
                column-gap: 4%;
            }

            .login-card {
                padding: 26px 22px;
            }

            .login-intro h1 {
                font-size: 30px;
            }
        }

        @media (max-width: 800px) {
            .guest-workspace:has(.login-page) .topbar {
                min-height: 64px;
                padding: 12px 5%;
                gap: 10px;
                font-size: 13px;
            }

            .guest-workspace:has(.login-page) .brand-text {
                font-size: 14px;
            }

            .guest-workspace:has(.login-page) .brand-text::after {
                display: none;
            }

            .login-page {
                max-width: 482px;
                margin: auto;
                grid-template-columns: minmax(0, 1fr);
                grid-template-areas: 'intro' 'form' 'art';
                gap: 24px;
                padding: 30px 0;
            }

            .login-intro h1 {
                margin: 10px 0;
                font-size: clamp(25px, 7vw, 36px);
            }

            .login-intro p {
                font-size: 14px;
            }

            .login-area {
                margin-top: 14px;
            }

            .login-art {
                width: min(100%, 320px);
                margin: auto;
            }

            .login-field input {
                font-size: 16px;
            }

            .login-field input::placeholder {
                font-size: 11px;
            }
        }
    </style>

    <div class="login-page">
        <div class="login-intro">
            <h1>Kelola sampah. <span>Tumbuhkan perubahan.</span></h1>
            <p>Warga dapat melihat setoran dan saldo di setiap bank sampah. Daftar langsung di satu titik bank sampah Kelurahan Kassi-Kassi.</p>
            <span class="login-area"><span aria-hidden="true">🌱</span> 14 RW Terintegrasi · Rappocini</span>
        </div>

        <img class="login-art" src="{{ asset('images/login.png') }}" width="1152" height="864"
            alt="Tiga tempat sampah berwarna hijau, kuning, dan biru">

        <section class="login-card" aria-labelledby="login-title">
            <span class="eyebrow">KASSI-KASSI · PORTAL WARGA &amp; PETUGAS</span>
            <h2 id="login-title">Masuk ke akun Anda</h2>
            <p>Gunakan nomor HP terdaftar untuk warga atau email untuk petugas.</p>

            <form action="{{ route('login.store') }}" method="post">
                @csrf
                <div>
                    <label for="login-email">Nomor HP atau email</label>
                    <div class="login-field">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 3h3l2 5-2 2a14 14 0 0 0 6 6l2-2 5 2v3a2 2 0 0 1-2 2A18 18 0 0 1 3 5a2 2 0 0 1 2-2Z"/>
                        </svg>
                        <input id="login-email" type="text" name="email" value="{{ old('email') }}" required
                            autocomplete="username" placeholder="Contoh: 08123456789 atau email@kassikassi.id" autofocus>
                    </div>
                </div>
                <div>
                    <div class="login-password-label">
                        <label for="login-password">Kata sandi</label>
                        <button class="login-help" type="button" aria-haspopup="dialog"
                            onclick="document.getElementById('login-help').showModal()">Lupa kata sandi?</button>
                    </div>
                    <div class="login-field login-password">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <rect x="4" y="10" width="16" height="11" rx="2"/>
                            <path d="M7 10V7a5 5 0 0 1 10 0v3M12 14v3"/>
                        </svg>
                        <input id="login-password" type="password" name="password" required
                            autocomplete="current-password" placeholder="••••••••">
                        <button type="button" id="login-visibility" aria-label="Tampilkan kata sandi"
                            aria-controls="login-password" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M2 12q10-15 20 0-10 15-20 0Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <button class="button" type="submit">Masuk →</button>
            </form>
            <p class="login-register">Belum punya akun? <a href="{{ route('home') }}#nasabah">Daftar sebagai Warga Baru</a></p>

            <dialog id="login-help" aria-labelledby="login-help-title">
                <h2 id="login-help-title">Lupa kata sandi?</h2>
                <p>Warga dapat menghubungi pengelola bank sampah tempat mendaftar. Petugas dapat menghubungi Kelurahan Kassi-Kassi.</p>
                <button type="button" class="button" onclick="this.closest('dialog').close()">Tutup</button>
            </dialog>
        </section>
    </div>

    <script>
        const password = document.getElementById('login-password');
        const visibility = document.getElementById('login-visibility');
        visibility.addEventListener('click', () => {
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            visibility.setAttribute('aria-pressed', String(show));
        });
    </script>
@endsection
