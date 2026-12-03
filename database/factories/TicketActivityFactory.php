<?php

namespace Database\Factories;

use App\Enums\ActivityVisibility;
use App\Models\Ticket;
use App\Models\TicketActivity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketActivity>
 */
class TicketActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'it_personnel_id' => null,
            'activity_type' => 'troubleshooting',
            'visibility' => ActivityVisibility::Internal,
            'description' => fake()->paragraph(),
        ];
    }

    public function public(): static
    {
        return $this->state(fn (array $attributes) => [
            'visibility' => ActivityVisibility::Public,
        ]);
    }
}
