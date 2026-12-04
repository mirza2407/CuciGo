@extends('layouts.app')

@section('title', 'Kelola Admin')

@section('content')
@php use App\Services\ReportService; @endphp
<x-page-heading title="Kelola Admin" />

<details class="panel mb-4 p-4" @if ($errors->has('name') || $errors->has('email') || (old('account_form') === 'create' && $errors->any())) open @endif>
    <summary class="cursor-pointer font-semibold">Tambah Admin</summary>
    <form action="{{ route('owner.admins.store') }}" method="post" class="mt-4 space-y-4">
        @csrf
        <input type="hidden" name="account_form" value="create">
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label class="field-label" for="admin-name">Nama</label>
                <input id="admin-name" name="name" class="field" autocomplete="name" maxlength="120" value="{{ is_string(old('name')) ? old('name') : '' }}" required>
            </div>
            <div>
                <label class="field-label" for="admin-email">Email Google</label>
                <input id="admin-email" name="email" type="email" class="field" autocomplete="email" maxlength="190" value="{{ is_string(old('email')) ? old('email') : '' }}" required>
            </div>
            <div>
                <label class="field-label" for="admin-password">Kata sandi cadangan (opsional)</label>
                <input id="admin-password" name="password" type="password" class="field" autocomplete="new-password" minlength="12" maxlength="72">
            </div>
            <div>
                <label class="field-label" for="admin-password-confirmation">Ulangi kata sandi</label>
                <input id="admin-password-confirmation" name="password_confirmation" type="password" class="field" autocomplete="new-password" minlength="12" maxlength="72">
            </div>
        </div>
        <button class="button primary" type="submit">Tambah Admin</button>
    </form>
</details>

<form method="get" class="panel flex flex-wrap items-end gap-3 p-4">
    <div class="min-w-44 grow">
        <label class="field-label" for="admin-q">Cari admin</label>
        <input id="admin-q" class="field" name="q" value="{{ $search }}" placeholder="Nama atau email">
    </div>
    <button class="button secondary" type="submit"><x-icon name="search" /> Cari</button>
</form>

@if ($admins->isEmpty())
    <div class="panel mt-4 p-4"><x-empty title="Admin tidak ditemukan." /></div>
@else
    <ul class="mt-4 space-y-3">
        @foreach ($admins as $admin)
            <li class="panel p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="break-words font-semibold">{{ $admin->name }}</h2>
                        <p class="muted break-all text-sm">{{ $admin->email }}</p>
                        @if ($admin->last_login_at)<p class="muted mt-1 text-sm">Terakhir masuk {{ ReportService::date($admin->last_login_at) }} WIB</p>@endif
                    </div>
                    <x-badge :tone="$admin->is_active ? 'success' : 'danger'">{{ $admin->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                </div>
                <div class="mt-4 flex flex-wrap items-start gap-3">
                    <form action="{{ route('owner.admins.status', $admin) }}" method="post">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $admin->is_active ? '0' : '1' }}">
                        <button class="button secondary" type="submit">{{ $admin->is_active ? 'Nonaktifkan' : 'Aktifkan' }}<span class="sr-only"> {{ $admin->name }}</span></button>
                    </form>
                    <details class="min-w-0" @if (old('account_form') === (string) $admin->id && $errors->has('password')) open @endif>
                        <summary class="button secondary cursor-pointer">Ubah Kata Sandi<span class="sr-only"> {{ $admin->name }}</span></summary>
                        <form action="{{ route('owner.admins.password', $admin) }}" method="post" class="mt-3 space-y-3">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="account_form" value="{{ $admin->id }}">
                            <div>
                                <label class="field-label" for="reset-{{ $admin->id }}">Kata sandi cadangan</label>
                                <input id="reset-{{ $admin->id }}" name="password" type="password" class="field" autocomplete="new-password" minlength="12" maxlength="72" required>
                            </div>
                            <div>
                                <label class="field-label" for="reset-confirm-{{ $admin->id }}">Ulangi kata sandi</label>
                                <input id="reset-confirm-{{ $admin->id }}" name="password_confirmation" type="password" class="field" autocomplete="new-password" minlength="12" maxlength="72" required>
                            </div>
                            <button class="button primary" type="submit">Simpan Kata Sandi</button>
                        </form>
                    </details>
                </div>
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $admins->links() }}</div>
@endif
@endsection
