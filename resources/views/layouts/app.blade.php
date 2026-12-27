<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Bank Sampah') · Kassi-Kassi</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/kassi-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body @auth class="kk-workspace" data-kk-workspace
    @unless (auth()->user()->isResident())
        data-kk-staff style="--portal-mascot: url('{{ asset('images/maskot kassi kassi.png') }}')"
    @endunless
    @endauth>
    @auth
        @php
            $workspaceUser = auth()->user();
            $roleLabel = match ($workspaceUser->role) {
                'masyarakat' => 'Nasabah',
                'pengelola' => 'Pengelola',
                'kelurahan' => 'Kelurahan',
                default => ucfirst($workspaceUser->role),
            };
            if ($workspaceUser->isResident()) {
                $menuGroups = ['Ruang warga' => [
                    ['Ringkasan', 'dashboard', 'dashboard', 'dashboard'],
                    ['Setoran saya', 'deposits.index', 'deposits.*', 'box'],
                    ['Tabungan saya', 'savings.index', 'savings.*', 'wallet'],
                    ['Laporan saya', 'reports.index', 'reports.*', 'report'],
                ]];
            } else {
                $isManager = $workspaceUser->role === 'pengelola';
                $mainMenu = [
                    ['Ringkasan', 'dashboard', 'dashboard', 'dashboard'],
                    ['Setoran', 'deposits.index', 'deposits.*', 'box'],
                ];
                if ($isManager) {
                    $mainMenu[] = ['Buku tabungan', 'savings.index', 'savings.*', 'wallet'];
                }
                $mainMenu[] = ['Buku rekap anorganik', 'book-b.index', 'book-b.*', 'book'];
                $menuGroups = [
                    'Menu utama' => $mainMenu,
                    'Rekap dan residu' => [
                        ['Rekap bulanan', 'reports.index', 'reports.*', 'report'],
                        ['Residu ke TPA', 'processing.index', 'processing.*', 'truck'],
                    ],
                    'Data bank' => [
                        [$isManager ? 'Profil bank' : 'Bank sampah', 'banks.index', 'banks.*', 'bank'],
                        ['Nasabah', 'customers.index', 'customers.*', 'people'],
                    ],
                ];
                if ($workspaceUser->can('manage-master')) {
                    $menuGroups['Pengaturan'] = [
                        ['Pengelola & penugasan', 'managers.index', 'managers.*', 'manager'],
                        ['Profil saya', 'profile.edit', 'profile.*', 'manager'],
                    ];
                }
            }
        @endphp

        <a class="portal-skip" href="#main-content">Lewati ke isi halaman</a>
        <aside class="sidebar portal-sidebar">
            <div class="portal-sidebar-header">
                <a class="brand portal-brand" href="{{ route('dashboard') }}" aria-label="Bank Sampah Kassi-Kassi">
                    <span class="brand-icon" aria-hidden="true"><img class="kk-logo-image" src="{{ asset('images/kassi-logo.png') }}" width="44" height="44" alt=""></span>
                    <span>KASSI-KASSI<small>BANK SAMPAH</small></span>
                </a>
                <button class="portal-sidebar-toggle" type="button" data-sidebar-toggle aria-controls="portal-nav"
                    aria-label="Ciutkan sidebar" aria-expanded="true" title="Ciutkan sidebar" hidden>
                    <x-workspace-icon name="previous" />
                </button>
                <button class="portal-menu-toggle" type="button" aria-controls="portal-nav" data-portal-menu
                    hidden>
                    <x-workspace-icon name="menu" /> <span>Menu</span>
                </button>
            </div>

            <nav class="portal-nav" id="portal-nav" aria-label="Navigasi utama">
                @foreach ($menuGroups as $group => $links)
                    <div class="portal-nav-group" role="group" aria-label="{{ $group }}">
                        <p class="sidebar-label" aria-hidden="true">{{ $group }}</p>
                        @foreach ($links as [$label, $routeName, $pattern, $icon])
                            <a href="{{ route($routeName) }}" aria-label="{{ $label }}"
                                @if (request()->routeIs($pattern)) class="active" aria-current="page" @endif>
                                <x-workspace-icon :name="$icon" /> <span>{{ $label }}</span>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </nav>
            @unless ($workspaceUser->isResident())
                <div class="portal-mascot" aria-hidden="true">Kassi-Kassi 🌱</div>
            @endunless
        </aside>
    @endauth

    <div class="@auth workspace portal-workspace @else guest-workspace @endauth">
        <header class="topbar">
            @auth
                <div class="portal-breadcrumb">
                    <span>{{ $workspaceUser->isResident() ? 'Ruang warga' : 'Ruang kelola' }}</span>
                    <x-workspace-icon name="next" />
                    <strong>@yield('title', 'Bank Sampah')</strong>
                </div>
                <div class="user-info portal-profile">
                    <span class="portal-avatar"
                        aria-hidden="true">{{ Illuminate\Support\Str::upper(Illuminate\Support\Str::substr($workspaceUser->name, 0, 1)) }}</span>
                    <div><strong>{{ $workspaceUser->name }}</strong><small>{{ $roleLabel }}</small></div>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="button button-quiet portal-logout"><x-workspace-icon name="logout" />
                            Keluar</button>
                    </form>
                </div>
            @else
                <span>Kelurahan Kassi-Kassi <span class="muted">/ Pengelolaan Sampah</span></span>
                <a class="brand-text" href="{{ route('home') }}"><img class="kk-logo-image" src="{{ asset('images/kassi-logo.png') }}" width="36" height="36" alt=""> Kassi-Kassi</a>
            @endauth
        </header>

        <main id="main-content" tabindex="-1">
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if (request()->routeIs('login') && $errors->any())
                <dialog id="login-alert" aria-labelledby="login-alert-title" aria-describedby="login-alert-message">
                    <h2 id="login-alert-title">{{ $errors->has('inactive_resident') ? 'Akun Anda sudah tidak aktif.' : 'Periksa kembali isian berikut.' }}</h2>
                    <div id="login-alert-message">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                    <form method="dialog"><button class="button" autofocus>Mengerti</button></form>
                </dialog>
                <script>document.getElementById('login-alert').showModal()</script>
            @elseif ($errors->any())
                <div class="alert alert-error" role="alert">
                    <strong>Periksa kembali isian berikut.</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>
        <footer>Bank Sampah Kassi-Kassi <span>Kelurahan Kassi-Kassi · Makassar</span></footer>
    </div>
</body>

</html>
