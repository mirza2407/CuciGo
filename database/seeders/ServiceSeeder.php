<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public const SERVICES = [
        'cuci-saja' => ['name' => 'Cuci Saja', 'description' => 'Cuci dan kering', 'price_per_kg' => 8000],
        'setrika-saja' => ['name' => 'Setrika Saja', 'description' => 'Setrika saja', 'price_per_kg' => 6000],
        'cuci-setrika' => ['name' => 'Cuci Setrika', 'description' => 'Cuci, kering, dan setrika', 'price_per_kg' => 12000],
    ];

    public function run(): void
    {
        foreach (self::SERVICES as $slug => $attributes) {
            Service::query()->firstOrCreate(['slug' => $slug], $attributes);
        }
    }
}
