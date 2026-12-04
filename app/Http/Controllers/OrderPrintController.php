<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

final class OrderPrintController extends Controller
{
    public function receipt(Order $order, QrCodeService $qr): Response
    {
        Gate::authorize('view', $order);
        $order->loadMissing(['customer', 'service']);
        $trackingUrl = $qr->url($order->tracking_token);

        return $this->printView('print.receipt', compact('order', 'trackingUrl'));
    }

    public function label(Request $request, Order $order): Response
    {
        Gate::authorize('view', $order);
        $order->loadMissing(['customer', 'service']);
        $a4 = $request->query('paper') === 'a4';
        $shortName = str($order->customer->name)->limit(18)->toString();

        return $this->printView('print.label', compact('order', 'a4', 'shortName'));
    }

    private function printView(string $view, array $data): Response
    {
        return response()->view($view, $data, 200, [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
