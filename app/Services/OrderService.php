<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Support\BusinessTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private readonly WhatsAppService $whatsApp) {}

    public function create(array $input, int $actorId): Order
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($input, $actorId) {
                    $existing = $this->submitted($input['submission_uuid'], $actorId);
                    if ($existing) {
                        return $existing;
                    }

                    $estimate = BusinessTime::local($input['estimate_date'], $input['estimate_time'])->utc();
                    $this->validateEstimate($estimate);
                    $customer = $this->resolveCustomer($input);
                    $service = Service::query()->whereKey($input['service_id'])->sharedLock()->firstOrFail();
                    $order = Order::query()->create([
                        'order_code' => $this->newOrderCode(),
                        'tracking_token' => bin2hex(random_bytes(32)),
                        'submission_uuid' => $input['submission_uuid'],
                        'customer_id' => $customer->id,
                        'service_id' => $service->id,
                        'created_by' => $actorId,
                        'weight_kg' => $input['weight_kg'],
                        'price_per_kg' => $service->price_per_kg,
                        'total_price' => PricingService::total((string) $input['weight_kg'], $service->price_per_kg),
                        'estimated_completion_at' => $estimate,
                        'special_notes' => $input['special_notes'] ?? null,
                        'current_status' => WorkflowService::RECEIVED,
                        'payment_status' => WorkflowService::UNPAID,
                    ]);
                    $this->recordStage($order, null, $actorId);
                    $order->estimateHistories()->create([
                        'new_estimated_completion_at' => $estimate,
                        'updated_by' => $actorId,
                    ]);
                    if ($order->special_notes !== null) {
                        $order->noteHistories()->create(['new_notes' => $order->special_notes, 'updated_by' => $actorId]);
                    }

                    $order->setRelation('customer', $customer)->setRelation('service', $service);
                    $this->whatsApp->enqueue($order, 'nota_order');

                    return $order;
                }, attempts: 3);
            } catch (UniqueConstraintViolationException $error) {
                $existing = $this->submitted($input['submission_uuid'], $actorId);
                if ($existing) {
                    return $existing;
                }

                $constraint = (string) ($error->errorInfo[2] ?? '');
                if (str_contains($constraint, 'customers_whatsapp_number_unique')) {
                    throw ValidationException::withMessages([
                        'new_customer_whatsapp' => 'Nomor WhatsApp sudah terdaftar. Pilih pelanggan yang ada.',
                    ]);
                }

                if ($attempt >= 3 || ! preg_match('/orders_(order_code|tracking_token)_unique/', $constraint)) {
                    throw $error;
                }
            }
        }
    }

    public function advance(Order $order, string $target, int $actorId): void
    {
        DB::transaction(function () use ($order, $target, $actorId) {
            $locked = $this->lock($order);
            $previous = $locked->current_status;
            $next = WorkflowService::nextStage($locked->service->slug, $previous);

            if ($target !== $next) {
                throw ValidationException::withMessages(['target_status' => 'Tahap berikutnya sudah berubah atau tidak valid. Muat ulang rincian order.']);
            }

            $locked->current_status = $next;
            if ($next === WorkflowService::READY) {
                $locked->ready_at = now();
            }
            $locked->save();
            $this->recordStage($locked, $previous, $actorId);

            if ($next === WorkflowService::READY) {
                $this->whatsApp->enqueue($locked, 'siap_diambil');
            }
        }, attempts: 3);
    }

    public function updateEstimate(Order $order, CarbonImmutable $estimate, ?string $reason, int $actorId): void
    {
        DB::transaction(function () use ($order, $estimate, $reason, $actorId) {
            $locked = $this->lockForPreparation($order, 'estimate_date');
            $this->validateEstimate($estimate);
            if ($locked->estimated_completion_at->equalTo($estimate)) {
                return;
            }

            $locked->estimateHistories()->create([
                'previous_estimated_completion_at' => $locked->estimated_completion_at,
                'new_estimated_completion_at' => $estimate,
                'change_reason' => $reason,
                'updated_by' => $actorId,
            ]);
            $locked->update(['estimated_completion_at' => $estimate]);
        }, attempts: 3);
    }

    public function updateNotes(Order $order, ?string $notes, int $actorId): void
    {
        DB::transaction(function () use ($order, $notes, $actorId) {
            $locked = $this->lockForPreparation($order, 'special_notes');
            if ($locked->special_notes === $notes) {
                return;
            }

            $locked->noteHistories()->create([
                'previous_notes' => $locked->special_notes,
                'new_notes' => $notes,
                'updated_by' => $actorId,
            ]);
            $locked->update(['special_notes' => $notes]);
        }, attempts: 3);
    }

    private function submitted(string $uuid, int $actorId): ?Order
    {
        return Order::query()->where('submission_uuid', $uuid)->where('created_by', $actorId)->first();
    }

    private function resolveCustomer(array $input): Customer
    {
        if ($input['customer_mode'] === 'existing') {
            $customer = Customer::query()->whereKey($input['customer_id'])->lockForUpdate()->first();
            if (! $customer || $customer->anonymized_at) {
                throw ValidationException::withMessages(['customer_id' => 'Pelanggan tidak tersedia. Pilih pelanggan lain.']);
            }

            return $customer;
        }

        return Customer::query()->create([
            'name' => $input['new_customer_name'],
            'whatsapp_number' => $input['new_customer_whatsapp'],
        ]);
    }

    private function newOrderCode(): string
    {
        return 'CG-'.BusinessTime::now()->format('Ymd').'-'.strtoupper(bin2hex(random_bytes(5)));
    }

    private function validateEstimate(CarbonImmutable $estimate): void
    {
        if ($estimate->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages(['estimate_date' => 'Estimasi selesai harus di waktu mendatang.']);
        }
    }

    private function lock(Order $order): Order
    {
        return Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
    }

    private function lockForPreparation(Order $order, string $errorField): Order
    {
        $locked = $this->lock($order);
        if (! WorkflowService::inPreparation($locked->current_status)) {
            throw ValidationException::withMessages([$errorField => 'Perubahan hanya dapat dilakukan sebelum laundry siap diambil.']);
        }

        return $locked;
    }

    private function recordStage(Order $order, ?string $previous, int $actorId): void
    {
        $order->statusHistories()->create([
            'previous_status' => $previous,
            'new_status' => $order->current_status,
            'updated_by' => $actorId,
        ]);
    }
}
