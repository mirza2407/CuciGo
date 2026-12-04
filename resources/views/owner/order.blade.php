@extends('layouts.app')

@section('title', $order->order_code)

@section('content')
@php use App\Services\ReportService; @endphp
<a href="{{ route('owner.orders.index') }}" class="button secondary mb-3"><x-icon name="arrow-left" /> Data Order</a>
<x-page-heading :title="$order->order_code">
    <x-order-status :status="$order->current_status" />
    <x-badge :tone="$order->payment ? 'success' : 'warning'">{{ $order->payment_status }}</x-badge>
</x-page-heading>

<div class="mt-4 grid gap-4 lg:grid-cols-2">
    <section class="panel p-4 sm:p-5">
        <h2 class="mb-3 font-semibold">Informasi Order</h2>
        <dl class="divide-y divide-[#DEDCD1]">
            @foreach ([
                'Pelanggan' => $order->customer->name,
                'Layanan' => $order->service->name,
                'Berat' => $order->weight_kg.' kg',
                'Tarif per kg' => ReportService::money($order->price_per_kg),
                'Total' => ReportService::money($order->total_price),
                'Dibuat' => ReportService::date($order->created_at).' WIB',
                'Estimasi Siap' => ReportService::date($order->estimated_completion_at).' WIB',
                'Pembayaran' => $order->payment ? ReportService::money($order->payment->amount).' · '.ReportService::date($order->payment->paid_at).' WIB' : 'Belum ada',
                'Selesai' => $order->completed_at ? ReportService::date($order->completed_at).' WIB' : '—',
            ] as $label => $value)
                <div class="grid grid-cols-2 gap-3 py-2 text-sm">
                    <dt class="muted">{{ $label }}</dt><dd class="min-w-0 break-words text-right font-semibold">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
        @if ($order->special_notes)
            <h3 class="mt-4 text-sm font-semibold">Catatan Khusus</h3>
            <p class="muted mt-1 break-words text-sm">{{ $order->special_notes }}</p>
        @endif
    </section>
    <div class="space-y-4">
        <section class="panel p-4 sm:p-5">
            <h2 class="mb-4 font-semibold">Progres Laundry</h2>
            <ol class="space-y-3">
                @foreach ($workflow as $stage)
                    @php($event = $history->get($stage))
                    <li class="flex flex-wrap items-center justify-between gap-3 text-sm" @if ($order->current_status === $stage) aria-current="step" @endif>
                        <span class="flex items-center gap-2">
                            @if ($event)
                                <x-icon name="circle-check" />
                            @else
                                <x-icon name="circle" />
                            @endif
                            {{ $stage }}
                        </span>
                        @if ($event)<time class="muted" datetime="{{ $event->created_at->toIso8601String() }}">{{ ReportService::date($event->created_at) }} WIB</time>@endif
                    </li>
                @endforeach
            </ol>
        </section>
        <section class="panel p-4 sm:p-5">
            <h2 class="mb-3 font-semibold">QR Pelacakan</h2>
            <img src="{{ route('track.qr', ['token' => $order->tracking_token]) }}" alt="Kode QR pelacakan {{ $order->order_code }}" width="128" height="128">
        </section>
    </div>
</div>
@endsection
