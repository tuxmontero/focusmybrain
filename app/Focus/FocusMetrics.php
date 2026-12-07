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
            ->where('type', 'focus')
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

    public function stepsDoneToday(Roadmap $roadmap): int
    {
        return Item::query()
            ->where('roadmap_id', $roadmap->id)
            ->whereNotNull('done_at')
            ->where('done_at', '>=', today())
            ->where('done_at', '<', today()->addDay())
            ->count();
    }

    /**
     * @return array{days: array<int, array{date: string, label: string, letter: string, count: int, level: int, is_today: bool}>, days_with_progress: int}
     */
    public function stepsPerDay(Roadmap $roadmap, int $days = 7): array
    {
        $days = max(1, $days);
        $start = today()->subDays($days - 1);
        $end = today()->addDay();

        $items = Item::query()
            ->where('roadmap_id', $roadmap->id)
            ->whereNotNull('done_at')
            ->where('done_at', '>=', $start)
            ->where('done_at', '<', $end)
            ->get(['done_at']);

        $counts = [];

        foreach ($items as $item) {
            $key = $item->done_at->toDateString();
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        $result = [];
        $daysWithProgress = 0;

        for ($offset = 0; $offset < $days; $offset++) {
            $date = $start->copy()->addDays($offset);
            $count = (int) ($counts[$date->toDateString()] ?? 0);

            if ($count > 0) {
                $daysWithProgress++;
            }

            $label = $date->translatedFormat('D');
            $result[] = [
                'date' => $date->toDateString(),
                'label' => $label,
                'letter' => mb_strtoupper(mb_substr($label, 0, 2)),
                'count' => $count,
                'level' => $count === 0 ? 0 : ($count > 2 ? 2 : 1),
                'is_today' => $date->isToday(),
            ];
        }

        return ['days' => $result, 'days_with_progress' => $daysWithProgress];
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
