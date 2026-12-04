@extends('layouts.app')

@section('title', 'Notifikasi WhatsApp')

@section('content')
    <x-page-heading title="Notifikasi WhatsApp" />

    @unless ($configured)
        <p role="status" class="panel muted mb-5 p-4">Pengiriman WhatsApp belum dikonfigurasi.</p>
    @endunless

    <form action="{{ route('admin.notifications.index') }}" method="get" class="panel mb-5 grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-5">
        <label class="field-label">
            Cari
            <input class="field" type="search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Kode order atau nama">
        </label>
        <label class="field-label">
            Jenis
            <select class="field" name="type">
                <option value="">Semua jenis</option>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="field-label">
            Status
            <select class="field" name="status">
                <option value="">Semua status</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="field-label">
            Dari tanggal
            <input class="field" type="date" name="from" value="{{ request('from') }}">
        </label>
        <label class="field-label">
            Sampai tanggal
            <input class="field" type="date" name="to" value="{{ request('to') }}">
        </label>
        <div class="flex flex-wrap gap-2 sm:col-span-2 xl:col-span-5">
            <button type="submit" class="button primary">Terapkan</button>
            <a href="{{ route('admin.notifications.index') }}" class="button secondary">Atur ulang</a>
        </div>
    </form>

    @if ($logs->isEmpty())
        <x-empty title="Tidak ada notifikasi yang cocok." />
    @else
        <div class="panel overflow-hidden">
            <ul class="divide-y divide-[#DEDCD1]" aria-label="Riwayat notifikasi">
                @foreach ($logs as $log)
                    <li class="grid min-w-0 gap-3 p-4 text-sm sm:grid-cols-2 lg:grid-cols-[1.15fr_1fr_1.15fr_1.4fr_auto]">
                        <div class="min-w-0">
                            <p class="break-words font-semibold">{{ $log->order->order_code }}</p>
                            <p class="muted break-words">{{ $log->order->customer->name }}</p>
                        </div>
                        <div class="min-w-0">
                            <p>{{ $types[$log->notification_type] ?? $log->notification_type }}</p>
                            <p class="muted">{{ $log->attempt_count }} percobaan</p>
                        </div>
                        @php($occurred = $log->sent_at ?? $log->last_attempt_at ?? $log->created_at)
                        <time datetime="{{ $occurred->toIso8601String() }}" class="muted">
                            {{ $occurred->copy()->timezone($timezone)->format('d/m/Y H:i') }} WIB
                        </time>
                        <div class="min-w-0">
                            <x-badge :tone="match ($log->status) {
                                'accepted', 'delivered' => 'success',
                                'failed' => 'danger',
                                'unknown' => 'warning',
                                default => 'neutral',
                            }">{{ $statuses[$log->status] ?? $log->status }}</x-badge>
                            @if ($log->error_message)
                                <p class="muted mt-1 break-words">{{ $log->error_message }}</p>
                            @endif
                        </div>
                        @if (in_array($log->id, $retryable, true))
                            <form action="{{ route('admin.notifications.retry', $log) }}" method="post" class="sm:col-span-2 lg:col-span-1">
                                @csrf
                                <button type="submit" class="button secondary">
                                    <x-icon name="refresh-cw" />
                                    Kirim ulang
                                </button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="mt-5">{{ $logs->links() }}</div>
    @endif
@endsection
