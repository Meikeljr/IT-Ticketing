<?php

namespace App\Http\Requests;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRatingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to rate the ticket.
     *
     * Only the reporter may rate a ticket, and only after it has been resolved
     * or closed. A ticket can be rated once.
     */
    public function authorize(): bool
    {
        $ticket = $this->route('ticket');

        if (! $ticket instanceof Ticket || $this->user() === null) {
            return false;
        }

        return $ticket->created_by === $this->user()->id
            && in_array($ticket->status, [TicketStatus::Resolved, TicketStatus::Closed], true)
            && ! $ticket->rating()->exists();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
