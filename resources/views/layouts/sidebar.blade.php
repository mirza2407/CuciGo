<div class="sidebar-content">
    <div class="sidebar-brand">
        <x-brand />
        <p>{{ $isOwner ? 'Pemilik' : 'Operasional' }}</p>
    </div>
    <nav class="sidebar-nav" aria-label="Menu utama">
        @foreach ($navigation as [$routeName, $label, $icon, $activeRoutes])
            <a href="{{ route($routeName) }}" class="sidebar-link" @if (request()->routeIs(...$activeRoutes)) aria-current="page" @endif>
                <x-icon :name="$icon" /> {{ $label }}
            </a>
        @endforeach
    </nav>
    <form method="post" action="{{ route('logout') }}">
        @csrf
        <button class="sidebar-link"><x-icon name="log-out" /> Keluar</button>
    </form>
</div>
