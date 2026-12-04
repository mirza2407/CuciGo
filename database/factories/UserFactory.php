<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('Cucigo-fixture-only!'),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ];
    }

    public function owner(): static
    {
        return $this->state(['role' => User::ROLE_OWNER]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
