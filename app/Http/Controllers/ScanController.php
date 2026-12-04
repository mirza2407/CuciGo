<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\QrCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class ScanController extends Controller
{
    public function index(): View
    {
        return view('admin.scan');
    }

    public function resolve(Request $request, QrCodeService $qr): JsonResponse|RedirectResponse
    {
        $fields = $request->validate([
            'mode' => ['required', 'in:scan,manual'],
            'payload' => ['required', 'string', 'max:1024'],
        ]);

        if ($fields['mode'] === 'scan') {
            $token = $qr->scannedToken($fields['payload']);
            if ($token === null) {
                throw ValidationException::withMessages(['payload' => 'QR Code bukan tautan CuciGo yang valid.']);
            }
            $order = Order::query()->where('tracking_token', $token)->first();
        } else {
            $code = strtoupper(trim($fields['payload']));
            if (! preg_match('/\ACG-[0-9]{8}-[A-F0-9]{10}\z/D', $code)) {
                throw ValidationException::withMessages(['payload' => 'Format kode order tidak valid.']);
            }
            $order = Order::query()->where('order_code', $code)->first();
        }

        if (! $order) {
            throw ValidationException::withMessages(['payload' => 'Order tidak ditemukan.']);
        }

        Gate::authorize('view', $order);
        $url = route('admin.orders.show', $order, absolute: false);

        return $request->expectsJson() ? response()->json(compact('url')) : redirect()->to($url);
    }
}
