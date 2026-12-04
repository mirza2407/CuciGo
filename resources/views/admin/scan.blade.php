@extends('layouts.app')
@section('title', 'Scan QR')
@section('content')
    <x-page-heading title="Scan QR" />
    <div class="page-grid pair">
        <section class="panel stack" x-data="qrScanner" data-resolver="{{ route('admin.scan.resolve', absolute: false) }}">
            <h2 class="panel-title">Pindai kode QR</h2>
            <div class="camera-preview">
                <div id="order-camera" x-ref="reader"></div>
                <div class="camera-placeholder" x-show="!active">
                    <x-icon name="scan-line" />
                    <span x-text="starting ? 'Menyiapkan kamera…' : 'Kamera belum aktif'">Kamera belum aktif</span>
                </div>
            </div>
            <div x-cloak x-show="cameras.length > 0 && active">
                <label for="scanner-camera" class="field-label">Pilih kamera</label>
                <select id="scanner-camera" class="field" x-model="cameraId" @change="switchCamera">
                    <template x-for="(camera, index) in cameras" :key="camera.id">
                        <option :value="camera.id" x-text="camera.label || 'Kamera ' + (index + 1)"></option>
                    </template>
                </select>
            </div>
            <p class="muted" aria-live="polite" x-text="message"></p>
            <div class="actions">
                <button type="button" class="button primary" x-show="!active" :disabled="starting" @click="activate"><x-icon name="video" /> Aktifkan kamera</button>
                <button type="button" class="button secondary" x-cloak x-show="active || starting" @click="stop"><x-icon name="x" /> Tutup kamera</button>
            </div>
        </section>
        <section class="panel stack self-start">
            <h2 class="panel-title">Pencarian manual</h2>
            <form action="{{ route('admin.scan.resolve') }}" method="post" class="stack">
                @csrf
                <input type="hidden" name="mode" value="manual">
                <div>
                    <label for="manual-order-code" class="field-label">Kode order</label>
                    <input id="manual-order-code" class="field" name="payload" value="{{ old('payload') }}" maxlength="32" autocomplete="off" autocapitalize="characters" required>
                </div>
                <div><button class="button primary"><x-icon name="search" /> Cari order</button></div>
            </form>
        </section>
    </div>
@endsection
