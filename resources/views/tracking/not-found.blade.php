@extends('layouts.guest')
@section('title', 'Order tidak ditemukan')
@section('content')
    <main class="public-shell">
        <div class="public-main">
            <div class="public-top"><x-brand /><h1>Lacak Laundry</h1></div>
            <section class="panel stack">
                <span class="icon-frame warning"><x-icon name="triangle-alert" /></span>
                <h2 class="panel-title">Order tidak ditemukan</h2>
                <p class="muted">Periksa kembali tautan pada nota atau minta bantuan petugas CuciGo.</p>
            </section>
        </div>
    </main>
@endsection
