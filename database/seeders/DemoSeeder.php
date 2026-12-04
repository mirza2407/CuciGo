<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\PricingService;
use App\Services\WorkflowService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) || config('whatsapp.enabled')) {
            throw new RuntimeException('Data demo hanya tersedia untuk lingkungan lokal/pengujian dengan WhatsApp dinonaktifkan.');
        }

        $actor = User::query()->where('role', 'admin')->where('is_active', true)->first();
        if ($actor === null) {
            throw new RuntimeException('Daftarkan dan aktifkan satu akun administrator sebelum mengisi data demo.');
        }

        $this->call(ServiceSeeder::class);
        $services = Service::query()->whereIn('slug', array_keys(ServiceSeeder::SERVICES))->get()->keyBy('slug');

        $cases = [
            ['cuci-setrika', WorkflowService::READY, 96, false],
            ['cuci-saja', WorkflowService::READY, 54, true],
            ['setrika-saja', WorkflowService::COMPLETED, 48, true],
            ['cuci-setrika', WorkflowService::IRONED, 30, false],
            ['cuci-saja', WorkflowService::WASHED, 5, false],
            ['setrika-saja', WorkflowService::RECEIVED, 1, false],
            ['cuci-setrika', WorkflowService::COMPLETED, 120, true],
            ['cuci-saja', WorkflowService::DRIED, 10, false],
        ];

        DB::transaction(function () use ($actor, $services, $cases) {
            foreach ($cases as $index => [$slug, $status, $hoursAgo, $paid]) {
                $number = $index + 1;
                $customer = Customer::query()->firstOrCreate(
                    ['whatsapp_number' => str_pad((string) $number, 13, '0', STR_PAD_LEFT)],
                    ['name' => "Pelanggan Demo $number", 'is_demo' => true],
                );

                if ($customer->is_demo && ! $customer->orders()->exists()) {
                    $this->addOrder($customer, $services[$slug], $actor, $status, $hoursAgo, $paid, $number);
                }
            }
        }, attempts: 3);
    }

    private function addOrder(Customer $customer, Service $service, User $actor, string $status, int $hoursAgo, bool $paid, int $number): void
    {
        $created = CarbonImmutable::now()->subHours($hoursAgo);
        $estimate = $created->addHours(24);
        $stages = WorkflowService::stages($service->slug);
        $currentIndex = array_search($status, $stages, true);
        $readyIndex = array_search(WorkflowService::READY, $stages, true);
        $updated = $created->addHours($currentIndex);
        $ready = $currentIndex >= $readyIndex ? $created->addHours($readyIndex) : null;
        $completed = $status === WorkflowService::COMPLETED ? $updated : null;
        $weight = (string) ($number + 1).'.25';
        $notes = $number % 3 === 0 ? 'Pisahkan pakaian putih.' : null;
        $order = Order::query()->create([
            'order_code' => 'CG-'.$created->timezone(config('app.business_timezone', 'Asia/Jakarta'))->format('Ymd').'-'.strtoupper(bin2hex(random_bytes(5))),
            'tracking_token' => bin2hex(random_bytes(32)),
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'created_by' => $actor->id,
            'weight_kg' => $weight,
            'price_per_kg' => $service->price_per_kg,
            'total_price' => PricingService::total($weight, $service->price_per_kg),
            'current_status' => $status,
            'payment_status' => $paid ? WorkflowService::PAID : WorkflowService::UNPAID,
            'estimated_completion_at' => $estimate,
            'special_notes' => $notes,
            'ready_at' => $ready,
            'picked_up_at' => $completed,
            'completed_at' => $completed,
            'completed_by' => $completed ? $actor->id : null,
            'created_at' => $created,
            'updated_at' => $updated,
        ]);

        foreach (array_slice($stages, 0, $currentIndex + 1) as $index => $stage) {
            $order->statusHistories()->create([
                'previous_status' => $stages[$index - 1] ?? null,
                'new_status' => $stage,
                'updated_by' => $actor->id,
                'created_at' => $created->addHours($index),
            ]);
        }
        $order->estimateHistories()->create([
            'new_estimated_completion_at' => $estimate,
            'updated_by' => $actor->id,
            'created_at' => $created,
        ]);
        if ($notes !== null) {
            $order->noteHistories()->create(['new_notes' => $notes, 'updated_by' => $actor->id, 'created_at' => $created]);
        }
        if ($paid) {
            $paidAt = $completed ?? $ready?->addMinutes(5);
            $order->payment()->create([
                'amount' => $order->total_price,
                'received_by' => $actor->id,
                'paid_at' => $paidAt,
                'created_at' => $paidAt,
                'updated_at' => $paidAt,
            ]);
            $order->update(['updated_at' => $paidAt]);
        }
    }
}
