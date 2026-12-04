<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\AdminAccountRequest;
use App\Models\User;
use App\Services\OrderQuery;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:190']]);
        $search = trim($filters['q'] ?? '');
        $pattern = OrderQuery::literalPattern($search);
        $admins = User::query()->where('role', User::ROLE_ADMIN)
            ->when($search !== '', fn ($query) => $query->where(
                fn ($match) => $match->where('name', 'like', $pattern)->orWhere('email', 'like', $pattern)
            ))
            ->orderBy('name')->orderBy('id')->paginate(15)->withQueryString();

        return view('owner.admins', compact('admins', 'search'));
    }

    public function store(AdminAccountRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $admin = new User;
            $admin->name = $data['name'];
            $admin->email = $data['email'];
            $admin->password = isset($data['password']) ? Hash::make($data['password']) : null;
            $admin->role = User::ROLE_ADMIN;
            $admin->is_active = true;
            $admin->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email ini sudah terdaftar.']);
        }

        return to_route('owner.admins.index')->with('success', 'Akun admin ditambahkan.');
    }

    public function status(AdminAccountRequest $request, User $admin): RedirectResponse
    {
        $active = $request->boolean('is_active');

        DB::transaction(function () use ($admin, $active): void {
            $account = $this->lockAdmin($admin);
            $account->is_active = $active;

            if (! $active) {
                $this->revoke($account);
            }

            $account->save();
        });

        return to_route('owner.admins.index')->with('success', $active ? 'Akun admin diaktifkan.' : 'Akun admin dinonaktifkan.');
    }

    public function password(AdminAccountRequest $request, User $admin): RedirectResponse
    {
        $hash = Hash::make($request->validated('password'));

        DB::transaction(function () use ($admin, $hash): void {
            $account = $this->lockAdmin($admin);
            $account->password = $hash;
            $this->revoke($account);
            $account->save();
        });

        return to_route('owner.admins.index')->with('success', 'Kata sandi cadangan diperbarui.');
    }

    private function lockAdmin(User $admin): User
    {
        return User::query()->whereKey($admin->id)->where('role', User::ROLE_ADMIN)->lockForUpdate()->firstOrFail();
    }

    private function revoke(User $admin): void
    {
        $admin->setRememberToken(Str::random(60));

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                ->where('user_id', $admin->id)->delete();
        }
    }
}
