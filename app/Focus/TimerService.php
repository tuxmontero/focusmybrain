<?php

namespace App\Focus;

use App\Models\FocusSession;
use App\Models\Item;
use Illuminate\Support\Facades\DB;

final class TimerService
{
    public const FOCUS = 'focus';

    public const BREAK = 'break';

    public function running(): ?FocusSession
    {
        return FocusSession::query()
            ->whereNull('ended_at')
            ->where('completed', false)
            ->orderByDesc('started_at')
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function state(): array
    {
        $session = $this->running();
        $now = now();

        if ($session === null) {
            return [
                'mode' => 'idle',
                'type' => null,
                'session_id' => null,
                'item_id' => null,
                'minutes_planned' => null,
                'remaining_seconds' => 0,
                'total_seconds' => 0,
                'started_at' => null,
                'ends_at' => null,
                'server_now' => $now->toIso8601String(),
            ];
        }

        $endsAt = $session->started_at->copy()->addMinutes($session->minutes_planned);
        $remaining = max(0, $endsAt->getTimestamp() - $now->getTimestamp());

        return [
            'mode' => $remaining > 0 ? 'running' : 'over',
            'type' => $session->type,
            'session_id' => $session->id,
            'item_id' => $session->item_id,
            'minutes_planned' => $session->minutes_planned,
            'remaining_seconds' => $remaining,
            'total_seconds' => $session->minutes_planned * 60,
            'started_at' => $session->started_at->toIso8601String(),
            'ends_at' => $endsAt->toIso8601String(),
            'server_now' => $now->toIso8601String(),
        ];
    }

    public function start(int $minutes, ?Item $item = null): FocusSession
    {
        return $this->startFocus($minutes, $item);
    }

    public function startFocus(int $minutes, ?Item $item = null): FocusSession
    {
        $minutes = max(1, min(180, $minutes));

        return DB::transaction(function () use ($minutes, $item): FocusSession {
            $this->endRunningSessions();

            return FocusSession::query()->create([
                'item_id' => $item?->id,
                'type' => self::FOCUS,
                'minutes_planned' => $minutes,
                'started_at' => now(),
                'ended_at' => null,
                'completed' => false,
            ]);
        });
    }

    public function startBreak(int $minutes): FocusSession
    {
        $minutes = max(1, min(180, $minutes));

        return DB::transaction(function () use ($minutes): FocusSession {
            $this->endRunningSessions();

            return FocusSession::query()->create([
                'item_id' => null,
                'type' => self::BREAK,
                'minutes_planned' => $minutes,
                'started_at' => now(),
                'ended_at' => null,
                'completed' => false,
            ]);
        });
    }

    public function completedFocusesToday(): int
    {
        return FocusSession::query()
            ->where('type', self::FOCUS)
            ->where('completed', true)
            ->where('ended_at', '>=', today())
            ->where('ended_at', '<', today()->addDay())
            ->count();
    }

    public function lastFocusMinutes(int $default = 25): int
    {
        $session = FocusSession::query()
            ->where('type', self::FOCUS)
            ->orderByDesc('started_at')
            ->first();

        return (int) ($session?->minutes_planned ?? $default);
    }

    public function stop(): void
    {
        DB::transaction(function (): void {
            $this->endRunningSessions();
        });
    }

    public function extend(int $minutes): ?FocusSession
    {
        $minutes = max(1, min(180, $minutes));

        return DB::transaction(function () use ($minutes): ?FocusSession {
            $session = $this->running();

            if ($session === null) {
                return null;
            }

            $endsAt = $session->started_at->copy()->addMinutes($session->minutes_planned);

            if (now()->gte($endsAt)) {
                // Si el bloque ya terminó, "10 min más" empieza un bloque nuevo.
                $this->endRunningSessions();

                return FocusSession::query()->create([
                    'item_id' => $session->item_id,
                    'minutes_planned' => $minutes,
                    'started_at' => now(),
                    'ended_at' => null,
                    'completed' => false,
                ]);
            }

            $session->update([
                'minutes_planned' => $session->minutes_planned + $minutes,
            ]);

            return $session->refresh();
        });
    }

    public function complete(): ?FocusSession
    {
        return DB::transaction(function (): ?FocusSession {
            $session = $this->running();

            if ($session === null) {
                return null;
            }

            $session->update([
                'ended_at' => now(),
                'completed' => true,
            ]);

            return $session->refresh();
        });
    }

    private function endRunningSessions(): void
    {
        FocusSession::query()
            ->whereNull('ended_at')
            ->update([
                'ended_at' => now(),
                'completed' => false,
            ]);
    }
}
