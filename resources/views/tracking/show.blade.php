@extends('layouts.guest')
@section('title', 'Lacak Laundry')
@section('content')
    @php
        use App\Support\Display;
        $status = $tracking['status'];
        $icons = ['Diterima' => 'clipboard-check', 'Dicuci' => 'droplets', 'Dikeringkan' => 'sun', 'Disetrika' => 'shirt', 'Siap Diambil' => 'package-check', 'Selesai' => 'check'];
    @endphp
    <main class="public-shell">
        <div class="public-main">
            <div class="public-top"><x-brand /><h1>Lacak Laundry</h1></div>
            <section class="panel tracking-hero" aria-labelledby="tracking-status">
                <p class="micro serial">{{ $tracking['code'] }}</p>
                <div class="tracking-status">
                    <span class="icon-frame"><x-icon :name="$icons[$status] ?? 'circle'" /></span>
                    <h2 id="tracking-status">{{ $status }}</h2>
                </div>
                @if ($status === 'Siap Diambil')
                    <p>Silakan datang ke gerai CuciGo untuk mengambil laundry Anda.</p>
                @elseif ($status === 'Selesai')
                    <p>Terima kasih telah menggunakan CuciGo.</p>
                @elseif ($tracking['overdue'])
                    <p><x-badge tone="warning">Melewati estimasi</x-badge></p>
                @endif
                <p class="muted text-xs">Pembaruan status: <time datetime="{{ $tracking['latest']->toIso8601String() }}">{{ Display::dateTime($tracking['latest']) }} WIB</time></p>
            </section>
            <section class="panel">
                <div class="section-heading"><h2>Pesanan</h2></div>
                <dl class="details">
                    <div><dt>Pelanggan</dt><dd>{{ $tracking['customer'] }}</dd></div>
                    <div><dt>Layanan</dt><dd>{{ $tracking['service'] }}</dd></div>
                    <div class="col-span-full"><dt>Estimasi siap</dt><dd>{{ Display::dateTime($tracking['estimate']) }} WIB</dd></div>
                </dl>
            </section>
            <section class="panel">
                <div class="section-heading"><h2>Perjalanan Laundry</h2></div>
                <ol class="timeline">
                    @foreach ($tracking['steps'] as $step)
                        <li @if ($step['status'] === $status) aria-current="step" @endif>
                            <span class="timeline-indicator {{ $step['time'] ? 'done' : '' }} {{ $step['status'] === $status ? 'current' : '' }}">
                                @if ($step['time'])<x-icon name="check" />@endif
                            </span>
                            <div>
                                <p>{{ $step['status'] }}</p>
                                @if ($step['time'])<time datetime="{{ $step['time']->toIso8601String() }}">{{ Display::dateTime($step['time']) }} WIB</time>
                                @else<span class="muted text-xs">Menunggu</span>@endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
            <a href="" class="button secondary"><x-icon name="refresh-cw" /> Muat ulang status</a>
        </div>
    </main>
@endsection
