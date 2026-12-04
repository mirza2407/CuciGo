<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = $request->user();
        if ($account && ! $account->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->routeIs('track', 'track.qr')) {
                return $next($request);
            }

            if ($request->expectsJson()) {
                abort(403, 'Akun dinonaktifkan.');
            }

            return redirect()->route('login')->withErrors(['email' => 'Akun dinonaktifkan.']);
        }

        return $next($request);
    }
}
