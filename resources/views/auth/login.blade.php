@extends('layouts.guest')
@section('title', 'Masuk')

@section('content')
<div class="auth-shell">
    <section class="auth-card panel">
        <x-brand />
        <div class="auth-heading">
            <h1>Masuk ke CuciGo</h1>
            <p class="muted">Kelola order dan layanan laundry.</p>
        </div>

        @if (session('status'))
            <p class="notice notice-success" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div class="notice notice-danger" role="alert">
                @foreach ($errors->all() as $message)
                    <p>{{ $message }}</p>
                @endforeach
            </div>
        @endif

        @if ($googleConfigured)
            <a class="button secondary w-full" href="{{ route('google.redirect') }}">
                <x-icon name="log-in" /> Masuk dengan Google
            </a>
            <div class="auth-divider">Atau gunakan email dan kata sandi</div>
        @endif

        <form action="{{ route('login.store') }}" method="POST" class="stack">
            @csrf
            <label class="field-label" for="email">Email
                <input class="field w-full" id="email" name="email" type="email" required maxlength="254"
                    autocomplete="username" value="{{ old('email') }}">
            </label>
            <label class="field-label" for="password">Kata sandi
                <input class="field w-full" id="password" name="password" type="password" required
                    autocomplete="current-password">
            </label>
            <button class="button primary w-full" type="submit"><x-icon name="arrow-right" /> Masuk</button>
        </form>
    </section>
</div>
@endsection
