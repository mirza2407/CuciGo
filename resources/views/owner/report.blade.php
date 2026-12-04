@extends('layouts.app')

@section('title', $details ? 'Laporan' : 'Dashboard Bisnis')

@section('content')
@php use App\Services\ReportService; @endphp
<x-page-heading :title="$details ? 'Laporan' : 'Dashboard Bisnis'">
    @if ($details)
        <a href="{{ route('owner.reports.excel', $exportFilters) }}" class="button secondary"><x-icon name="file-spreadsheet" /> Unduh Excel</a>
        <a href="{{ route('owner.reports.pdf', $exportFilters) }}" class="button primary"><x-icon name="file-text" /> Unduh PDF</a>
    @endif
</x-page-heading>

<form method="get" class="panel flex flex-wrap items-end gap-3 p-4" x-data="{ selected: @js($period['period']) }">
    <div class="min-w-36 grow">
        <label class="field-label" for="report-period">Periode</label>
        <select id="report-period" name="period" class="field" x-model="selected">
            @foreach (['today' => 'Hari Ini', 'week' => 'Minggu Ini', 'month' => 'Bulan Ini', 'range' => 'Rentang Tanggal'] as $key => $label)
                <option value="{{ $key }}" @selected($period['period'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="min-w-36 grow" x-show="selected === 'range'">
        <label class="field-label" for="report-from">Tanggal mulai</label>
        <input id="report-from" type="date" name="from" class="field" value="{{ $period['from'] }}" :required="selected === 'range'">
    </div>
    <div class="min-w-36 grow" x-show="selected === 'range'">
        <label class="field-label" for="report-to">Tanggal akhir</label>
        <input id="report-to" type="date" name="to" class="field" value="{{ $period['to'] }}" :required="selected === 'range'">
    </div>
    <div class="min-w-36 grow">
        <label class="field-label" for="report-service">Layanan</label>
        <select id="report-service" name="service" class="field">
            <option value="">Semua layanan</option>
            @foreach ($services as $service)
                <option value="{{ $service->id }}" @selected($period['service'] === $service->id)>{{ $service->name }}</option>
            @endforeach
        </select>
    </div>
    <button class="button primary" type="submit"><x-icon name="list-filter" /> Terapkan</button>
</form>
<p class="muted mt-3 text-sm">
    <time datetime="{{ $period['from'] }}">{{ \Carbon\CarbonImmutable::parse($period['from'])->format('d/m/Y') }}</time>
    <span aria-hidden="true">–</span>
    <time datetime="{{ $period['to'] }}">{{ \Carbon\CarbonImmutable::parse($period['to'])->format('d/m/Y') }}</time> WIB
</p>

<div class="metric-grid mt-4">
    @foreach ([
        ['Total Pendapatan', ReportService::money($summary['revenue']), 'wallet'],
        ['Total Order', $summary['orders'], 'clipboard-list'],
        ['Order Selesai', $summary['completed'], 'circle-check'],
        ['Rata-rata Pendapatan per Order Dibayar', ReportService::money($summary['average']), 'trending-up'],
    ] as [$label, $value, $icon])
        <section class="panel min-w-0 p-4">
            <x-icon :name="$icon" />
            <h2 class="muted mt-2 text-sm">{{ $label }}</h2>
            <p class="mt-1 break-words text-xl font-bold sm:text-2xl">{{ $value }}</p>
        </section>
    @endforeach
</div>

<script type="application/json" id="owner-chart-data">@json($charts)</script>
<div class="mt-5 grid min-w-0 gap-4 lg:grid-cols-2">
    @foreach (['revenue' => 'Tren Pendapatan', 'volume' => 'Volume Order', 'distribution' => 'Distribusi Layanan'] as $chart => $label)
        <section class="panel min-w-0 p-4 sm:p-5 {{ $chart === 'revenue' ? 'lg:col-span-2' : '' }}">
            <h2 class="mb-3 font-semibold" id="report-chart-{{ $chart }}">{{ $label }}</h2>
            @if ($chart === 'distribution' ? array_sum($charts['distribution']) > 0 : array_sum($charts[$chart]) > 0)
                <div class="relative h-56 min-w-0">
                    <canvas data-owner-chart="{{ $chart }}" role="img" aria-labelledby="report-chart-{{ $chart }}"></canvas>
                </div>
            @else
                <p class="muted py-4 text-sm">Belum ada data pada periode ini.</p>
            @endif
        </section>
    @endforeach
</div>

<section class="panel mt-5">
    <div class="p-4 sm:p-5">
        <h2 class="font-semibold">Ringkasan per Layanan</h2>
        <p class="muted mt-1 text-sm">Volume mengikuti tanggal order dibuat. Pendapatan mengikuti tanggal pembayaran.</p>
    </div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Ringkasan per layanan">
        <table class="ledger">
            <thead><tr><th scope="col">Layanan</th><th scope="col">Order</th><th scope="col">Berat</th><th scope="col">Pembayaran</th><th scope="col">Pendapatan</th></tr></thead>
            <tbody>
                @foreach ($summary['services'] as $service)
                    <tr>
                        <th scope="row">{{ $service['name'] }}</th><td>{{ $service['volume'] }}</td>
                        <td>{{ $service['weight'] }} kg</td><td>{{ $service['paid'] }}</td>
                        <td>{{ ReportService::money($service['revenue']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr>
                <th scope="row">Total</th><td>{{ $summary['orders'] }}</td><td>{{ $summary['weight'] }} kg</td>
                <td>{{ $summary['paid'] }}</td><td>{{ ReportService::money($summary['revenue']) }}</td>
            </tr></tfoot>
        </table>
    </div>
</section>

<section class="panel mt-5">
    <div class="flex flex-wrap items-center justify-between gap-2 p-4 sm:p-5">
        <h2 class="font-semibold">{{ $details ? 'Order pada Periode Ini' : 'Order Terbaru' }}</h2>
        @unless ($details)
            <a class="button secondary" href="{{ route('owner.orders.index') }}">Lihat Semua Order</a>
        @endunless
    </div>
    @if ($orders->isEmpty())
        <div class="p-4"><x-empty title="Belum ada order pada periode ini." /></div>
    @else
        <div class="table-scroll" tabindex="0" role="region" aria-label="Data order laporan">
            <table class="ledger">
                <thead><tr><th scope="col">Kode</th><th scope="col">Dibuat</th><th scope="col">Layanan</th><th scope="col">Berat</th><th scope="col">Total</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @foreach ($orders as $row)
                        <tr>
                            <th scope="row"><a class="underline underline-offset-2" href="{{ route('owner.orders.show', $row->row_id) }}">{{ $row->order_code }}</a></th>
                            <td>{{ ReportService::date($row->created_at) }}</td><td>{{ $row->service_name }}</td><td>{{ $row->weight_kg }} kg</td>
                            <td>{{ ReportService::money($row->total_price) }}</td><td><x-order-status :status="$row->current_status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($details)<div class="p-4">{{ $orders->links() }}</div>@endif
    @endif
</section>

@if ($details)
    <section class="panel mt-5">
        <h2 class="p-4 font-semibold sm:p-5">Pembayaran pada Periode Ini</h2>
        @if ($payments->isEmpty())
            <div class="p-4"><x-empty title="Belum ada pembayaran pada periode ini." /></div>
        @else
            <div class="table-scroll" tabindex="0" role="region" aria-label="Data pembayaran laporan">
                <table class="ledger">
                    <thead><tr><th scope="col">Kode</th><th scope="col">Order Dibuat</th><th scope="col">Dibayar</th><th scope="col">Layanan</th><th scope="col">Jumlah</th></tr></thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <th scope="row">{{ $payment->order_code }}</th><td>{{ ReportService::date($payment->created_at) }}</td>
                                <td>{{ ReportService::date($payment->paid_at) }}</td><td>{{ $payment->service_name }}</td><td>{{ ReportService::money($payment->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $payments->links() }}</div>
        @endif
    </section>
@endif
@endsection
