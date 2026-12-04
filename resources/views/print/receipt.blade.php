@extends('layouts.guest')
@section('title', 'Nota Laundry')
@push('head')
<style>@media print { @page { size: A4; margin: 12mm; } }</style>
@endpush
@section('content')
    @php use App\Support\Display; @endphp
    <main class="print-shell">
        <div class="print-toolbar actions no-print">
            <a href="{{ route('admin.orders.show', $order) }}" class="button secondary"><x-icon name="arrow-left" /> Kembali ke Order</a>
            <button type="button" class="button primary" data-print><x-icon name="printer" /> Cetak Nota</button>
        </div>
        <article class="receipt panel stack">
            <div class="receipt-top">
                <div class="section-heading">
                    <x-brand />
                    <div><p class="serial">{{ $order->order_code }}</p><p class="muted text-xs">{{ Display::dateTime($order->created_at) }} WIB</p></div>
                </div>
                <h1 class="panel-title">Nota Laundry</h1>
            </div>
            <dl class="details">
                <div><dt>Pelanggan</dt><dd>{{ $order->customer->name }}</dd></div>
                <div><dt>Layanan</dt><dd>{{ $order->service->name }}</dd></div>
                <div><dt>Berat</dt><dd>{{ $order->weight_kg }} kg</dd></div>
                <div><dt>Tarif per kg</dt><dd>{{ Display::money($order->price_per_kg) }}</dd></div>
                <div><dt>Estimasi siap</dt><dd>{{ Display::dateTime($order->estimated_completion_at) }} WIB</dd></div>
                <div><dt>Pembayaran</dt><dd>{{ $order->payment_status }}</dd></div>
            </dl>
            <div class="wizard-total"><span class="font-bold">Total</span><strong class="text-lg">{{ Display::money($order->total_price) }}</strong></div>
            <div class="receipt-qr">
                <img src="{{ route('track.qr', ['token' => $order->tracking_token], absolute: false) }}" alt="QR Code pelacakan" width="110" height="110">
                <div><p class="font-bold">Lacak Laundry</p><a class="link text-xs" href="{{ $trackingUrl }}">{{ $trackingUrl }}</a></div>
            </div>
        </article>
    </main>
@endsection
