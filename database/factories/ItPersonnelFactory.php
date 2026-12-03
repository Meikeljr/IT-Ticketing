<?php

namespace Database\Factories;

use App\Models\ItPersonnel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItPersonnel>
 */
class ItPersonnelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the personnel is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
