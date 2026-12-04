@extends('layouts.app')
@section('title', 'Detail Order')
@section('content')
    @php
        use App\Support\Display;
        $estimate = $order->estimated_completion_at->copy()->timezone(config('app.business_timezone','Asia/Jakarta'));
        $lastStatuses = $order->statusHistories->keyBy('new_status');
    @endphp
    <x-page-heading :title="$order->order_code">
        <a class="button secondary" href="{{ route('admin.orders.receipt', $order) }}"><x-icon name="receipt" /> Cetak Nota</a>
        <a class="button secondary" href="{{ route('admin.orders.label', $order) }}"><x-icon name="tags" /> Cetak Label</a>
    </x-page-heading>

    <div class="page-grid detail">
        <div class="stack">
            <section class="panel stack">
                <div class="section-heading">
                    <h2>Informasi Order</h2>
                    <div class="actions"><x-order-status :status="$order->current_status" /><x-order-status :status="$order->payment_status" /></div>
                </div>
                <dl class="details">
                    <div><dt>Pelanggan</dt><dd><a class="link" href="{{ route('admin.customers.show', $order->customer) }}">{{ $order->customer->name }}</a></dd></div>
                    <div><dt>Nomor WhatsApp</dt><dd>{{ $order->customer->whatsapp_number ? '+'.$order->customer->whatsapp_number : '—' }}</dd></div>
                    <div><dt>Layanan</dt><dd>{{ $order->service->name }}</dd></div>
                    <div><dt>Berat</dt><dd>{{ $order->weight_kg }} kg</dd></div>
                    <div><dt>Tarif per kg</dt><dd>{{ Display::money($order->price_per_kg) }}</dd></div>
                    <div><dt>Total</dt><dd>{{ Display::money($order->total_price) }}</dd></div>
                    <div><dt>Order masuk</dt><dd>{{ Display::dateTime($order->created_at) }} WIB</dd></div>
                    <div>
                        <dt>Estimasi siap</dt><dd>{{ Display::dateTime($order->estimated_completion_at) }} WIB</dd>
                        @if ($order->isOverdue())<x-badge tone="warning">Melewati estimasi</x-badge>@endif
                    </div>
                    @if ($order->picked_up_at)
                        <div><dt>Diambil</dt><dd>{{ Display::dateTime($order->picked_up_at) }} WIB</dd></div>
                        <div><dt>Diselesaikan oleh</dt><dd>{{ $order->completer?->name ?? '—' }}</dd></div>
                    @endif
                    <div class="col-span-full"><dt>Catatan khusus</dt><dd class="private-notes">{{ $order->special_notes ?? '—' }}</dd></div>
                </dl>
            </section>

            @if ($nextStatus || $canPay || $canComplete || $order->payment)
                <section class="panel stack" id="aksi">
                    @if ($nextStatus)
                        <h2 class="panel-title">Lanjutkan Proses</h2>
                        <form action="{{ route('admin.orders.advance', $order) }}" method="post">
                            @csrf
                            <input type="hidden" name="target_status" value="{{ $nextStatus }}">
                            <button class="button primary">Tandai {{ $nextStatus }} <x-icon name="arrow-right" /></button>
                        </form>
                    @endif
                    @if ($canPay || $order->payment)
                        <div class="stack">
                            <h2 class="panel-title">Pembayaran</h2>
                            @if ($order->payment)
                                <dl class="details">
                                    <div><dt>Jumlah dibayar</dt><dd>{{ Display::money($order->payment->amount) }}</dd></div>
                                    <div><dt>Waktu pembayaran</dt><dd>{{ Display::dateTime($order->payment->paid_at) }} WIB</dd></div>
                                    <div><dt>Dicatat oleh</dt><dd>{{ $order->payment->receivedBy?->name ?? '—' }}</dd></div>
                                </dl>
                            @else
                                <p>Total tagihan <strong>{{ Display::money($order->total_price) }}</strong></p>
                                <form action="{{ route('admin.orders.payment', $order) }}" method="post">
                                    @csrf
                                    <input type="hidden" name="amount" value="{{ $order->total_price }}">
                                    <button class="button primary"><x-icon name="wallet" /> Catat Pembayaran Penuh</button>
                                </form>
                            @endif
                        </div>
                    @endif
                    @if ($canComplete)
                        <form action="{{ route('admin.orders.complete', $order) }}" method="post" class="stack border-t border-line pt-4">
                            @csrf
                            <h2 class="panel-title">Pengambilan Laundry</h2>
                            <label class="field-label inline"><input type="checkbox" name="confirmed" value="1" required> Laundry sudah diambil oleh pelanggan</label>
                            <div><button class="button primary"><x-icon name="check" /> Selesaikan Order</button></div>
                        </form>
                    @endif
                </section>
            @endif

            @if ($canEdit)
                <section class="panel">
                    <h2 class="panel-title mb-2">Edit Order</h2>
                    <details class="confirm-details" @if ($errors->hasAny(['estimate_date','estimate_time','reason'])) open @endif>
                        <summary>Perbarui estimasi siap</summary>
                        <form action="{{ route('admin.orders.estimate', $order) }}" method="post" class="form-grid two">
                            @csrf
                            <div><label class="field-label" for="order-adjust-date">Tanggal estimasi</label><input id="order-adjust-date" class="field" type="date" name="estimate_date" value="{{ old('estimate_date', $estimate->format('Y-m-d')) }}" required></div>
                            <div><label class="field-label" for="order-adjust-time">Waktu estimasi (WIB)</label><input id="order-adjust-time" class="field" type="time" name="estimate_time" value="{{ old('estimate_time', $estimate->format('H:i')) }}" required></div>
                            <div class="full"><label class="field-label" for="order-adjust-reason">Alasan perubahan <span class="muted">(opsional)</span></label><input id="order-adjust-reason" class="field" name="reason" value="{{ old('reason') }}" maxlength="255"></div>
                            <div class="actions"><button class="button primary">Simpan estimasi</button></div>
                        </form>
                    </details>
                    <details class="confirm-details border-t border-line" @error('special_notes') open @enderror>
                        <summary>Edit catatan khusus</summary>
                        <form action="{{ route('admin.orders.notes', $order) }}" method="post" class="stack">
                            @csrf
                            <div><label for="order-adjust-note" class="field-label">Catatan khusus</label><textarea id="order-adjust-note" class="field" name="special_notes" maxlength="500">{{ old('special_notes', $order->special_notes) }}</textarea></div>
                            <div><button class="button primary">Simpan catatan</button></div>
                        </form>
                    </details>
                </section>
            @endif
        </div>

        <div class="stack">
            <section class="panel">
                <div class="section-heading"><h2>Progres Laundry</h2></div>
                <ol class="timeline">
                    @foreach ($workflow as $status)
                        @php $change = $lastStatuses->get($status); @endphp
                        <li @if ($status === $order->current_status) aria-current="step" @endif>
                            <span class="timeline-indicator {{ $change ? 'done' : '' }} {{ $status === $order->current_status ? 'current' : '' }}">
                                @if ($change)<x-icon name="check" />@endif
                            </span>
                            <div>
                                <p>{{ $status }}</p>
                                @if ($change)
                                    <time datetime="{{ $change->created_at->toIso8601String() }}">{{ Display::dateTime($change->created_at) }} WIB</time>
                                    @if ($change->updatedBy)<span class="muted text-xs"> · {{ $change->updatedBy->name }}</span>@endif
                                @else
                                    <span class="muted text-xs">Menunggu</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
            <section class="panel stack">
                <h2 class="panel-title">QR Code Order</h2>
                <img class="max-w-full" src="{{ route('track.qr', ['token' => $order->tracking_token], absolute: false) }}" width="160" height="160" alt="QR Code pelacakan untuk {{ $order->order_code }}">
                <div><a class="link" href="{{ app(\App\Services\QrCodeService::class)->url($order->tracking_token) }}">Tautan pelacakan</a></div>
            </section>
            @if ($order->estimateHistories->isNotEmpty() || $order->noteHistories->isNotEmpty())
                <section class="panel">
                    <h2 class="panel-title mb-2">Riwayat Perubahan</h2>
                    @if ($order->estimateHistories->isNotEmpty())
                        <details class="confirm-details">
                            <summary>Estimasi siap</summary>
                            <ul class="row-list">
                                @foreach ($order->estimateHistories as $history)
                                    <li class="row-item">
                                        <div>
                                            <p>{{ Display::dateTime($history->previous_estimated_completion_at) }} → {{ Display::dateTime($history->new_estimated_completion_at) }}</p>
                                            @if ($history->change_reason)<p class="muted">{{ $history->change_reason }}</p>@endif
                                            <p class="muted text-xs">{{ Display::dateTime($history->created_at) }} · {{ $history->updatedBy?->name ?? '—' }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                    @if ($order->noteHistories->isNotEmpty())
                        <details class="confirm-details">
                            <summary>Catatan khusus</summary>
                            <ul class="row-list">
                                @foreach ($order->noteHistories as $history)
                                    <li class="row-item">
                                        <div>
                                            <p class="private-notes">{{ $history->previous_notes ?? '—' }} → {{ $history->new_notes ?? '—' }}</p>
                                            <p class="muted text-xs">{{ Display::dateTime($history->created_at) }} · {{ $history->updatedBy?->name ?? '—' }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </section>
            @endif
        </div>
    </div>
@endsection
