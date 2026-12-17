<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Bank Sampah') · Kassi-Kassi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body @auth class="kk-workspace" data-kk-workspace @endauth>
    @auth
        @php
            $workspaceUser = auth()->user();
            $roleLabel = match ($workspaceUser->role) {
                'masyarakat' => 'Nasabah',
                'pengelola' => 'Pengelola',
                'kelurahan' => 'Kelurahan',
                'admin_sistem' => 'Admin sistem',
                default => ucfirst($workspaceUser->role),
            };
            $workspaceMenu = [
                ['Ringkasan', 'dashboard', 'dashboard', 'dashboard'],
                ['Bank sampah', 'banks.index', 'banks.*', 'bank'],
                ['Nasabah', 'customers.index', 'customers.*', 'people'],
                ['Setoran', 'deposits.index', 'deposits.*', 'box'],
                ['Rekap bulanan', 'reports.index', 'reports.*', 'report'],
                ['Buku B · Rekap anorganik', 'book-b.index', 'book-b.*', 'book'],
            ];
            if ($workspaceUser->role === 'pengelola') {
                $workspaceMenu[] = ['Buku D · Tabungan', 'savings.index', 'savings.*', 'wallet'];
            }
            $workspaceMenu[] = ['Penjualan ke Unit', 'sales.index', 'sales.*', 'tag'];
            $workspaceMenu[] = ['Kompos & residu TPA', 'processing.index', 'processing.*', 'leaf'];
            if ($workspaceUser->isResident()) {
                $workspaceMenu = [
                    ['Ringkasan', 'dashboard', 'dashboard', 'dashboard'],
                    ['Setoran saya', 'deposits.index', 'deposits.*', 'box'],
                    ['Tabungan saya', 'savings.index', 'savings.*', 'wallet'],
                    ['Laporan saya', 'reports.index', 'reports.*', 'report'],
                ];
            }
        @endphp

        <a class="portal-skip" href="#main-content">Lewati ke isi halaman</a>
        <aside class="sidebar portal-sidebar">
            <div class="portal-sidebar-header">
                <a class="brand portal-brand" href="{{ route('dashboard') }}">
                    <span class="brand-icon" aria-hidden="true">♻</span>
                    <span>KASSI-KASSI<small>BANK SAMPAH</small></span>
                </a>
                <button class="portal-menu-toggle" type="button" aria-controls="portal-nav" data-portal-menu
                    hidden>
                    <x-workspace-icon name="menu" /> <span>Menu</span>
                </button>
            </div>

            <nav class="portal-nav" id="portal-nav" aria-label="Navigasi ruang kelola">
                <p class="sidebar-label">{{ $workspaceUser->isResident() ? 'Ruang warga' : 'Ruang kelola' }}</p>
                @foreach ($workspaceMenu as [$label, $routeName, $pattern, $icon])
                    <a href="{{ route($routeName) }}"
                        @if (request()->routeIs($pattern)) class="active" aria-current="page" @endif>
                        <x-workspace-icon :name="$icon" /> <span>{{ $label }}</span>
                    </a>
                @endforeach

                @can('manage-catalog')
                    <p class="sidebar-label">Katalog</p>
                    <a href="{{ route('waste-types.index') }}"
                        @if (request()->routeIs('waste-types.*')) class="active" aria-current="page" @endif>
                        <x-workspace-icon name="leaf" /> <span>Jenis sampah</span>
                    </a>
                    <a href="{{ route('prices.index') }}"
                        @if (request()->routeIs('prices.*')) class="active" aria-current="page" @endif>
                        <x-workspace-icon name="tag" /> <span>Periode harga</span>
                    </a>
                @endcan
                @can('manage-master')
                    <p class="sidebar-label">Pengaturan</p>
                    <a href="{{ route('managers.index') }}"
                        @if (request()->routeIs('managers.*')) class="active" aria-current="page" @endif>
                        <x-workspace-icon name="people" /> <span>Pengelola & penugasan</span>
                    </a>
                @endcan
            </nav>
            <a class="portal-public-link" href="{{ route('home') }}">Halaman publik <x-workspace-icon
                    name="arrow" /></a>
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
                <a class="brand-text" href="{{ route('home') }}">♻ Kassi-Kassi</a>
            @endauth
        </header>

        <main id="main-content" tabindex="-1">
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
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
