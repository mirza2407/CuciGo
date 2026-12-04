<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\QrCodeService;
use App\Services\WorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

final class TrackingController extends Controller
{
    private const PRIVATE_HEADERS = [
        'Cache-Control' => 'private, no-store, max-age=0',
        'Referrer-Policy' => 'no-referrer',
        'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        'X-Content-Type-Options' => 'nosniff',
    ];

    public function show(Request $request, string $token, QrCodeService $qr): Response
    {
        $order = $qr->validToken($token)
            ? Order::query()->where('tracking_token', $token)->first()
            : null;

        if (! $order) {
            return response()->view('tracking.not-found', [], 404, self::PRIVATE_HEADERS);
        }

        $user = $request->user();
        if ($user?->is_active && Gate::allows('view', $order)) {
            $destination = match ($user->role) {
                'admin' => 'admin.orders.show',
                'owner' => 'owner.orders.show',
                default => null,
            };

            if ($destination) {
                return redirect()->route($destination, $order)->withHeaders(self::PRIVATE_HEADERS);
            }
        }

        $order->load(['customer:id,name,anonymized_at', 'service:id,name,slug']);
        $histories = $order->statusHistories()->get(['new_status', 'created_at']);
        $times = $histories->mapWithKeys(fn ($history) => [$history->new_status => $history->created_at]);
        $stages = WorkflowService::stages($order->service->slug);

        $tracking = [
            'code' => $order->order_code,
            'customer' => $order->customer->anonymized_at ? 'Pelanggan' : $this->maskName($order->customer->name),
            'service' => $order->service->name,
            'status' => $order->current_status,
            'estimate' => $order->estimated_completion_at,
            'latest' => $histories->max('created_at') ?? $order->created_at,
            'overdue' => $order->isOverdue(),
            'steps' => array_map(fn (string $status) => ['status' => $status, 'time' => $times->get($status)], $stages),
        ];

        return response()->view('tracking.show', compact('tracking'), 200, self::PRIVATE_HEADERS);
    }

    public function image(string $token, QrCodeService $qr): Response
    {
        $headers = [...self::PRIVATE_HEADERS, 'Content-Type' => 'image/png'];
        if (! $qr->validToken($token) || ! Order::query()->where('tracking_token', $token)->exists()) {
            return response('', 404, $headers);
        }

        return response($qr->png($token), 200, $headers);
    }

    private function maskName(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return implode(' ', array_map(function (string $word): string {
            $length = mb_strlen($word);

            return $length <= 1 ? '•' : mb_substr($word, 0, 1).str_repeat('•', min(6, $length - 1));
        }, $words));
    }
}
