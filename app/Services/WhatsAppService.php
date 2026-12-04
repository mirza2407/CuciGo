<?php

namespace App\Services;

use App\Jobs\SendOrderReceiptJob;
use App\Jobs\SendPickupReminderJob;
use App\Jobs\SendReadyForPickupNotificationJob;
use App\Models\Customer;
use App\Models\Order;
use App\Models\WhatsAppNotificationLog;
use App\Support\IndonesianPhone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppService
{
    public function __construct(
        private readonly FonnteGateway $gateway,
        private readonly QrCodeService $qr,
    ) {}

    public function configured(): bool
    {
        return $this->gateway->configured();
    }

    /** Call within the transaction that creates or advances the order. */
    public function enqueue(Order $order, string $type): void
    {
        $log = WhatsAppNotificationLog::firstOrCreate([
            'order_id' => $order->id,
            'notification_type' => $type,
        ], [
            'idempotency_key' => $type.':'.$order->id,
        ]);

        if ($log->wasRecentlyCreated) {
            DB::afterCommit(fn () => $this->dispatch($log));
        }
    }

    public function process(int $id, string $type): void
    {
        $orderId = DB::transaction(function () use ($id, $type) {
            $log = WhatsAppNotificationLog::query()
                ->whereKey($id)
                ->where('notification_type', $type)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if (! $log) {
                return null;
            }

            $log->update([
                'status' => 'processing',
                'last_attempt_at' => now(),
                'attempt_count' => $log->attempt_count + 1,
            ]);

            return $log->order_id;
        });

        if ($orderId === null) {
            return;
        }

        $customerId = Order::query()->whereKey($orderId)->value('customer_id');

        // Persist the claim before calling Fonnte so a lost worker cannot lead to a resend.
        // Serialize the final eligibility check and send with pickup and customer edits.
        DB::transaction(function () use ($id, $orderId, $customerId, $type) {
            $customer = Customer::query()->lockForUpdate()->findOrFail($customerId);
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $log = WhatsAppNotificationLog::query()->lockForUpdate()->findOrFail($id);

            if ($log->status !== 'processing') {
                return;
            }

            if (! $this->eligible($order, $type)) {
                $log->update(['status' => 'skipped', 'error_message' => 'Notifikasi pengambilan tidak lagi diperlukan.']);

                return;
            }

            $recipient = $customer->whatsapp_number;
            if ($customer->is_demo || $customer->anonymized_at || ! $recipient || ! preg_match(IndonesianPhone::PATTERN, $recipient)) {
                $log->update(['status' => 'skipped', 'error_message' => 'Nomor tujuan tidak tersedia untuk pengiriman.']);

                return;
            }

            if (! $this->configured()) {
                $log->update(['status' => 'not_configured', 'error_message' => 'Pengiriman WhatsApp belum diaktifkan atau dikonfigurasi.']);

                return;
            }

            $message = $this->message($order, $customer, $type);
            $result = $this->send($order, $type, $recipient, $message);

            $log->update([
                'status' => $result['status'],
                'recipient_number' => $recipient,
                'message' => $message,
                'provider_message_id' => $result['provider_id'] ?? null,
                'sent_at' => $result['status'] === 'accepted' ? now() : null,
                'error_message' => $result['error'] ?? null,
            ]);
        });
    }

    public function skipObsolete(Order $order): void
    {
        WhatsAppNotificationLog::query()
            ->where('order_id', $order->id)
            ->whereIn('notification_type', ['siap_diambil', 'pengingat_pengambilan'])
            ->where('status', 'pending')
            ->update(['status' => 'skipped', 'error_message' => 'Order sudah diambil.']);
    }

    public function scrubCustomer(Order $order): void
    {
        $logs = WhatsAppNotificationLog::query()->where('order_id', $order->id);
        $logs->update(['recipient_number' => null, 'message' => null, 'provider_message_id' => null]);
        $logs->whereIn('status', ['pending', 'failed', 'not_configured'])
            ->update(['status' => 'skipped', 'error_message' => 'Kontak pelanggan telah dihapus.']);
    }

    public function canRetry(WhatsAppNotificationLog $log): bool
    {
        return $log->status === 'failed'
            && $this->configured()
            && $this->eligible($log->order, $log->notification_type);
    }

    public function retry(WhatsAppNotificationLog $notification): bool
    {
        return DB::transaction(function () use ($notification) {
            $order = Order::query()->lockForUpdate()->findOrFail($notification->order_id);
            $log = WhatsAppNotificationLog::query()->lockForUpdate()->findOrFail($notification->id);
            $log->setRelation('order', $order);

            if (! $this->canRetry($log)) {
                return false;
            }

            $log->update(['status' => 'pending', 'queued_at' => null, 'error_message' => null]);
            DB::afterCommit(fn () => $this->dispatch($log));

            return true;
        });
    }

    public function queueDueReminders(): int
    {
        if (! config('whatsapp.pickup_reminder.enabled')) {
            return 0;
        }

        $queued = 0;
        Order::query()
            ->where('current_status', WorkflowService::READY)
            ->where('ready_at', '<=', $this->reminderCutoff())
            ->whereNull('picked_up_at')
            ->whereNull('completed_at')
            ->whereNotIn('id', WhatsAppNotificationLog::query()
                ->select('order_id')->where('notification_type', 'pengingat_pengambilan'))
            ->select('id')
            ->eachById(function (Order $candidate) use (&$queued) {
                DB::transaction(function () use ($candidate, &$queued) {
                    $order = Order::query()->lockForUpdate()->findOrFail($candidate->id);

                    if ($this->eligible($order, 'pengingat_pengambilan') && ! WhatsAppNotificationLog::query()
                        ->where('order_id', $order->id)
                        ->where('notification_type', 'pengingat_pengambilan')
                        ->exists()) {
                        $this->enqueue($order, 'pengingat_pengambilan');
                        $queued++;
                    }
                });
            });

        return $queued;
    }

    public function recoverQueue(): void
    {
        // A process may have ended after transmitting. Never return this claim to pending.
        WhatsAppNotificationLog::query()
            ->where('status', 'processing')
            ->where('last_attempt_at', '<=', now()->subMinutes(10))
            ->update(['status' => 'unknown', 'error_message' => 'Proses terhenti. Periksa riwayat Fonnte.']);

        WhatsAppNotificationLog::query()
            ->where('status', 'pending')
            ->whereNull('queued_at')
            ->where('updated_at', '<=', now()->subMinute())
            ->eachById(fn (WhatsAppNotificationLog $log) => $this->dispatch($log));
    }

    private function dispatch(WhatsAppNotificationLog $log): void
    {
        $job = match ($log->notification_type) {
            'nota_order' => new SendOrderReceiptJob($log->id),
            'siap_diambil' => new SendReadyForPickupNotificationJob($log->id),
            'pengingat_pengambilan' => new SendPickupReminderJob($log->id),
        };

        try {
            Bus::dispatch($job);
            WhatsAppNotificationLog::query()->whereKey($log->id)
                ->where('status', 'pending')
                ->where('attempt_count', (int) $log->attempt_count)
                ->whereNull('queued_at')
                ->update(['queued_at' => now()]);
        } catch (Throwable) {
            // The durable log remains pending. The scheduler will re-enqueue it.
            Log::warning('Unable to dispatch WhatsApp notification job.', ['notification_id' => $log->id]);
        }
    }

    private function eligible(Order $order, string $type): bool
    {
        if ($type === 'nota_order') {
            return true;
        }

        if ($order->current_status !== WorkflowService::READY || $order->completed_at || $order->picked_up_at) {
            return false;
        }

        return $type === 'siap_diambil' || (config('whatsapp.pickup_reminder.enabled')
            && $order->ready_at && $order->ready_at->lte($this->reminderCutoff()));
    }

    private function reminderCutoff(): Carbon
    {
        return now()->subHours((int) config('whatsapp.pickup_reminder.after_hours'));
    }

    private function message(Order $order, Customer $customer, string $type): string
    {
        $name = $customer->name;
        $code = $order->order_code;
        $total = 'Rp'.number_format($order->total_price, 0, ',', '.');
        $bill = $order->payment_status === WorkflowService::PAID ? 'Pembayaran sudah lunas.' : "Total tagihan: {$total}";
        $tracking = $this->qr->url($order->tracking_token);

        if ($type === 'nota_order') {
            $weight = number_format((float) $order->weight_kg, 2, ',', '');
            $estimate = $order->estimated_completion_at->copy()
                ->timezone(config('app.business_timezone', 'Asia/Jakarta'))->format('d/m/Y H:i');
            $details = [
                'Laundry Anda telah kami terima.',
                "Kode: {$code}",
                'Layanan: '.$order->service->name,
                "Berat: {$weight} kg",
                "Total: {$total}",
                "Estimasi: {$estimate} WIB",
            ];
        } else {
            $details = [
                $type === 'siap_diambil'
                    ? "Laundry Anda ({$code}) sudah siap diambil."
                    : "Laundry Anda ({$code}) masih menunggu pengambilan.",
                'Silakan datang ke gerai CuciGo.',
                $bill,
            ];
        }

        return implode("\n", ["Halo, {$name}!", ...$details, '', 'Lacak order:', $tracking, '', 'Terima kasih, CuciGo.']);
    }

    private function send(Order $order, string $type, string $recipient, string $message): array
    {
        if ($type !== 'nota_order') {
            return $this->gateway->send($recipient, $message);
        }

        $qrImage = null;
        if (config('whatsapp.fonnte.attach_qr')) {
            try {
                $qrImage = $this->qr->png($order->tracking_token);
            } catch (Throwable) {
                // Sending the tracking link is still possible if QR generation fails.
            }
        }

        $result = $this->gateway->send($recipient, $message, $qrImage);
        if ($qrImage !== null && empty($result['media_rejected'])) {
            return $result;
        }

        if ($qrImage !== null) {
            $result = $this->gateway->send($recipient, $message);
        }

        $mediaError = 'Gambar QR tidak dilampirkan. Tautan pelacakan ada di pesan.';
        $result['error'] = isset($result['error']) ? $result['error'].' '.$mediaError : $mediaError;

        return $result;
    }
}
