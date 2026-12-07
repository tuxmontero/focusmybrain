<?php

namespace App\Focus;

use App\Models\Item;
use App\Models\Roadmap;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class RoadmapTreeService
{
    private const EDITABLE_ATTRIBUTES = [
        'title',
        'notes',
        'due_date',
        'color',
        'estimate_minutes',
    ];

    /**
     * Árbol de ítems raíz con la relación children cargada y ordenada.
     *
     * @return Collection<int, Item>
     */
    public function tree(Roadmap $roadmap): Collection
    {
        $items = Item::query()
            ->where('roadmap_id', $roadmap->id)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        $grouped = $items->groupBy(fn (Item $item): int => $item->parent_id ?? 0);

        $build = function (int $parentId) use (&$build, $grouped): Collection {
            $children = $grouped->get($parentId, collect());

            return $children
                ->each(function (Item $item) use (&$build): void {
                    $item->setRelation('children', $build($item->id));
                })
                ->values();
        };

        return $build(0);
    }

    /**
     * Hojas en orden DFS (el mismo que se ve en el roadmap).
     *
     * @return Collection<int, Item>
     */
    public function leavesInOrder(Roadmap $roadmap): Collection
    {
        return $this->flattenLeaves($this->tree($roadmap));
    }

    public function currentStep(Roadmap $roadmap): ?Item
    {
        return $this->leavesInOrder($roadmap)
            ->first(fn (Item $leaf): bool => $leaf->done_at === null);
    }

    public function nextStep(Roadmap $roadmap): ?Item
    {
        return $this->incompleteSteps($roadmap)
            ->skip(1)
            ->first();
    }

    /**
     * @return Collection<int, Item>
     */
    public function incompleteSteps(Roadmap $roadmap): Collection
    {
        return $this->leavesInOrder($roadmap)
            ->filter(fn (Item $leaf): bool => $leaf->done_at === null)
            ->values();
    }

    public function progress(Roadmap $roadmap): Progress
    {
        $leaves = $this->leavesInOrder($roadmap);

        return new Progress(
            $leaves->filter(fn (Item $leaf): bool => $leaf->done_at !== null)->count(),
            $leaves->count(),
        );
    }

    public function progressFor(Item $item): Progress
    {
        return $item->progress();
    }

    public function setDone(Item $item, bool $done, ?CarbonInterface $at = null): void
    {
        DB::transaction(function () use ($item, $done, $at): void {
            $leafIds = $this->leafIds($item);

            if ($leafIds === []) {
                return;
            }

            Item::query()
                ->whereIn('id', $leafIds)
                ->update(['done_at' => $done ? ($at ?? now()) : null]);

            if (! in_array($item->id, $leafIds, true)) {
                $item->forceFill(['done_at' => null])->saveQuietly();
            }

            $item->unsetRelation('children');
            $item->refresh();
        });
    }

    public function toggle(Item $item): void
    {
        $this->setDone($item, ! $item->isFullyDone());
    }

    /**
     * Convierte una hoja en padre y devuelve el nuevo primer hijo.
     */
    public function split(Item $item, string $title = ''): Item
    {
        return DB::transaction(function () use ($item, $title): Item {
            $item->loadMissing('children');

            if ($item->children->isNotEmpty()) {
                throw new InvalidArgumentException('Solo se puede dividir una hoja.');
            }

            $item->update(['done_at' => null]);

            return Item::query()->create([
                'roadmap_id' => $item->roadmap_id,
                'parent_id' => $item->id,
                'title' => $title,
                'sort' => 0,
                'color' => $item->color,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function addChild(Item $parent, array $attributes = []): Item
    {
        return DB::transaction(function () use ($parent, $attributes): Item {
            $parent->update(['done_at' => null]);

            $max = Item::query()->where('parent_id', $parent->id)->max('sort');
            $sort = $max === null ? 0 : ((int) $max) + 1;

            return Item::query()->create([
                'roadmap_id' => $parent->roadmap_id,
                'parent_id' => $parent->id,
                'title' => '',
                'sort' => $sort,
                ...$this->fillableAttributes($attributes),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function addRoot(Roadmap $roadmap, array $attributes = []): Item
    {
        return DB::transaction(function () use ($roadmap, $attributes): Item {
            $max = Item::query()
                ->where('roadmap_id', $roadmap->id)
                ->whereNull('parent_id')
                ->max('sort');

            $sort = $max === null ? 0 : ((int) $max) + 1;

            return Item::query()->create([
                'roadmap_id' => $roadmap->id,
                'parent_id' => null,
                'title' => '',
                'sort' => $sort,
                ...$this->fillableAttributes($attributes),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function addSibling(Item $sibling, array $attributes = []): Item
    {
        return DB::transaction(function () use ($sibling, $attributes): Item {
            $parentId = $sibling->parent_id;
            $siblings = $this->siblings($sibling->roadmap_id, $parentId)->get();

            $new = Item::query()->create([
                'roadmap_id' => $sibling->roadmap_id,
                'parent_id' => $parentId,
                'title' => '',
                'sort' => 0,
                ...$this->fillableAttributes($attributes),
            ]);

            $position = $siblings->search(fn (Item $item): bool => $item->id === $sibling->id);
            $siblings->splice($position === false ? $siblings->count() : $position + 1, 0, [$new]);

            $this->persistOrder($siblings);

            if ($parentId !== null) {
                Item::query()->whereKey($parentId)->update(['done_at' => null]);
            }

            return $new->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Item $item, array $attributes): Item
    {
        return DB::transaction(function () use ($item, $attributes): Item {
            $item->update($this->fillableAttributes($attributes));

            return $item->refresh();
        });
    }

    public function move(Item $item, ?Item $newParent, ?int $position = null): void
    {
        DB::transaction(function () use ($item, $newParent, $position): void {
            if ($newParent !== null && $newParent->roadmap_id !== $item->roadmap_id) {
                throw new InvalidArgumentException('No se puede mover un ítem a otro roadmap.');
            }

            if ($newParent !== null && in_array($newParent->id, $this->subtreeIds($item), true)) {
                throw new InvalidArgumentException('Un ítem no puede ser hijo de sí mismo ni de un descendiente.');
            }

            $oldParentId = $item->parent_id;
            $newParentId = $newParent?->id;

            $targetSiblings = $this->siblings($item->roadmap_id, $newParentId)
                ->whereKeyNot($item->id)
                ->get();

            $index = $position === null
                ? $targetSiblings->count()
                : max(0, min($position, $targetSiblings->count()));

            $item->update(['parent_id' => $newParentId, 'sort' => 0]);
            $targetSiblings->splice($index, 0, [$item]);
            $this->persistOrder($targetSiblings);

            if ($oldParentId !== $newParentId) {
                $oldSiblings = $this->siblings($item->roadmap_id, $oldParentId)
                    ->whereKeyNot($item->id)
                    ->get();

                $this->persistOrder($oldSiblings);
            }

            if ($newParentId !== null) {
                Item::query()->whereKey($newParentId)->update(['done_at' => null]);
            }
        });
    }

    public function indent(Item $item): void
    {
        DB::transaction(function () use ($item): void {
            $siblings = $this->siblings($item->roadmap_id, $item->parent_id)->get();
            $index = $siblings->search(fn (Item $sibling): bool => $sibling->id === $item->id);

            if ($index === false || $index === 0) {
                throw new InvalidArgumentException('No hay un hermano anterior para anidar.');
            }

            $this->move($item, $siblings->get($index - 1));
        });
    }

    public function outdent(Item $item): void
    {
        DB::transaction(function () use ($item): void {
            $parent = $item->parent;

            if ($parent === null) {
                return;
            }

            $grandParent = $parent->parent;
            $siblings = $this->siblings($item->roadmap_id, $grandParent?->id)->get();
            $index = $siblings->search(fn (Item $sibling): bool => $sibling->id === $parent->id);

            $this->move(
                $item,
                $grandParent,
                $index === false ? null : $index + 1,
            );
        });
    }

    public function delete(Item $item): void
    {
        DB::transaction(function () use ($item): void {
            $roadmapId = $item->roadmap_id;
            $parentId = $item->parent_id;

            $item->delete();

            $this->persistOrder(
                $this->siblings($roadmapId, $parentId)->get()
            );
        });
    }

    /**
     * @param  Collection<int, Item>  $items
     * @return Collection<int, Item>
     */
    private function flattenLeaves(Collection $items): Collection
    {
        return $items->flatMap(function (Item $item): Collection {
            return $item->children->isEmpty()
                ? collect([$item])
                : $this->flattenLeaves($item->children);
        })->values();
    }

    /**
     * @return array<int, int>
     */
    private function leafIds(Item $item): array
    {
        $rows = Item::query()
            ->where('roadmap_id', $item->roadmap_id)
            ->get(['id', 'parent_id']);

        $children = $rows->groupBy(fn (Item $row): int => $row->parent_id ?? 0);
        $stack = [$item->id];
        $leaves = [];

        while ($stack !== []) {
            $id = (int) array_pop($stack);
            $kids = $children->get($id);

            if ($kids === null || $kids->isEmpty()) {
                $leaves[] = $id;

                continue;
            }

            foreach ($kids as $kid) {
                $stack[] = (int) $kid->id;
            }
        }

        return $leaves;
    }

    /**
     * @return array<int, int>
     */
    private function subtreeIds(Item $item): array
    {
        $rows = Item::query()
            ->where('roadmap_id', $item->roadmap_id)
            ->get(['id', 'parent_id']);

        $children = $rows->groupBy(fn (Item $row): int => $row->parent_id ?? 0);
        $stack = [$item->id];
        $ids = [];

        while ($stack !== []) {
            $id = (int) array_pop($stack);
            $ids[] = $id;

            foreach ($children->get($id, collect()) as $kid) {
                $stack[] = (int) $kid->id;
            }
        }

        return $ids;
    }

    /**
     * @return Builder<Item>
     */
    private function siblings(int $roadmapId, ?int $parentId): Builder
    {
        return Item::query()
            ->where('roadmap_id', $roadmapId)
            ->when(
                $parentId === null,
                fn (Builder $query): Builder => $query->whereNull('parent_id'),
                fn (Builder $query): Builder => $query->where('parent_id', $parentId),
            )
            ->orderBy('sort')
            ->orderBy('id');
    }

    /**
     * @param  Collection<int, Item>  $items
     */
    private function persistOrder(Collection $items): void
    {
        $items->values()->each(function (Item $item, int $index): void {
            if ($item->sort !== $index) {
                $item->update(['sort' => $index]);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function fillableAttributes(array $attributes): array
    {
        return array_intersect_key($attributes, array_flip(self::EDITABLE_ATTRIBUTES));
    }
}
