<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'     => fake()->words(3, true),
            'category' => fake()->randomElement(['Electronics', 'Clothing', 'Food', 'Books', 'Software', 'Home & Garden']),
            'price'    => fake()->randomFloat(2, 1, 999),
        ];
    }
}
