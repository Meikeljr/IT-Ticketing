<?php

namespace Database\Factories;

use App\Models\ItPersonnel;
use App\Models\Ticket;
use App\Models\TicketResolution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketResolution>
 */
class TicketResolutionFactory extends Factory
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
            'resolved_by' => ItPersonnel::factory(),
            'resolution_notes' => fake()->paragraph(),
            'resolved_at' => now(),
        ];
    }
}
