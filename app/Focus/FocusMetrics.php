<?php

namespace App\Focus;

use App\Models\FocusSession;
use App\Models\Item;
use App\Models\Roadmap;
use Carbon\Carbon;
use Carbon\CarbonInterface;

final class FocusMetrics
{
    public function daysWithProgress(Roadmap $roadmap, int $days): int
    {
        $since = now()->subDays(max(1, $days) - 1)->startOfDay();

        return Item::query()
            ->where('roadmap_id', $roadmap->id)
            ->whereNotNull('done_at')
            ->where('done_at', '>=', $since)
            ->get(['done_at'])
            ->map(fn (Item $item): string => $item->done_at->toDateString())
            ->unique()
            ->count();
    }

    /**
     * @return array{labels: array<int, string>, minutes: array<int, int>}
     */
    public function focusMinutesByDay(int $days = 14): array
    {
        $days = max(1, $days);
        $start = now()->subDays($days - 1)->startOfDay();
        $sessions = FocusSession::query()
            ->where('started_at', '>=', $start)
            ->get();

        $byDay = [];

        foreach ($sessions as $session) {
            $minutes = $this->sessionMinutes($session);
            $day = $session->started_at->toDateString();
            $byDay[$day] = ($byDay[$day] ?? 0) + $minutes;
        }

        $labels = [];
        $minutes = [];

        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $date = now()->subDays($offset);
            $key = $date->toDateString();

            $labels[] = $date->translatedFormat('D j');
            $minutes[] = (int) ($byDay[$key] ?? 0);
        }

        return ['labels' => $labels, 'minutes' => $minutes];
    }

    public function totalFocusMinutes(int $days = 30): int
    {
        $series = $this->focusMinutesByDay($days);

        return array_sum($series['minutes']);
    }

    public function minutesToday(): int
    {
        return $this->totalFocusMinutes(1);
    }

    public function lastProgressAt(Roadmap $roadmap): ?CarbonInterface
    {
        $latest = Item::query()
            ->where('roadmap_id', $roadmap->id)
            ->whereNotNull('done_at')
            ->max('done_at');

        return $latest === null ? null : Carbon::parse($latest);
    }

    private function sessionMinutes(FocusSession $session): int
    {
        $end = $session->ended_at ?? now();

        return max(0, (int) round($session->started_at->diffInSeconds($end) / 60));
    }
}
