<?php

namespace App\Models;

use App\Enums\ActivityVisibility;
use Database\Factories\TicketActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $ticket_id
 * @property int|null $it_personnel_id
 * @property string $activity_type
 * @property ActivityVisibility $visibility
 * @property string $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['ticket_id', 'it_personnel_id', 'activity_type', 'visibility', 'description'])]
class TicketActivity extends Model
{
    /** @use HasFactory<TicketActivityFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visibility' => ActivityVisibility::class,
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
        return $this->belongsTo(ItPersonnel::class, 'it_personnel_id');
    }

    /**
     * @param  Builder<TicketActivity>  $query
     */
    #[Scope]
    protected function visibleToUsers(Builder $query): void
    {
        $query->where('visibility', ActivityVisibility::Public);
    }
}
