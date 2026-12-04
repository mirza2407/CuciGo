@extends('layouts.guest')
@section('title', 'Label Laundry')
@push('head')
@if ($a4)
<style>@media print { @page { size: A4; margin: 10mm; } }</style>
@else
<style>@media print { @page { size: 60mm 40mm; margin: 0; } }</style>
@endif
@endpush
@section('content')
    @php use App\Support\Display; @endphp
    <main class="print-shell">
        <div class="print-toolbar actions no-print">
            <a href="{{ route('admin.orders.show', $order) }}" class="button secondary"><x-icon name="arrow-left" /> Kembali ke Order</a>
            @if ($a4)
                <a href="{{ route('admin.orders.label', $order) }}" class="button secondary">Ukuran 60 × 40 mm</a>
            @else
                <a href="{{ route('admin.orders.label', ['order' => $order, 'paper' => 'a4']) }}" class="button secondary">Ukuran A4</a>
            @endif
            <button type="button" class="button primary" data-print><x-icon name="printer" /> Cetak Label</button>
        </div>
        <div class="label-paper {{ $a4 ? 'label-sheet' : '' }}" aria-label="Label Laundry">
            @for ($copy = 0; $copy < ($a4 ? 6 : 1); $copy++)
                <article class="bag-label">
                    <p class="label-brand">CuciGo</p>
                    <h1 class="serial label-code">{{ $order->order_code }}</h1>
                    <div class="label-data">
                        <p class="font-bold">{{ $shortName }}</p>
                        <p>{{ $order->service->name }} · {{ $order->weight_kg }} kg</p>
                        <p>Est. {{ Display::dateTime($order->estimated_completion_at) }}</p>
                        @if ($order->special_notes)<p class="label-note">Ada catatan</p>@endif
                    </div>
                    <img class="label-qr" src="{{ route('track.qr', ['token' => $order->tracking_token], absolute: false) }}" alt="QR Code pelacakan">
                </article>
            @endfor
        </div>
    </main>
@endsection
