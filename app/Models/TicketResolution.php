<?php

namespace App\Models;

use Database\Factories\TicketResolutionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $ticket_id
 * @property int $resolved_by
 * @property string $resolution_notes
 * @property Carbon $resolved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['ticket_id', 'resolved_by', 'resolution_notes', 'resolved_at'])]
class TicketResolution extends Model
{
    /** @use HasFactory<TicketResolutionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * @return BelongsTo<ItPersonnel, $this>
     */
    public function personnel(): BelongsTo
    {
        return $this->belongsTo(ItPersonnel::class, 'resolved_by');
    }
}
