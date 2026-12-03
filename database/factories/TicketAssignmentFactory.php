<?php

namespace Database\Factories;

use App\Models\ItPersonnel;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketAssignment>
 */
class TicketAssignmentFactory extends Factory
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
            'it_personnel_id' => ItPersonnel::factory(),
            'assigned_at' => now(),
            'unassigned_at' => null,
        ];
    }
}
