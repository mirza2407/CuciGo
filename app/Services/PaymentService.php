<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(private readonly WhatsAppService $whatsApp) {}

    public function record(Order $order, int $amount, int $actorId): void
    {
        DB::transaction(function () use ($order, $amount, $actorId) {
            $locked = $this->lock($order);
            if ($locked->current_status !== WorkflowService::READY) {
                throw ValidationException::withMessages(['amount' => 'Pembayaran dapat dicatat saat laundry siap diambil.']);
            }
            if ($locked->payment_status === WorkflowService::PAID || $locked->payment()->exists()) {
                throw ValidationException::withMessages(['amount' => 'Pembayaran sudah tercatat.']);
            }
            if ($amount !== $locked->total_price) {
                throw ValidationException::withMessages(['amount' => 'Jumlah pembayaran harus sama dengan total tagihan.']);
            }

            $locked->payment()->create([
                'amount' => $amount,
                'received_by' => $actorId,
                'paid_at' => now(),
            ]);
            $locked->update(['payment_status' => WorkflowService::PAID]);
        }, attempts: 3);
    }

    public function complete(Order $order, bool $confirmed, int $actorId): void
    {
        if (! $confirmed) {
            throw ValidationException::withMessages(['confirmed' => 'Konfirmasi bahwa laundry sudah diambil.']);
        }

        DB::transaction(function () use ($order, $actorId) {
            $locked = $this->lock($order);
            $payment = $locked->payment()->first();

            if ($locked->current_status !== WorkflowService::READY || $locked->payment_status !== WorkflowService::PAID
                || $payment === null || $payment->amount !== $locked->total_price) {
                throw ValidationException::withMessages(['confirmed' => 'Order harus siap diambil dan memiliki pembayaran lunas.']);
            }

            $now = now();
            $locked->update([
                'current_status' => WorkflowService::COMPLETED,
                'picked_up_at' => $now,
                'completed_at' => $now,
                'completed_by' => $actorId,
            ]);
            $locked->statusHistories()->create([
                'previous_status' => WorkflowService::READY,
                'new_status' => WorkflowService::COMPLETED,
                'updated_by' => $actorId,
                'created_at' => $now,
            ]);
            $this->whatsApp->skipObsolete($locked);
        }, attempts: 3);
    }

    private function lock(Order $order): Order
    {
        return Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
    }
}
