@extends('layouts.app')
@section('title', 'Order Baru')
@section('content')
    @php
        use App\Support\Display;
        use Illuminate\Support\Js;
        $selectedCustomer = $customers->firstWhere('id', old('customer_id'));
        $detailError = $errors->hasAny(['service_id', 'weight_kg', 'estimate_date', 'estimate_time', 'special_notes']);
        $values = [
            'step' => $detailError ? 2 : 1,
            'mode' => old('customer_mode', 'existing'),
            'customerId' => old('customer_id', ''),
            'selectedName' => $selectedCustomer?->name ?? '',
            'newName' => old('new_customer_name', ''),
            'newPhone' => old('new_customer_whatsapp', ''),
            'serviceId' => old('service_id', ''),
            'weight' => old('weight_kg', ''),
            'estimateDate' => old('estimate_date', $defaultEstimate->format('Y-m-d')),
            'estimateTime' => old('estimate_time', $defaultEstimate->format('H:i')),
            'notes' => old('special_notes', ''),
            'customers' => $customers->map->only(['id', 'name', 'whatsapp_number'])->values()->all(),
            'services' => $services->map->only(['id', 'name', 'price_per_kg'])->values()->all(),
        ];
    @endphp

    <x-page-heading title="Order Baru" />
    <noscript><div class="alert error">Aktifkan JavaScript untuk membuat order baru.</div></noscript>
    <form class="order-wizard"
    action="{{ route('admin.orders.store') }}"
    method="post"
    data-values="{{ Js::encode($values) }}"
    data-search="{{ route('admin.customers.search', absolute: false) }}"
    data-check-phone="{{ route('admin.customers.check-phone', absolute: false) }}"
    x-data="orderWizard" @submit="submit" x-cloak>
        @csrf
        <input type="hidden" name="submission_uuid" value="{{ old('submission_uuid', $submissionUuid) }}">
        <ol class="wizard-progress" aria-label="Langkah order baru">
            @foreach (['Pelanggan', 'Detail Order', 'Konfirmasi'] as $index => $label)
                <li :aria-current="step === {{ $index + 1 }} ? 'step' : null" :class="{ complete: step > {{ $index + 1 }} }">{{ $index + 1 }}. {{ $label }}</li>
            @endforeach
        </ol>

        <section class="panel stack" data-step="1" x-show="step === 1">
            <h2 class="panel-title" tabindex="-1">Pilih Pelanggan</h2>
            <div class="choice-grid" role="group" aria-label="Jenis pelanggan">
                <label class="choice"><input type="radio" name="customer_mode" value="existing" x-model="customerMode"> Pelanggan lama</label>
                <label class="choice"><input type="radio" name="customer_mode" value="new" x-model="customerMode"> Pelanggan baru</label>
            </div>
            <div class="stack" x-show="customerMode === 'existing'">
                <div>
                    <label for="order-customer-search" class="field-label">Cari pelanggan</label>
                    <input id="order-customer-search" class="field" type="search" placeholder="Nama atau nomor WhatsApp" maxlength="100"
                        x-ref="customerSearch" x-model="searchTerm" @input.debounce.260ms="search" @keydown.enter.prevent="search" autocomplete="off">
                    <input type="hidden" name="customer_id" :value="customerId" :disabled="customerMode !== 'existing'">
                    <p class="field-error" role="alert" x-show="customerError" x-text="customerError"></p>
                </div>
                <p class="muted text-xs" x-show="customerId" role="status">Dipilih: <strong x-text="customerName || 'Pelanggan terdaftar'"></strong></p>
                <p class="muted text-xs" x-show="searchMessage" role="status" x-text="searchMessage"></p>
                <ul class="result-list" x-show="results.length" aria-label="Hasil pencarian pelanggan">
                    <template x-for="customer in results" :key="customer.id">
                        <li><button type="button" :aria-pressed="customerId === String(customer.id)" @click="selectCustomer(customer)">
                            <strong x-text="customer.name"></strong><span class="muted text-xs" x-text="customer.whatsapp_number ? '+' + customer.whatsapp_number : ''"></span>
                        </button></li>
                    </template>
                </ul>
            </div>
            <div class="form-grid two" x-show="customerMode === 'new'">
                <div>
                    <label for="new-order-customer-name" class="field-label">Nama pelanggan</label>
                    <input id="new-order-customer-name" class="field" name="new_customer_name" autocomplete="name" maxlength="120" x-model="newName" :disabled="customerMode !== 'new'" required>
                </div>
                
