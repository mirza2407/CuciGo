<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Throwable;

class AuthController extends Controller
{
    public function show(): View
    {
        return view('auth.login', ['googleConfigured' => $this->googleConfigured()]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $password = $request->validated('password');

        if (strlen($password) > 72 || str_contains($password, "\0")
            || ! Auth::attempt([
                'email' => $request->validated('email'),
                'password' => $password,
                'is_active' => true,
            ])
        ) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak valid.']);
        }

        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();

        return $this->authenticated($request, $user);
    }

    public function redirectToGoogle(): RedirectResponse
    {
        if (! $this->googleConfigured()) {
            return $this->googleFailure('Google belum dikonfigurasi. Gunakan email dan kata sandi.');
        }

        return Socialite::driver('google')->redirect();
    }

    public function googleCallback(Request $request): RedirectResponse
    {
        if (! $this->googleConfigured()) {
            return $this->googleFailure('Google belum dikonfigurasi. Gunakan email dan kata sandi.');
        }

        try {
            $identity = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return $this->googleFailure('Sesi Google tidak valid. Silakan masuk kembali.');
        } catch (Throwable) {
            return $this->googleFailure('Google gagal memverifikasi akun. Coba lagi atau masuk dengan email dan kata sandi.');
        }

        $user = $this->linkVerifiedIdentity($identity);
        if (! $user) {
            return $this->googleFailure('Akun Google tidak dapat digunakan. Hubungi pemilik usaha.');
        }

        Auth::login($user);

        return $this->authenticated($request, $user);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar.');
    }

    private function linkVerifiedIdentity(GoogleUser $identity): ?User
    {
        $email = $identity->getEmail();
        $subject = $identity->getId();

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ! is_string($subject) || $subject === '' || strlen($subject) > 255
            || ($identity->getRaw()['email_verified'] ?? null) !== true
        ) {
            return null;
        }

        try {
            return DB::transaction(function () use ($email, $subject): ?User {
                $user = User::where('email', Str::lower($email))->lockForUpdate()->first();
                if (! $user?->is_active || ($user->google_id !== null && $user->google_id !== $subject)) {
                    return null;
                }

                $user->forceFill(['google_id' => $subject, 'last_login_at' => now()])->save();

                return $user;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }

    private function googleConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    private function authenticated(Request $request, User $user): RedirectResponse
    {
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->route($user->dashboardRoute());
    }

    private function googleFailure(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }
}
