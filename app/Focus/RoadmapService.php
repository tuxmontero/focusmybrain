<?php

namespace App\Focus;

use App\Models\Item;
use App\Models\Roadmap;
use Illuminate\Support\Facades\DB;

final class RoadmapService
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Roadmap
    {
        return DB::transaction(function () use ($attributes): Roadmap {
            $shouldBeActive = (bool) ($attributes['is_active'] ?? false)
                || Roadmap::query()->count() === 0;

            $roadmap = Roadmap::query()->create([
                'title' => (string) ($attributes['title'] ?? ''),
                'color' => $attributes['color'] ?? null,
                'is_active' => false,
            ]);

            if ($shouldBeActive) {
                $this->activate($roadmap);
            }

            return $roadmap->refresh();
        });
    }

    public function activate(Roadmap $roadmap): void
    {
        DB::transaction(function () use ($roadmap): void {
            Roadmap::query()
                ->whereKeyNot($roadmap->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $roadmap->update(['is_active' => true]);
        });
    }

    public function duplicate(Roadmap $roadmap): Roadmap
    {
        return DB::transaction(function () use ($roadmap): Roadmap {
            $copy = Roadmap::query()->create([
                'title' => "{$roadmap->title} (copia)",
                'color' => $roadmap->color,
                'is_active' => false,
            ]);

            $items = Item::query()
                ->where('roadmap_id', $roadmap->id)
                ->orderBy('id')
                ->get();

            $idMap = [];

            foreach ($items as $item) {
                $newItem = Item::query()->create([
                    'roadmap_id' => $copy->id,
                    'parent_id' => null,
                    'title' => $item->title,
                    'notes' => $item->notes,
                    'sort' => $item->sort,
                    'due_date' => $item->due_date,
                    'color' => $item->color,
                    'estimate_minutes' => $item->estimate_minutes,
                    'done_at' => $item->done_at,
                ]);

                $idMap[$item->id] = $newItem->id;
            }

            foreach ($items as $item) {
                if ($item->parent_id !== null && isset($idMap[$item->parent_id])) {
                    Item::query()
                        ->whereKey($idMap[$item->id])
                        ->update(['parent_id' => $idMap[$item->parent_id]]);
                }
            }

            return $copy->refresh();
        });
    }
}
