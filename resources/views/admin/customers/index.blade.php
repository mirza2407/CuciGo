@extends('layouts.app')
@section('title', 'Data Pelanggan')
@section('content')
    <x-page-heading title="Data Pelanggan" :description="$customers->total().' pelanggan terdaftar'">
        <a class="button primary" href="#add-customer" x-on:click="document.getElementById('add-customer').open = true"><x-icon name="circle-plus" /> Tambah Pelanggan</a>
    </x-page-heading>

    <div class="stack">
        <details id="add-customer" class="panel confirm-details" @if ($errors->hasAny(['name', 'whatsapp_number'])) open @endif>
            <summary>Tambah Pelanggan</summary>
            <form method="post" action="{{ route('admin.customers.store') }}" class="form-grid two">
                @csrf
                <div>
                    <label for="customer-new-name" class="field-label">Nama pelanggan</label>
                    <input class="field" id="customer-new-name" name="name" value="{{ old('name') }}" maxlength="120" autocomplete="name" required>
                </div>
                <div>
                    <label for="customer-new-number" class="field-label">Nomor WhatsApp</label>
                    <input class="field" type="tel" id="customer-new-number" name="whatsapp_number" value="{{ old('whatsapp_number') }}"
                        maxlength="30" autocomplete="tel" placeholder="081234567890" required>
                </div>
                <div class="actions"><button class="button primary">Simpan pelanggan</button></div>
            </form>
        </details>

        <form class="panel actions" method="get" action="{{ route('admin.customers.index') }}">
            <div class="min-w-0 grow">
                <label for="customer-query" class="field-label">Cari pelanggan</label>
                <input class="field" type="search" id="customer-query" name="q" value="{{ request('q') }}" maxlength="120" placeholder="Nama atau nomor WhatsApp">
            </div>
            <div class="actions self-end">
                <button class="button primary"><x-icon name="search" /> Cari</button>
                @if (request()->filled('q'))<a class="button secondary" href="{{ route('admin.customers.index') }}">Reset</a>@endif
            </div>
        </form>

        @if ($customers->isEmpty())
            <x-empty title="Tidak ada pelanggan yang ditemukan." />
        @else
            <div class="card desktop-list">
                <div class="table-scroll" tabindex="0" role="region" aria-label="Daftar pelanggan">
                    <table class="ledger">
                        <thead><tr><th>Pelanggan</th><th>WhatsApp</th><th>Total Order</th><th>Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($customers as $customer)
                                <tr>
                                    <td class="font-bold">{{ $customer->name }} @if ($customer->anonymized_at)<x-badge>Dianonimkan</x-badge>@endif</td>
                                    <td>{{ $customer->whatsapp_number ? '+'.$customer->whatsapp_number : '—' }}</td>
                                    <td>{{ $customer->orders_count }}</td>
                                    <td><a class="button secondary small" href="{{ route('admin.customers.show', $customer) }}">Detail</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <ul class="mobile-list">
                @foreach ($customers as $customer)
                    <li class="panel row-item">
                        <div class="min-w-0">
                            <p class="font-bold">{{ $customer->name }}</p>
                            <p class="muted">{{ $customer->whatsapp_number ? '+'.$customer->whatsapp_number : '—' }}</p>
                            <x-badge :tone="$customer->anonymized_at ? 'neutral' : 'sage'">{{ $customer->anonymized_at ? 'Dianonimkan' : $customer->orders_count.' order' }}</x-badge>
                        </div>
                        <a class="button secondary small" href="{{ route('admin.customers.show', $customer) }}">Detail</a>
                    </li>
                @endforeach
            </ul>
            {{ $customers->links() }}
        @endif
    </div>
@endsection
