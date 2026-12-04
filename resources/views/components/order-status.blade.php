@props(['status'])
@php
    $tone = match ($status) {
        'Diterima' => 'neutral',
        'Dicuci', 'Dikeringkan', 'Disetrika' => 'info',
        'Siap Diambil' => 'olive',
        'Selesai', 'Lunas' => 'success',
        'Belum Lunas' => 'warning',
        default => 'neutral',
    };
@endphp
<x-badge :tone="$tone">{{ $status }}</x-badge>
