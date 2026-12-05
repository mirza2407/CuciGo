@php
    $user = auth()->user();
    $isOwner = $user->role === 'owner';
    $navigation = $isOwner ? [
        ['owner.dashboard', 'Dasbord', 'layout-dashboard', ['owner.dashboard']],
        ['owner.orders.index', 'Data Order', 'list-checks', ['owner.orders.*']],
        ['owner.reports.index', 'Laporan', 'chart-no-axes-combined', ['owner.reports.*']],
        ['owner.services.index', 'Tarif Layanan', 'tags', ['owner.services.*']],
        ['owner.admins.index', 'Kelola Admin', 'shield-check', ['owner.admins.*']],
    ] : [
        ['admin.dashboard', 'Dasbord', 'layout-dashboard', ['admin.dashboard']],
        ['admin.orders.create', 'Order Baru', 'circle-plus', ['admin.orders.create']],
        ['admin.orders.index', 'Order Aktif', 'list-checks', ['admin.orders.index', 'admin.orders.show']],
        ['admin.customers.index', 'Data Pelanggan', 'users', ['admin.customers.*']],
        ['admin.history', 'Riwayat Order', 'history', ['admin.history']],
        ['admin.notifications.index', 'Notifikasi WhatsApp', 'bell', ['admin.notifications.*']],
    ];
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dasbord') · CuciGo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body x-data="navigation">
    <a class="skip-link" href="#main-content">Ke konten utama</a>
    <aside class="app-sidebar no-print">@include('layouts.sidebar')</aside>
    <dialog id="navigation-drawer" class="sidebar-drawer no-print" x-ref="drawer" aria-label="Menu utama"
        @click="if ($event.target === $el) $el.close()" @close="drawerClosed">
        <button type="button" aria-label="Tutup menu" class="button icon-only close-drawer" @click="$refs.drawer.close()" autofocus>
            <x-icon name="x" />
        </button>
        @include('layouts.sidebar')
    </dialog>
    <div class="app-layout">
        <header class="app-header no-print">
            <div class="app-header-inner">
                <button type="button" class="button secondary icon-only open-drawer" aria-label="Buka menu"
                    aria-controls="navigation-drawer" aria-haspopup="dialog" :aria-expanded="open.toString()" x-ref="opener" @click="showDrawer">
                    <x-icon name="menu" />
                </button>
                <p class="breadcrumb"><span class="role muted">{{ $isOwner ? 'Pemilik' : 'Admin' }} / </span>@yield('title', 'Dasbord')</p>
                @unless($isOwner)
                    <a href="{{ route('admin.scan') }}" class="button secondary small header-scan"><x-icon name="scan-line" /> Scan QR</a>
                @endunless
                <div class="profile" title="{{ $user->name }}">
                    <span class="profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($user->name), 0, 1)) }}</span>
                    <span class="profile-name">{{ $user->name }}</span>
                </div>
            </div>
        </header>
        <main id="main-content" tabindex="-1" class="app-content {{ $isOwner ? '' : 'has-mobile-actions' }}">
            <x-flash />
            @yield('content')
        </main>
    </div>
    @unless($isOwner)
        <nav class="mobile-actions no-print" aria-label="Aksi cepat">
            <a href="{{ route('admin.orders.create') }}" class="button secondary"><x-icon name="circle-plus" /> Order Baru</a>
            <a href="{{ route('admin.scan') }}" class="button primary"><x-icon name="scan-line" /> Scan QR</a>
        </nav>
    @endunless
</body>
</html>
