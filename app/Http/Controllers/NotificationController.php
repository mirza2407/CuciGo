<?php

namespace App\Http\Controllers;

use App\Http\Requests\NotificationFiltersRequest;
use App\Models\WhatsAppNotificationLog;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(NotificationFiltersRequest $request, WhatsAppService $whatsApp): View
    {
        $filters = $request->validated();
        $search = $filters['q'] ?? '';
        $timezone = config('app.business_timezone', 'Asia/Jakarta');
        $logs = WhatsAppNotificationLog::query()
            ->with(['order.customer'])
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('notification_type', $type))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $pattern = '%'.$search.'%';
                $query->whereHas('order', function ($orders) use ($pattern) {
                    $orders->where('order_code', 'like', $pattern)
                        ->orWhereHas('customer', fn ($customers) => $customers->where('name', 'like', $pattern));
                });
            })
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where(
                'created_at', '>=', Carbon::parse($from, $timezone)->startOfDay()->utc()
            ))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where(
                'created_at', '<', Carbon::parse($to, $timezone)->addDay()->startOfDay()->utc()
            ))
            ->latest()
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $retryable = $logs->getCollection()
            ->filter(fn (WhatsAppNotificationLog $log) => $whatsApp->canRetry($log))
            ->modelKeys();

        return view('admin.notifications.index', [
            'logs' => $logs,
            'retryable' => $retryable,
            'types' => WhatsAppNotificationLog::TYPES,
            'statuses' => WhatsAppNotificationLog::STATUSES,
            'configured' => $whatsApp->configured(),
            'timezone' => $timezone,
        ]);
    }

    public function retry(WhatsAppNotificationLog $notification, WhatsAppService $whatsApp): RedirectResponse
    {
        if (! $whatsApp->retry($notification)) {
            return back()->withErrors(['notification' => 'Notifikasi ini tidak bisa dikirim ulang.']);
        }

        return back()->with('success', 'Notifikasi dimasukkan kembali ke antrean.');
    }
}
