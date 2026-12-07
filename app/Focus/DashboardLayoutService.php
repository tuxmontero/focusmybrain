<?php

namespace App\Focus;

use App\Models\DashboardLayout;

final class DashboardLayoutService
{
    /**
     * @var array<int, string>
     */
    public const WIDGETS = ['now', 'progress', 'week', 'clock', 'roadmap', 'parking', 'quotes'];

    /**
     * @var array<string, array<int, array{id: string, x: int, y: int, w: int, h: int}>>
     */
    private const DEFAULTS = [
        DashboardLayout::LANDSCAPE => [
            ['id' => 'now', 'x' => 0, 'y' => 0, 'w' => 8, 'h' => 4],
            ['id' => 'progress', 'x' => 8, 'y' => 0, 'w' => 4, 'h' => 3],
            ['id' => 'week', 'x' => 8, 'y' => 3, 'w' => 4, 'h' => 2],
            ['id' => 'clock', 'x' => 8, 'y' => 5, 'w' => 4, 'h' => 1],
            ['id' => 'roadmap', 'x' => 0, 'y' => 4, 'w' => 7, 'h' => 7],
            ['id' => 'parking', 'x' => 7, 'y' => 4, 'w' => 5, 'h' => 4],
            ['id' => 'quotes', 'x' => 7, 'y' => 8, 'w' => 5, 'h' => 3],
        ],
        DashboardLayout::PORTRAIT => [
            ['id' => 'now', 'x' => 0, 'y' => 0, 'w' => 12, 'h' => 4],
            ['id' => 'progress', 'x' => 0, 'y' => 4, 'w' => 12, 'h' => 3],
            ['id' => 'week', 'x' => 0, 'y' => 7, 'w' => 12, 'h' => 2],
            ['id' => 'clock', 'x' => 0, 'y' => 9, 'w' => 12, 'h' => 1],
            ['id' => 'roadmap', 'x' => 0, 'y' => 10, 'w' => 12, 'h' => 9],
            ['id' => 'parking', 'x' => 0, 'y' => 19, 'w' => 12, 'h' => 3],
            ['id' => 'quotes', 'x' => 0, 'y' => 22, 'w' => 12, 'h' => 3],
        ],
    ];

    /**
     * @return array<string, array{items: array<int, array<string, mixed>>, hidden: array<int, string>}>
     */
    public function layouts(): array
    {
        $layouts = [];

        foreach (DashboardLayout::ORIENTATIONS as $orientation) {
            $stored = DashboardLayout::query()
                ->where('orientation', $orientation)
                ->first()
                ?->layout;

            $layouts[$orientation] = [
                'items' => $this->sanitizeItems($stored['items'] ?? self::DEFAULTS[$orientation]),
                'hidden' => $this->sanitizeHidden($stored['hidden'] ?? []),
            ];
        }

        return $layouts;
    }

    /**
     * @param  array<int, mixed>  $items
     * @param  array<int, mixed>  $hidden
     */
    public function save(string $orientation, array $items, array $hidden): DashboardLayout
    {
        $orientation = in_array($orientation, DashboardLayout::ORIENTATIONS, true)
            ? $orientation
            : DashboardLayout::LANDSCAPE;

        return DashboardLayout::query()->updateOrCreate(
            ['orientation' => $orientation],
            ['layout' => [
                'items' => $this->sanitizeItems($items),
                'hidden' => $this->sanitizeHidden($hidden),
            ]],
        );
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeItems(array $items): array
    {
        $clean = [];
        $seen = [];

        foreach ($items as $item) {
            if (! is_array($item) || ! in_array($item['id'] ?? null, self::WIDGETS, true)) {
                continue;
            }

            $id = (string) $item['id'];

            if (isset($seen[$id])) {
                continue;
            }

            $w = max(2, min(12, (int) ($item['w'] ?? 4)));
            $h = max(1, min(20, (int) ($item['h'] ?? 2)));
            $x = max(0, min(12 - $w, (int) ($item['x'] ?? 0)));
            $y = max(0, min(80, (int) ($item['y'] ?? 0)));

            $clean[] = ['id' => $id, 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h];
            $seen[$id] = true;
        }

        return $clean;
    }

    /**
     * @param  array<int, mixed>  $hidden
     * @return array<int, string>
     */
    private function sanitizeHidden(array $hidden): array
    {
        return array_values(array_intersect(self::WIDGETS, array_map('strval', $hidden)));
    }
}
