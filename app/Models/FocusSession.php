<?php

namespace App\Models;

use Database\Factories\FocusSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['item_id', 'type', 'minutes_planned', 'started_at', 'ended_at', 'completed'])]
class FocusSession extends Model
{
    /** @use HasFactory<FocusSessionFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'minutes_planned' => 'integer',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'completed' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * @param  Builder<FocusSession>  $query
     */
    public function scopeRunning(Builder $query): void
    {
        $query->whereNull('ended_at')->where('completed', false);
    }
}
