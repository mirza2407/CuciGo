<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerService
{
    public function __construct(private readonly WhatsAppService $whatsApp) {}

    public function create(array $data): Customer
    {
        try {
            return Customer::query()->create($data);
        } catch (UniqueConstraintViolationException) {
            throw $this->duplicatePhone();
        }
    }

    public function update(Customer $customer, array $data): void
    {
        try {
            DB::transaction(function () use ($customer, $data) {
                $locked = Customer::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();
                if ($locked->anonymized_at || $locked->is_demo) {
                    throw ValidationException::withMessages(['name' => 'Data pelanggan ini tidak dapat diubah.']);
                }

                $locked->update($data);
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw $this->duplicatePhone();
        }
    }

    public function anonymize(Customer $customer): void
    {
        DB::transaction(function () use ($customer) {
            $locked = Customer::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();
            if ($locked->anonymized_at) {
                return;
            }

            if ($locked->orders()->where('current_status', '<>', WorkflowService::COMPLETED)->exists()) {
                throw ValidationException::withMessages(['confirmed' => 'Selesaikan semua order aktif sebelum menganonimkan pelanggan.']);
            }

            $locked->update([
                'name' => 'Pelanggan anonim',
                'whatsapp_number' => null,
                'anonymized_at' => now(),
            ]);
            $locked->orders()->lockForUpdate()->chunkById(100, function ($orders) {
                foreach ($orders as $order) {
                    $this->scrubOrder($order);
                }
            });
        }, attempts: 3);
    }

    private function scrubOrder(Order $order): void
    {
        $order->update(['special_notes' => null]);
        $order->noteHistories()->update(['previous_notes' => null, 'new_notes' => null]);
        $order->estimateHistories()->update(['change_reason' => null]);
        $this->whatsApp->scrubCustomer($order);
    }

    private function duplicatePhone(): ValidationException
    {
        return ValidationException::withMessages(['whatsapp_number' => 'Nomor WhatsApp sudah terdaftar.']);
    }
}
