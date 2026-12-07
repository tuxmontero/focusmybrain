<?php

namespace App\Focus;

use App\Models\Item;
use App\Models\ParkedIdea;
use App\Models\Roadmap;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class RoadmapJsonService
{
    public function __construct(
        private readonly RoadmapTreeService $tree,
        private readonly RoadmapService $roadmaps,
    ) {
        //
    }

    /**
     * @return array<string, mixed>
     */
    public function export(Roadmap $roadmap): array
    {
        return [
            'title' => $roadmap->title,
            'color' => $roadmap->color,
            'items' => $this->exportItems($this->tree->tree($roadmap)),
            'parking' => ParkedIdea::query()
                ->unresolved()
                ->orderBy('created_at')
                ->get()
                ->map(fn (ParkedIdea $idea): array => [
                    'id' => (string) $idea->id,
                    'text' => $idea->text,
                    'at' => $idea->created_at?->getTimestampMs(),
                ])
                ->all(),
            'exported_at' => now()->toIso8601String(),
        ];
    }

    public function exportJson(Roadmap $roadmap): string
    {
        return json_encode(
            $this->export($roadmap),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function import(array $payload): Roadmap
    {
        $title = trim((string) ($payload['title'] ?? ''));

        if ($title === '') {
            throw new InvalidArgumentException('El JSON debe incluir un título para el roadmap.');
        }

        if (! isset($payload['items']) || ! is_array($payload['items'])) {
            throw new InvalidArgumentException('El JSON debe incluir una lista «items».');
        }

        return DB::transaction(function () use ($payload, $title): Roadmap {
            $roadmap = $this->roadmaps->create([
                'title' => $title,
                'color' => Palette::normalize($payload['color'] ?? null),
            ]);

            $this->importItems($roadmap, $payload['items'], null);

            foreach ((array) ($payload['parking'] ?? []) as $idea) {
                if (! is_array($idea)) {
                    continue;
                }

                $text = trim((string) ($idea['text'] ?? ''));

                if ($text === '') {
                    continue;
                }

                ParkedIdea::query()->create([
                    'text' => $text,
                    'created_at' => $this->timestamp($idea['at'] ?? null) ?? now(),
                ]);
            }

            return $roadmap;
        });
    }

    /**
     * @param  Collection<int, Item>  $items
     * @return array<int, array<string, mixed>>
     */
    private function exportItems(Collection $items): array
    {
        return $items->map(function (Item $item): array {
            $isLeaf = $item->children->isEmpty();
            $data = [
                'id' => (string) $item->id,
                'text' => $item->title,
                'open' => true,
                'done' => $item->isFullyDone(),
                'due' => $item->due_date?->toDateString(),
                'c' => $item->color === null ? null : (int) $item->color,
                'notes' => $item->notes,
                'estimate_minutes' => $item->estimate_minutes,
                'children' => $this->exportItems($item->children),
            ];

            if ($isLeaf && $item->done_at !== null) {
                $data['doneAt'] = $item->done_at->getTimestampMs();
            }

            return $data;
        })->all();
    }

    /**
     * @param  array<int, mixed>  $items
     */
    private function importItems(Roadmap $roadmap, array $items, ?int $parentId): void
    {
        foreach (array_values($items) as $sort => $data) {
            if (! is_array($data)) {
                continue;
            }

            $children = isset($data['children']) && is_array($data['children'])
                ? array_values($data['children'])
                : [];

            $item = Item::query()->create([
                'roadmap_id' => $roadmap->id,
                'parent_id' => $parentId,
                'title' => trim((string) ($data['text'] ?? $data['title'] ?? '')),
                'notes' => $data['notes'] ?? null,
                'sort' => $sort,
                'due_date' => $this->date($data['due'] ?? $data['due_date'] ?? null),
                'color' => Palette::normalize($data['c'] ?? $data['color'] ?? null),
                'estimate_minutes' => isset($data['estimate_minutes']) ? (int) $data['estimate_minutes'] : null,
                'done_at' => $this->doneAt($data, $children === []),
            ]);

            if ($children !== []) {
                $this->importItems($roadmap, $children, $item->id);
            }
        }
    }

    private function doneAt(array $data, bool $isLeaf): ?CarbonInterface
    {
        if (! $isLeaf) {
            return null;
        }

        return $this->timestamp($data['doneAt'] ?? $data['done_at'] ?? null)
            ?? (! empty($data['done']) ? now() : null);
    }

    private function timestamp(mixed $value): ?CarbonInterface
    {
        if (is_numeric($value)) {
            return Carbon::createFromTimestampMs((int) $value);
        }

        if (is_string($value) && trim($value) !== '') {
            try {
                return Carbon::parse($value);
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    private function date(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
