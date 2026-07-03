<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'status'      => fake()->randomElement(['completed', 'pending', 'refunded']),
            'total'       => fake()->randomFloat(2, 10, 5000),
            'ordered_at'  => fake()->dateTimeBetween('-2 years', 'now'),
        ];
    }

    public function completed(): static
    {
        return $this->state(['status' => 'completed']);
    }

    public function pending(): static
    {
        return $this->state(['status' => 'pending']);
    }

    public function refunded(): static
    {
        return $this->state(['status' => 'refunded']);
    }
}
