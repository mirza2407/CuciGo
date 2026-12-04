@extends('layouts.app')

@section('title', 'Data Order')

@section('content')
@php use App\Services\ReportService; @endphp
<x-page-heading title="Data Order" />

<form method="get" class="panel flex flex-wrap items-end gap-3 p-4">
    <div class="min-w-44 grow">
        <label class="field-label" for="orders-q">Cari order</label>
        <input id="orders-q" name="q" class="field" value="{{ $filters['q'] ?? '' }}" placeholder="Kode atau nama pelanggan">
    </div>
    <div class="min-w-36 grow">
        <label class="field-label" for="orders-status">Status</label>
        <select id="orders-status" class="field" name="status">
            <option value="">Semua status</option>
            @foreach ($statuses as $status)
                <option @selected(($filters['status'] ?? null) === $status)>{{ $status }}</option>
            @endforeach
        </select>
    </div>
    <div class="min-w-36 grow">
        <label class="field-label" for="orders-service">Layanan</label>
        <select id="orders-service" class="field" name="service">
            <option value="">Semua layanan</option>
            @foreach ($services as $service)
                <option value="{{ $service->id }}" @selected((int) ($filters['service'] ?? 0) === $service->id)>{{ $service->name }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="button primary"><x-icon name="list-filter" /> Terapkan</button>
</form>

@if ($orders->isEmpty())
    <div class="panel mt-4 p-4"><x-empty title="Order tidak ditemukan." /></div>
@else
    <div class="panel mt-4 hidden md:block">
        <div class="table-scroll" tabindex="0" role="region" aria-label="Daftar order">
            <table class="ledger">
                <thead><tr>
                    <th scope="col">Kode</th><th scope="col">Pelanggan</th><th scope="col">Layanan</th><th scope="col">Total</th>
                    <th scope="col">Status</th><th scope="col">Pembayaran</th><th scope="col">Dibuat</th>
                </tr></thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <th scope="row"><a class="underline underline-offset-2" href="{{ route('owner.orders.show', $order) }}">{{ $order->order_code }}</a></th>
                            <td>{{ $order->customer->name }}</td><td>{{ $order->service->name }}</td>
                            <td>{{ ReportService::money($order->total_price) }}</td><td><x-order-status :status="$order->current_status" /></td>
                            <td>{{ $order->payment_status }}</td><td>{{ ReportService::date($order->created_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <ul class="mt-4 space-y-3 md:hidden">
        @foreach ($orders as $order)
            <li class="panel flex flex-col gap-3 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <a class="font-bold underline underline-offset-2" href="{{ route('owner.orders.show', $order) }}">{{ $order->order_code }}</a>
                    <x-order-status :status="$order->current_status" />
                </div>
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="break-words">{{ $order->customer->name }}</p>
                        <p class="muted text-sm">{{ $order->service->name }} · {{ $order->weight_kg }} kg</p>
                    </div>
                    <div class="text-right">
                        <p class="font-semibold">{{ ReportService::money($order->total_price) }}</p>
                        <p class="muted text-sm">{{ $order->payment_status }}</p>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $orders->links() }}</div>
@endif
@endsection
