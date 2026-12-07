<?php

namespace App\Models;

use App\Focus\Progress;
use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable([
    'roadmap_id',
    'parent_id',
    'title',
    'notes',
    'sort',
    'due_date',
    'color',
    'estimate_minutes',
    'done_at',
])]
class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort' => 'integer',
            'due_date' => 'date',
            'estimate_minutes' => 'integer',
            'done_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Roadmap, $this>
     */
    public function roadmap(): BelongsTo
    {
        return $this->belongsTo(Roadmap::class);
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'parent_id');
    }

    /**
     * @return HasMany<Item, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Item::class, 'parent_id')
            ->orderBy('sort')
            ->orderBy('id');
    }

    /**
     * @return HasMany<FocusSession, $this>
     */
    public function focusSessions(): HasMany
    {
        return $this->hasMany(FocusSession::class);
    }

    public function isLeaf(): bool
    {
        if ($this->relationLoaded('children')) {
            return $this->children->isEmpty();
        }

        return ! $this->children()->exists();
    }

    /**
     * Hojas del subárbol, en el mismo orden que el árbol.
     *
     * @return Collection<int, Item>
     */
    public function leaves(): Collection
    {
        $this->loadMissing('children');

        if ($this->children->isEmpty()) {
            return collect([$this]);
        }

        return $this->children->flatMap(
            fn (Item $child): Collection => $child->leaves()
        );
    }

    /**
     * El estado del padre es derivado: nunca se guarda en la base de datos.
     */
    public function isFullyDone(): bool
    {
        $leaves = $this->leaves();

        return $leaves->isNotEmpty()
            && $leaves->every(fn (Item $leaf): bool => $leaf->done_at !== null);
    }

    public function isPartiallyDone(): bool
    {
        if ($this->isLeaf()) {
            return false;
        }

        $leaves = $this->leaves();
        $done = $leaves->filter(fn (Item $leaf): bool => $leaf->done_at !== null)->count();

        return $done > 0 && $done < $leaves->count();
    }

    public function isPending(): bool
    {
        return ! $this->isFullyDone() && ! $this->isPartiallyDone();
    }

    public function progress(): Progress
    {
        $leaves = $this->leaves();

        return new Progress(
            $leaves->filter(fn (Item $leaf): bool => $leaf->done_at !== null)->count(),
            $leaves->count(),
        );
    }

    /**
     * Ancestros desde la raíz hasta el padre directo.
     *
     * @return Collection<int, Item>
     */
    public function path(): Collection
    {
        $path = collect();
        $parent = $this->parent;

        while ($parent !== null) {
            $path->prepend($parent);
            $parent = $parent->parent;
        }

        return $path;
    }

    /**
     * @return Collection<int, string>
     */
    public function pathTitles(): Collection
    {
        return $this->path()->map(fn (Item $item): string => $item->title);
    }
}
