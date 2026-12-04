<?php

namespace Database\Factories;

use Database\Seeders\ServiceSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return ['slug' => 'cuci-setrika', ...ServiceSeeder::SERVICES['cuci-setrika']];
    }
}
