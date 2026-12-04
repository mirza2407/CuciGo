<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use App\Services\PricingService;
use App\Services\WorkflowService;
use App\Support\BusinessTime;
use Database\Seeders\ServiceSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_code' => 'CG-'.BusinessTime::now()->format('Ymd').'-'.strtoupper(bin2hex(random_bytes(5))),
            'tracking_token' => bin2hex(random_bytes(32)),
            'submission_uuid' => Str::uuid()->toString(),
            'customer_id' => Customer::factory(),
            'service_id' => fn () => Service::query()->firstOrCreate(['slug' => 'cuci-setrika'], ServiceSeeder::SERVICES['cuci-setrika'])->id,
            'created_by' => User::factory()->state(['role' => 'admin', 'is_active' => true]),
            'weight_kg' => '2.50',
            'price_per_kg' => fn (array $attributes) => Service::query()->findOrFail($attributes['service_id'])->price_per_kg,
            'total_price' => fn (array $attributes) => PricingService::total((string) $attributes['weight_kg'], $attributes['price_per_kg']),
            'current_status' => WorkflowService::RECEIVED,
            'payment_status' => WorkflowService::UNPAID,
            'estimated_completion_at' => now()->addDay(),
        ];
    }

    public function ready(): static
    {
        return $this->state(['current_status' => WorkflowService::READY, 'ready_at' => now()]);
    }
}
