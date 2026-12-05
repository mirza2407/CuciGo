@extends('layouts.app')
@section('title', 'Dasbord Operasional')
@section('content')
    @php use App\Support\Display; @endphp
    <x-page-heading title="Dasbord Operasional">
        <a href="{{ route('admin.scan', absolute: false) }}" class="button secondary"><x-icon name="scan-line" /> Scan QR</a>
        <a href="{{ route('admin.orders.create', absolute: false) }}" class="button primary"><x-icon name="circle-plus" /> Order Baru</a>
    </x-page-heading>

    <div class="stack">
        <div class="metric-grid">
            <x-metric label="Order Masuk Hari Ini" :value="$stats['received']" icon="inbox" :href="route('admin.orders.index', ['today' => 1, 'scope' => 'all'])" />
            <x-metric label="Dalam Proses" :value="$stats['processing']" icon="droplets" :href="route('admin.orders.index', ['scope' => 'processing'])" />
            <x-metric label="Siap Diambil" :value="$stats['ready']" icon="package-check" :href="route('admin.orders.index', ['status' => 'Siap Diambil'])" />
            <x-metric label="Selesai Hari Ini" :value="$stats['completed']" icon="clipboard-check" :href="route('admin.history', ['completed_today' => 1])" />
        </div>

        <div class="page-grid pair">
            <section class="panel">
                <div class="section-heading"><h2>Progres Laundry</h2></div>
                @php $maxCount = max(1, ...array_values($stageCounts)); @endphp
                <ul class="flow-chart">
                    @foreach ($stageCounts as $status => $count)
                        <li>
                            <a class="link" href="{{ route('admin.orders.index', ['status' => $status]) }}">{{ $status }}</a>
                            <progress max="{{ $maxCount }}" value="{{ $count }}" aria-label="{{ $status }}: {{ $count }} order"></progress>
                            <span class="text-right font-extrabold">{{ $count }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="panel">
                <div class="section-heading">
                    <h2>Menunggu Diambil</h2>
                    <a class="link text-xs" href="{{ route('admin.orders.index', ['status' => 'Siap Diambil']) }}">Lihat semua</a>
                </div>
                <div class="row-list">
                    @forelse ($waiting as $order)
                        <div class="row-item">
                            <div><a class="link serial" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_code }}</a><p class="muted text-xs">{{ $order->customer->name }}</p></div>
                            <div><x-order-status :status="$order->payment_status" /><p class="mt-1 muted text-xs">{{ Display::dateTime($order->ready_at) }}</p></div>
                        </div>
                    @empty
                        <x-empty title="Belum ada laundry siap diambil." />
                    @endforelse
                </div>
            </section>
        </div>

        <div class="page-grid pair">
            <section class="panel">
                <div class="section-heading">
                    <h2>Melewati Estimasi</h2>
                    <a class="link text-xs" href="{{ route('admin.orders.index', ['overdue' => 1]) }}">Lihat semua</a>
                </div>
                <div class="row-list">
                    @forelse ($overdue as $order)
                        <div class="row-item">
                            <div><a class="link serial" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_code }}</a><p class="muted text-xs">{{ $order->customer->name }}</p></div>
                            <div><x-badge tone="warning">{{ Display::dateTime($order->estimated_completion_at) }}</x-badge></div>
                        </div>
                    @empty
                        <x-empty title="Tidak ada order yang melewati estimasi." />
                    @endforelse
                </div>
            </section>
            <section class="panel">
                <div class="section-heading">
                    <h2>Order Terbaru</h2>
                    <a class="link text-xs" href="{{ route('admin.orders.index', ['scope' => 'all']) }}">Lihat semua</a>
                </div>
                <div class="row-list">
                    @forelse ($recent as $order)
                        <div class="row-item">
                            <div><a class="link serial" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_code }}</a><p class="muted text-xs">{{ $order->customer->name }} · {{ $order->service->name }}</p></div>
                            <x-order-status :status="$order->current_status" />
                        </div>
                    @empty
                        <x-empty title="Belum ada order." />
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
