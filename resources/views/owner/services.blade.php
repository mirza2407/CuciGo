@extends('layouts.app')

@section('title', 'Tarif Layanan')

@section('content')
@php use App\Services\ReportService; @endphp
<x-page-heading title="Tarif Layanan" />
<p class="muted mb-4 text-sm">Tarif baru berlaku untuk order berikutnya.</p>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @foreach ($services as $service)
        <section class="panel min-w-0 p-4 sm:p-5">
            <x-icon :name="['cuci-saja' => 'waves', 'setrika-saja' => 'shirt', 'cuci-setrika' => 'sparkles'][$service->slug] ?? 'shirt'" />
            <h2 class="mt-3 font-semibold">{{ $service->name }}</h2>
            <p class="mt-1 text-xl font-bold">{{ ReportService::money($service->price_per_kg) }} <span class="muted text-sm font-normal">/ kg</span></p>
            <form action="{{ route('owner.services.update', $service) }}" method="post" class="mt-4 space-y-3">
                @csrf
                @method('PATCH')
                <div>
                    <label class="field-label" for="price-{{ $service->id }}">Tarif per kilogram (Rp)</label>
                    <input class="field" id="price-{{ $service->id }}" name="price_per_kg" type="number" min="1" max="{{ \App\Services\PricingService::MAX_PRICE_PER_KG }}" step="1" value="{{ $service->price_per_kg }}" required>
                </div>
                <button class="button primary" type="submit">Simpan Tarif</button>
            </form>
        </section>
    @endforeach
</div>
@endsection
