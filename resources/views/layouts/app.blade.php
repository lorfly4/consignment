<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#123f35">
    <meta name="description" content="Kelola konsinyasi, stok, penjualan, dan settlement dalam satu tempat.">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('images/titipin-mark.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <title>@yield('title', 'Dashboard') · Titipin</title>
</head>
<body data-user-id="{{ auth()->id() }}">
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('dashboard') }}">
            <img src="{{ asset('images/titipin-mark.svg') }}" alt="" width="42" height="42">
            <span class="brand-copy"><strong>titipin</strong><small>CONSIGNMENT OS</small></span>
        </a>
        <div class="workspace-label">WORKSPACE</div>
        <div class="workspace-switch"><span class="workspace-icon">T</span><span><b>Toko Nusantara</b><small>Operasional utama</small></span><span class="chevron">⌄</span></div>
        <nav class="navigation" aria-label="Navigasi utama">
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"><span class="nav-icon">⌂</span>Dashboard</a>
            <div class="nav-caption">OPERASIONAL</div>
            <a href="{{ route('inventory.index') }}" class="nav-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}"><span class="nav-icon">▦</span>Persediaan</a>
            @if(in_array(auth()->user()->role, ['admin','gudang','manager']))
                <a href="{{ route('opnames.index') }}" class="nav-link {{ request()->routeIs('opnames.*') ? 'active' : '' }}"><span class="nav-icon">▣</span>Stock opname</a>
            @endif
            @if(in_array(auth()->user()->role, ['admin','purchasing','gudang','manager']))
                <a href="{{ route('receipts.index') }}" class="nav-link {{ request()->routeIs('receipts.*') ? 'active' : '' }}"><span class="nav-icon">⇩</span>Penerimaan</a>
            @endif
            @if(in_array(auth()->user()->role, ['admin','kasir']))
                <a href="{{ route('sales.index') }}" class="nav-link {{ request()->routeIs('sales.*') ? 'active' : '' }}"><span class="nav-icon">▤</span>Penjualan</a>
            @endif
            @if(in_array(auth()->user()->role, ['admin','gudang','kasir','manager']))
                <a href="{{ route('returns.index') }}" class="nav-link {{ request()->routeIs('returns.*') ? 'active' : '' }}"><span class="nav-icon">↶</span>Retur</a>
            @endif
            @if(in_array(auth()->user()->role, ['admin','finance','manager']))
                <a href="{{ route('settlements.index') }}" class="nav-link {{ request()->routeIs('settlements.*') || request()->routeIs('payments.*') ? 'active' : '' }}"><span class="nav-icon">◈</span>Settlement</a>
            @endif
            <div class="nav-caption">DATA & ANALISIS</div>
            @if(in_array(auth()->user()->role, ['admin','purchasing']))
                <a href="{{ route('suppliers.index') }}" class="nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}"><span class="nav-icon">♧</span>Supplier</a>
                <a href="{{ route('products.index') }}" class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}"><span class="nav-icon">◇</span>Barang</a>
            @endif
            @if(auth()->user()->role === 'admin')
                <a href="{{ route('locations.index') }}" class="nav-link {{ request()->routeIs('locations.*') ? 'active' : '' }}"><span class="nav-icon">⌖</span>Lokasi</a>
                <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}"><span class="nav-icon">♙</span>Pengguna</a>
            @endif
            <a href="{{ route('inventory.movements') }}" class="nav-link {{ request()->routeIs('inventory.movements') ? 'active' : '' }}"><span class="nav-icon">↗</span>Mutasi stok</a>
            <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}"><span class="nav-icon">▥</span>Laporan</a>
        </nav>
        <div class="sidebar-bottom">
            <div class="help-card"><span class="help-badge">✦</span><b>Butuh bantuan?</b><p>Tim kami siap membantu operasionalmu.</p><a href="mailto:bantuan@titipin.local">Hubungi support <span>↗</span></a></div>
            <div class="profile">
                <div class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div class="profile-copy"><b>{{ auth()->user()->name }}</b><small>{{ ucfirst(auth()->user()->role) }}</small></div>
                <form method="POST" action="{{ route('logout') }}" class="logout-form" data-clear-local>
                    @csrf
                    <button class="icon-button" title="Keluar" aria-label="Keluar">⇥</button>
                </form>
            </div>
        </div>
    </aside>
    <main class="main-content">
        <header class="topbar">
            <button type="button" class="menu-toggle" id="menuToggle" aria-label="Buka navigasi">☰</button>
            <div class="breadcrumbs">Workspace <span>/</span> <b>@yield('crumb', 'Dashboard')</b></div>
            <div class="topbar-right">
                <div class="connection-pill" id="connectionStatus"><span class="connection-dot"></span><span id="connectionText">Memeriksa koneksi</span></div>
                <button class="button button-soft button-small" type="button" data-install-pwa hidden>↓ Pasang aplikasi</button>
                <button class="icon-button notification-button" type="button" aria-label="Notifikasi">♧<i></i></button>
                <div class="topbar-date">{{ now()->translatedFormat('l, d M Y') }}</div>
            </div>
        </header>
        <div class="page-content">
            @if(session('success'))<div class="alert alert-success" role="status"><span>✓</span>{{ session('success') }}<button type="button" aria-label="Tutup" data-dismiss-alert>×</button></div>@endif
            @if($errors->any())<div class="alert alert-error" role="alert"><span>!</span><div><b>Periksa kembali data yang dimasukkan.</b><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div><button type="button" aria-label="Tutup" data-dismiss-alert>×</button></div>@endif
            @yield('content')
        </div>
    </main>
</div>
<div class="mobile-backdrop" id="mobileBackdrop"></div>
<div class="toast-region" id="toastRegion" aria-live="polite"></div>
<script src="{{ asset('js/app.js') }}" defer></script>
@stack('scripts')
</body>
</html>
