@extends('layouts.app')
@php
    use App\Support\Display;
    $all = $all ?? false;
    $title = $history ? 'Riwayat Order' : ($all ? 'Semua Order' : 'Order Aktif');
    $listRoute = $history ? 'admin.history' : 'admin.orders.index';
@endphp
@section('title', $title)
@section('content')
    <x-page-heading :title="$title">
        @unless ($history)
            <a href="{{ route('admin.orders.create') }}" class="button primary"><x-icon name="circle-plus" /> Order Baru</a>
        @endunless
    </x-page-heading>

    <form action="{{ route($listRoute) }}" method="get" class="panel form-filter form-grid filters">
        @if (request()->input('scope'))<input type="hidden" name="scope" value="{{ request()->input('scope') }}">@endif
        <div><label for="order-query" class="field-label">Cari order</label><input id="order-query" class="field" type="search" name="q" value="{{ request('q') }}" placeholder="Kode atau nama pelanggan" maxlength="100"></div>
        <div>
            <label for="order-service" class="field-label">Layanan</label>
            <select id="order-service" class="field" name="service">
                <option value="">Semua layanan</option>
                @foreach ($services as $service)
                    <option value="{{ $service->id }}" @selected((string) request('service') === (string) $service->id)>{{ $service->name }}</option>
                @endforeach
            </select>
        </div>
        @unless ($history)
            <div>
                <label for="order-status" class="field-label">Status laundry</label>
                <select id="order-status" class="field" name="status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
        @endunless
        <div>
            <label for="order-payment" class="field-label">Pembayaran</label>
            <select id="order-payment" class="field" name="payment">
                <option value="">Semua pembayaran</option>
                @foreach (['Belum Lunas', 'Lunas'] as $payment)
                    <option value="{{ $payment }}" @selected(request('payment') === $payment)>{{ $payment }}</option>
                @endforeach
            </select>
        </div>
        <div><label for="order-from" class="field-label">{{ $history ? 'Selesai' : 'Masuk' }} sejak</label><input id="order-from" class="field" type="date" name="from" value="{{ request('from') }}"></div>
        <div><label for="order-to" class="field-label">{{ $history ? 'Selesai' : 'Masuk' }} sampai</label><input id="order-to" class="field" type="date" name="to" value="{{ request('to') }}"></div>
        @if ($history)
            <label class="field-label inline"><input type="checkbox" name="completed_today" value="1" @checked(request()->boolean('completed_today'))> Selesai hari ini</label>
        @else
            <label class="field-label inline"><input type="checkbox" name="overdue" value="1" @checked(request()->boolean('overdue'))> Melewati estimasi</label>
            <label class="field-label inline"><input type="checkbox" name="today" value="1" @checked(request()->boolean('today'))> Masuk hari ini</label>
        @endif
        <div class="actions">
            <button class="button primary"><x-icon name="search" /> Terapkan</button>
            <a class="button secondary" href="{{ route($listRoute) }}">Reset</a>
        </div>
    </form>

    @if ($orders->isEmpty())
        <x-empty title="Tidak ada order yang ditemukan." />
    @else
        <div class="card desktop-list">
            <div class="table-scroll" tabindex="0" role="region" aria-label="Daftar order">
                <table class="ledger">
                    <thead>
                    <tr><th>Kode / Pelanggan</th><th>Layanan</th><th>{{ $history ? 'Selesai' : 'Estimasi siap' }}</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td><span class="serial">{{ $order->order_code }}</span><p class="muted">{{ $order->customer->name }}</p></td>
                                <td>{{ $order->service->name }}<p class="muted text-xs">{{ $order->weight_kg }} kg</p></td>
                                <td>
                                    {{ Display::dateTime($history ? $order->completed_at : $order->estimated_completion_at) }}
                                    @if ($order->isOverdue())<p class="mt-1"><x-badge tone="warning">Melewati estimasi</x-badge></p>@endif
                                </td>
                                <td class="font-bold">{{ Display::money($order->total_price) }}</td>
                                <td><x-order-status :status="$order->current_status" /><p class="mt-1"><x-order-status :status="$order->payment_status" /></p></td>
                                <td>
                                    <div class="actions">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="button secondary small">Detail</a>
                                        @if ($history)
                                            <a href="{{ route('admin.orders.receipt', $order) }}" class="link text-xs">Nota</a>
                                            <a href="{{ route('admin.orders.label', $order) }}" class="link text-xs">Label</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <ul class="mobile-list">
            @foreach ($orders as $order)
                <li class="panel stack">
                    <div class="flex flex-wrap items-start justify-between gap-2"><div><strong class="serial">{{ $order->order_code }}</strong><p class="muted">{{ $order->customer->name }}</p></div><x-order-status :status="$order->current_status" /></div>
                    <dl class="details">
                        <div><dt>Layanan</dt><dd>{{ $order->service->name }} · {{ $order->weight_kg }} kg</dd></div>
                        <div><dt>{{ $history ? 'Selesai' : 'Estimasi siap' }}</dt><dd>{{ Display::dateTime($history ? $order->completed_at : $order->estimated_completion_at) }}</dd></div>
                        <div><dt>Total</dt><dd>{{ Display::money($order->total_price) }}</dd></div>
                        <div><dt>Pembayaran</dt><dd><x-order-status :status="$order->payment_status" /></dd></div>
                    </dl>
                    @if ($order->isOverdue())<div><x-badge tone="warning">Melewati estimasi</x-badge></div>@endif
                    <div class="actions">
                        <a href="{{ route('admin.orders.show', $order) }}" class="button secondary small">Detail</a>
                        @if ($history)
                            <a href="{{ route('admin.orders.receipt', $order) }}" class="button secondary small">Nota</a>
                            <a href="{{ route('admin.orders.label', $order) }}" class="button secondary small">Label</a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
    <div class="mt-4">{{ $orders->links() }}</div>
@endsection
