<?php

namespace Database\Factories;

use App\Enums\NotificationStatus;
use App\Models\NotificationLog;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationLog>
 */
class NotificationLogFactory extends Factory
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
            'channel' => 'telegram',
            'event_type' => 'ticket.created',
            'destination' => '-1000000000000',
            'message' => fake()->sentence(),
            'status' => NotificationStatus::Pending,
            'response' => null,
            'sent_at' => null,
        ];
    }
}
