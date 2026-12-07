<?php

namespace App\Livewire;

use App\Focus\DashboardLayoutService;
use App\Focus\FocusMetrics;
use App\Focus\QuoteService;
use App\Focus\RoadmapTreeService;
use App\Focus\SettingsService;
use App\Focus\TimerService;
use App\Models\Item;
use App\Models\ParkedIdea;
use App\Models\Quote;
use App\Models\Roadmap;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class FocusDashboard extends Component
{
    public bool $showFullTree = false;

    public string $parkedIdeaText = '';

    public ?string $parkedMessage = null;

    public ?int $splitItemId = null;

    public string $splitTitle = '';

    public bool $editingLayout = false;

    public ?int $quoteId = null;

    public ?string $lastQuoteAt = null;

    public function mount(): void
    {
        $this->rotateQuote();
    }

    public function render(): View
    {
        $roadmap = $this->roadmap();
        $service = app(RoadmapTreeService::class);
        $metrics = app(FocusMetrics::class);

        $tree = $roadmap !== null ? $service->tree($roadmap) : collect();
        $current = $roadmap !== null ? $service->currentStep($roadmap) : null;
        $next = $roadmap !== null ? $service->nextStep($roadmap) : null;
        $progress = $roadmap !== null ? $service->progress($roadmap) : null;
        $currentPhaseId = $current !== null ? ($current->path()->first()?->id ?? $current->id) : null;

        $week = $roadmap !== null
            ? $metrics->stepsPerDay($roadmap, 7)
            : ['days' => [], 'days_with_progress' => 0];
        $doneToday = $roadmap !== null ? $metrics->stepsDoneToday($roadmap) : 0;

        $lastAdvanceAt = $roadmap !== null ? $metrics->lastProgressAt($roadmap) : null;
        $lastAdvanceItem = $roadmap !== null && $lastAdvanceAt !== null
            ? Item::query()
                ->where('roadmap_id', $roadmap->id)
                ->whereNotNull('done_at')
                ->orderByDesc('done_at')
                ->first()
            : null;
        $showLastAdvance = $lastAdvanceAt !== null
            && $lastAdvanceAt->diffInMinutes(now()) > 30
            && $current !== null;

        $timer = app(TimerService::class)->state();
        $settings = app(SettingsService::class);
        $blocks = array_values(array_map('intval', (array) $settings->get('timer.blocks')));
        $sound = (bool) $settings->get('timer.sound');

        $timerItem = match ($timer['type']) {
            TimerService::FOCUS => ($timer['item_id'] !== null ? Item::query()->find($timer['item_id']) : null) ?? $current,
            TimerService::BREAK => null,
            default => $current,
        };

        $rounds = max(1, (int) $settings->get('timer.rounds_before_long_break', 4));
        $completedFocuses = app(TimerService::class)->completedFocusesToday();
        $focusRound = ($completedFocuses % $rounds) + 1;
        $breakRound = $completedFocuses % $rounds === 0 ? $rounds : $completedFocuses % $rounds;
        $round = $timer['type'] === TimerService::BREAK ? $breakRound : $focusRound;
        $breakIsLong = $timer['type'] === TimerService::BREAK
            && $completedFocuses > 0
            && $completedFocuses % $rounds === 0;
        $autoStartFocus = (bool) $settings->get('timer.auto_start_focus');

        $quote = $this->quoteId !== null ? Quote::query()->find($this->quoteId) : null;

        if ($quote === null && $this->quoteId === null) {
            $this->rotateQuote();
            $quote = $this->quoteId !== null ? Quote::query()->find($this->quoteId) : null;
        }

        return view('livewire.focus-dashboard', [
            'roadmap' => $roadmap,
            'tree' => $tree,
            'current' => $current,
            'next' => $next,
            'progress' => $progress,
            'currentPhaseId' => $currentPhaseId,
            'week' => $week,
            'doneToday' => $doneToday,
            'showLastAdvance' => $showLastAdvance,
            'lastAdvanceItem' => $lastAdvanceItem,
            'lastAdvanceAt' => $lastAdvanceAt,
            'timer' => $timer,
            'timerItem' => $timerItem,
            'blocks' => $blocks,
            'sound' => $sound,
            'rounds' => $rounds,
            'round' => $round,
            'breakIsLong' => $breakIsLong,
            'autoStartFocus' => $autoStartFocus,
            'quote' => $quote,
            'layouts' => app(DashboardLayoutService::class)->layouts(),
            'parkedIdeas' => ParkedIdea::query()->unresolved()->latest()->take(4)->get(),
        ]);
    }

    public function toggleItem(int $itemId): void
    {
        $item = $this->findItem($itemId);

        if ($item === null) {
            return;
        }

        app(RoadmapTreeService::class)->toggle($item);
        $this->rotateQuote();

        $this->dispatch(
            'fmb-toast',
            message: $item->fresh()?->isFullyDone()
                ? $this->randomMessage('phase')
                : $this->randomMessage('step'),
        );
    }

    public function completeCurrent(): void
    {
        $current = $this->currentStep();

        if ($current === null) {
            return;
        }

        app(RoadmapTreeService::class)->setDone($current, true);
        $this->rotateQuote();
        $this->splitItemId = null;

        $this->dispatch('fmb-toast', message: $this->randomMessage('step'));
    }

    public function splitCurrent(): void
    {
        $current = $this->currentStep();

        if ($current === null) {
            return;
        }

        $child = app(RoadmapTreeService::class)->split($current);
        $this->splitItemId = $child->id;
        $this->splitTitle = '';
        $this->rotateQuote();

        $this->dispatch('fmb-toast', message: 'Paso dividido. Ponle nombre a la primera parte.');
    }

    public function saveSplit(): void
    {
        if ($this->splitItemId === null) {
            return;
        }

        $item = $this->findItem($this->splitItemId);

        if ($item !== null) {
            app(RoadmapTreeService::class)->update($item, [
                'title' => trim($this->splitTitle),
            ]);
        }

        $this->splitItemId = null;
        $this->splitTitle = '';
        $this->dispatch('fmb-toast', message: 'División guardada.');
    }

    public function cancelSplit(): void
    {
        $this->splitItemId = null;
        $this->splitTitle = '';
    }

    public function parkIdea(): void
    {
        $text = trim($this->parkedIdeaText);

        if ($text === '') {
            return;
        }

        ParkedIdea::query()->create(['text' => $text]);

        $this->parkedIdeaText = '';
        $this->parkedMessage = 'Estacionada. Vuelve a lo tuyo.';
        $this->dispatch('fmb-idea-parked');
    }

    public function toggleTree(): void
    {
        $this->showFullTree = ! $this->showFullTree;
    }

    public function startTimer(int $minutes): void
    {
        $minutes = max(1, min(180, $minutes));

        app(TimerService::class)->start($minutes, $this->currentStep());
        $this->rotateQuote();
        $this->dispatch('fmb-timer-started');
    }

    public function stopTimer(): void
    {
        app(TimerService::class)->stop();
        $this->dispatch('fmb-timer-stopped');
        $this->dispatch('fmb-toast', message: 'Timer parado. Sin drama.');
    }

    public function timerDone(): void
    {
        $session = app(TimerService::class)->complete();

        if ($session?->type !== TimerService::FOCUS) {
            return;
        }

        $item = $session->item_id !== null
            ? $this->findItem((int) $session->item_id)
            : $this->currentStep();

        if ($item !== null && ! $item->isFullyDone()) {
            app(RoadmapTreeService::class)->setDone($item, true);
        }

        $this->rotateQuote();
        $this->startBreakAfterFocus();
    }

    public function extendTimer(int $minutes = 10): void
    {
        app(TimerService::class)->extend($minutes);
        $this->rotateQuote();
        $this->dispatch('fmb-timer-extended');
    }

    public function restNow(): void
    {
        $state = app(TimerService::class)->state();

        if ($state['type'] === TimerService::FOCUS) {
            app(TimerService::class)->complete();
            $this->startBreakAfterFocus();

            return;
        }

        app(TimerService::class)->stop();
        $this->dispatch('fmb-timer-stopped');
    }

    public function skipBreak(): void
    {
        app(TimerService::class)->stop();
        $this->dispatch('fmb-toast', message: 'Descanso saltado. Vuelve cuando quieras.');
        $this->dispatch('fmb-timer-stopped');
    }

    public function startNextFocus(): void
    {
        $minutes = app(TimerService::class)->lastFocusMinutes(25);

        app(TimerService::class)->startFocus($minutes, $this->currentStep());
        $this->rotateQuote();
        $this->dispatch('fmb-toast', message: "Enfoque de {$minutes} min. Vamos.");
        $this->dispatch('fmb-timer-started');
    }

    public function refreshState(): void
    {
        $state = app(TimerService::class)->state();
        $autoStartFocus = (bool) app(SettingsService::class)->get('timer.auto_start_focus');

        if ($autoStartFocus && $state['mode'] === 'over' && $state['type'] === TimerService::BREAK) {
            $this->startNextFocus();

            return;
        }

        $this->maybeRotateQuote();
    }

    public function startLayoutEdit(): void
    {
        $this->editingLayout = true;
    }

    public function cancelLayoutEdit(): void
    {
        $this->editingLayout = false;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function saveLayout(array $payload): void
    {
        $orientation = (string) ($payload['orientation'] ?? '');
        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];
        $hidden = is_array($payload['hidden'] ?? null) ? $payload['hidden'] : [];

        app(DashboardLayoutService::class)->save($orientation, $items, $hidden);

        $this->editingLayout = false;
        $this->dispatch('fmb-toast', message: 'Diseño guardado.');
    }

    private function startBreakAfterFocus(): void
    {
        $settings = app(SettingsService::class);
        $rounds = max(1, (int) $settings->get('timer.rounds_before_long_break', 4));
        $completedFocuses = app(TimerService::class)->completedFocusesToday();
        $isLong = $completedFocuses > 0 && $completedFocuses % $rounds === 0;
        $minutes = $isLong
            ? (int) $settings->get('timer.long_break_minutes', 15)
            : (int) $settings->get('timer.short_break_minutes', 5);

        app(TimerService::class)->startBreak($minutes);

        $this->dispatch(
            'fmb-toast',
            message: $isLong
                ? "Descanso largo de {$minutes} min. Te lo has ganado."
                : "Descanso de {$minutes} min. Levántate y toma agua.",
        );

        $this->dispatch('fmb-timer-break');
    }

    private function rotateQuote(): void
    {
        $this->quoteId = app(QuoteService::class)->next()?->id;
        $this->lastQuoteAt = now()->toIso8601String();
    }

    private function maybeRotateQuote(): void
    {
        $state = app(TimerService::class)->state();

        if ($state['mode'] !== 'running' || $state['type'] !== TimerService::FOCUS) {
            return;
        }

        $interval = (int) app(SettingsService::class)->get('quotes.interval_minutes', 20);
        $last = $this->lastQuoteAt !== null ? Carbon::parse($this->lastQuoteAt) : now();

        if (now()->gte($last->copy()->addMinutes(max(1, $interval)))) {
            $this->rotateQuote();
        }
    }

    private function currentStep(): ?Item
    {
        $roadmap = $this->roadmap();

        return $roadmap === null
            ? null
            : app(RoadmapTreeService::class)->currentStep($roadmap);
    }

    private function roadmap(): ?Roadmap
    {
        return Roadmap::current();
    }

    private function findItem(int $itemId): ?Item
    {
        $roadmap = $this->roadmap();

        if ($roadmap === null) {
            return null;
        }

        return Item::query()
            ->where('roadmap_id', $roadmap->id)
            ->whereKey($itemId)
            ->first();
    }

    private function randomMessage(string $kind): string
    {
        $messages = $kind === 'phase'
            ? ['Fase completa. Buen trabajo.', 'Una fase menos.', 'Se nota el avance.']
            : ['Un paso menos.', 'Eso cuenta.', 'Avance real.', 'Bien. Al siguiente.', 'Lo hiciste.'];

        return $messages[array_rand($messages)];
    }
}
