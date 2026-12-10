<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Bank Sampah') · Kassi-Kassi</title>@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    @auth
        <aside class="sidebar"><a class="brand" href="{{ route('dashboard') }}"><span
                    class="brand-icon">♻</span><span>Kassi-Kassi<small>BANK SAMPAH</small></span></a>
            <div class="sidebar-label">RUANG KELOLA</div>
            <nav aria-label="Navigasi utama">
                @foreach (['dashboard' => ['dashboard', 'Ringkasan'], 'banks.*' => ['banks.index', 'Bank sampah'], 'customers.*' => ['customers.index', 'Nasabah'], 'deposits.*' => ['deposits.index', 'Setoran'], 'reports.*' => ['reports.index', 'Rekap bulanan']] as $pattern => [$route, $label])
                    <a class="{{ request()->routeIs($pattern) ? 'active' : '' }}"
                        href="{{ route($route) }}">{{ $label }}</a>
                @endforeach
                <a href="{{ route('book-b.index') }}">Buku B · Rekap anorganik</a>
                @if (auth()->user()->role === 'pengelola')
                    <a href="{{ route('savings.index') }}">Buku D · Tabungan</a>
                @endif
                <a href="{{ route('sales.index') }}">Penjualan ke Unit</a>
                <a href="{{ route('transports.index') }}">Pengangkutan</a>
                @can('manage-catalog')
                    <a href="{{ route('waste-types.index') }}">Jenis sampah</a><a
                        href="{{ route('prices.index') }}">Periode harga</a>
                @endcan
                @can('manage-master')
                    <div class="sidebar-label">PENGATURAN</div><a href="{{ route('managers.index') }}">Pengelola &
                        penugasan</a>
                @endcan
            </nav>
            <div class="sidebar-bottom">● Satu kelurahan, satu langkah hijau.<small>Abdimas · Kelurahan
                    Kassi-Kassi</small></div>
        </aside>
    @endauth
    <div class="@auth workspace @else guest-workspace @endauth">
        <header class="topbar"><span>Kelurahan Kassi-Kassi <span class="muted">/ Pengelolaan
                    Sampah</span></span>
            @auth<div class="user-info">
                    <span><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }}</small></span>
                    <form method="post" action="{{ route('logout') }}">@csrf<button
                            class="button button-quiet">Keluar</button></form>
                </div>
        @else<a class="brand-text" href="{{ route('home') }}">♻ Kassi-Kassi</a>@endauth
    </header>
    <main id="main-content">
        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error" role="alert"><strong>Periksa kembali isian berikut.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
    <footer>Bank Sampah Kassi-Kassi <span>Lebih terpilah. Lebih bernilai.</span></footer>
</div>
</body>

</html>