<div>
    <label for="new-order-customer-whatsapp"
        class="field-label">
        Nomor WhatsApp
    </label>

    <input
        id="new-order-customer-whatsapp"
        class="field"
        name="new_customer_whatsapp"
        type="tel"
        autocomplete="tel"
        maxlength="30"
        placeholder="081234567890"
        :value="newPhone"
        @input="phoneChanged($event.target.value)"
        :aria-invalid="phoneError ? 'true' : 'false'"
        aria-describedby="phone-validation"
        :disabled="customerMode !== 'new'"
        required
    >

    <p id="phone-validation"
        class="field-error"
        role="alert"
        x-show="phoneError"
        x-text="phoneError">
    </p>

    <p class="muted text-xs"
        role="status"
        x-show="phoneStatus === 'pending'">
        Memeriksa nomor WhatsApp...
    </p>

    <button type="button"
        class="button secondary"
        x-show="duplicateCustomer"
        @click="useRegisteredCustomer">
        Gunakan pelanggan terdaftar
    </button>

    <button type="button"
        class="button secondary"
        x-show="phoneStatus === 'failed'"
        @click="checkPhone">
        Coba periksa lagi
    </button>
</div>

            </div>
            <div class="actions">
    <button type="button"
        class="button primary"
        @click="next"
        :disabled="customerMode === 'new' && phoneStatus !== 'available'">
        Lanjut <x-icon name="arrow-right" />
    </button>
</div>
        </section>

        <section class="panel stack" data-step="2" x-show="step === 2">
            <h2 class="panel-title" tabindex="-1">Detail Order</h2>
            <div>
                <label for="order-new-service" class="field-label">Layanan</label>
                <select id="order-new-service" name="service_id" class="field" x-model="serviceId" required>
                    <option value="">Pilih layanan</option>
                    @foreach ($services as $service)<option value="{{ $service->id }}">{{ $service->name }} · {{ Display::money($service->price_per_kg) }}/kg</option>@endforeach
                </select>
            </div>
            <div class="form-grid two">
                <div>
                    <label for="order-new-weight" class="field-label">Berat (kg)</label>
                    <input id="order-new-weight" name="weight_kg" type="text" maxlength="7" inputmode="decimal" class="field" x-ref="weight" x-model="weight" @input="$el.setCustomValidity('')" required>
                </div>
                <div><label for="order-new-date" class="field-label">Tanggal estimasi</label><input id="order-new-date" name="estimate_date" type="date" class="field" x-model="estimateDate" required></div>
                <div><label for="order-new-time" class="field-label">Waktu estimasi (WIB)</label><input id="order-new-time" name="estimate_time" type="time" class="field" x-model="estimateTime" required></div>
            </div>
            <div><label for="order-new-note" class="field-label">Catatan khusus <span class="muted">(opsional)</span></label><textarea id="order-new-note" name="special_notes" class="field" rows="3" maxlength="500" x-model="notes"></textarea></div>
            <div class="wizard-total"><span class="font-bold">Estimasi total</span><strong x-text="money(total)"></strong></div>
            <div class="actions">
                <button type="button" class="button secondary" @click="goTo(1)"><x-icon name="arrow-left" /> Kembali</button>
                <button type="button" class="button primary" @click="next">Lanjut <x-icon name="arrow-right" /></button>
            </div>
        </section>

        <section class="panel stack" data-step="3" x-show="step === 3">
            <h2 class="panel-title" tabindex="-1">Konfirmasi Order</h2>
            <dl class="details">
                <div><dt>Pelanggan</dt><dd x-text="customerMode === 'new' ? newName : customerName || 'Pelanggan terdaftar'"></dd></div>
                <div><dt>Layanan</dt><dd x-text="service?.name || '—'"></dd></div>
                <div><dt>Berat</dt><dd x-text="weight + ' kg'"></dd></div>
                <div><dt>Tarif per kg</dt><dd x-text="money(service?.price_per_kg)"></dd></div>
                <div><dt>Estimasi siap</dt><dd x-text="estimate"></dd></div>
                <div><dt>Catatan khusus</dt><dd class="private-notes" x-text="notes || '—'"></dd></div>
            </dl>
            <div class="wizard-total"><span class="font-bold">Total</span><strong x-text="money(total)"></strong></div>
            <div class="actions">
                <button type="button" class="button secondary" @click="goTo(2)"><x-icon name="arrow-left" /> Kembali</button>
                <button type="submit" class="button primary" :disabled="step !== 3 || submitting"><x-icon name="check" /> Simpan order</button>
            </div>
        </section>
    </form>
@endsection


