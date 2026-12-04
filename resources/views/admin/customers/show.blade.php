@extends('layouts.app')
@section('title', 'Detail Pelanggan')
@section('content')
    @php use App\Support\Display; @endphp
    <x-page-heading title="Detail Pelanggan">
        <a class="button secondary" href="{{ route('admin.customers.index') }}"><x-icon name="arrow-left" /> Data Pelanggan</a>
    </x-page-heading>
    <div class="stack">
        <div class="page-grid pair">
            <section class="panel">
                <div class="section-heading"><h2>Informasi Pelanggan</h2></div>
                <dl class="details">
                    <div><dt>Nama</dt><dd>{{ $customer->name }}</dd></div>
                    <div><dt>Nomor WhatsApp</dt><dd>{{ $customer->whatsapp_number ? '+'.$customer->whatsapp_number : '—' }}</dd></div>
                    <div><dt>Total order</dt><dd>{{ $customer->orders_count }}</dd></div>
                    @if ($customer->anonymized_at)<div><dt>Dianonimkan</dt><dd>{{ Display::dateTime($customer->anonymized_at) }}</dd></div>@endif
                </dl>
            </section>

            @unless ($customer->anonymized_at)
                <section class="panel stack">
                    @unless ($customer->is_demo)
                    <form action="{{ route('admin.customers.update', $customer) }}" method="post" class="stack">
                        @csrf
                        @method('PATCH')
                        <h2 class="panel-title">Edit Pelanggan</h2>
                        <div><label for="customer-edit-name" class="field-label">Nama pelanggan</label><input id="customer-edit-name" class="field" name="name" value="{{ old('name', $customer->name) }}" maxlength="120" autocomplete="name" required></div>
                        <div><label for="customer-edit-number" class="field-label">Nomor WhatsApp</label><input id="customer-edit-number" class="field" type="tel" name="whatsapp_number" value="{{ old('whatsapp_number', $customer->whatsapp_number) }}" maxlength="30" autocomplete="tel" required></div>
                        <div><button class="button primary">Simpan perubahan</button></div>
                    </form>
                    @endunless
                    <details class="confirm-details" @error('confirmed') open @enderror>
                        <summary>Anonimkan data pribadi</summary>
                        <form action="{{ route('admin.customers.anonymize', $customer) }}" method="post" class="stack">
                            @csrf
                            <p class="muted">Selesaikan semua order aktif sebelum menghapus data pribadi pelanggan. Catatan transaksi tetap tersimpan.</p>
                            <label class="field-label inline"><input type="checkbox" name="confirmed" value="1" required> Konfirmasi anonimisasi</label>
                            <div><button class="button danger">Anonimkan pelanggan</button></div>
                        </form>
                    </details>
                </section>
            @endunless
        </div>
        <section class="panel stack">
            <h2 class="panel-title">Riwayat Order Pelanggan</h2>
            <div class="row-list">
                @forelse ($orders as $order)
                    <div class="row-item">
                        <div><a class="link serial" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_code }}</a><p class="muted text-xs">{{ $order->service->name }} · {{ Display::dateTime($order->created_at) }}</p></div>
                        <div class="actions"><x-order-status :status="$order->current_status" /><span class="font-bold">{{ Display::money($order->total_price) }}</span></div>
                    </div>
                @empty
                    <x-empty title="Pelanggan ini belum memiliki order." />
                @endforelse
            </div>
            {{ $orders->links() }}
        </section>
    </div>
@endsection
