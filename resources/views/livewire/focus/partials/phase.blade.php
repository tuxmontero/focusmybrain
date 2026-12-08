@php
    $phaseProgress = $phase->progress();
    $phaseDone = $phase->isFullyDone();
    $phasePartial = ! $phaseDone && $phase->isPartiallyDone();
    $overdue = $phase->due_date !== null && ! $phaseDone && $phase->due_date->isBefore(today());
@endphp

<section
    class="fmb-phase-card {{ $phaseDone ? 'is-done' : '' }} {{ $phase->id === $currentPhaseId ? 'is-current' : '' }}"
    data-phase-id="{{ $phase->id }}"
    data-flip-id="phase-{{ $phase->id }}"
    style="--phase-color: {{ \App\Focus\Palette::hex($phase->color) }}; --phase-tint: {{ \App\Focus\Palette::tint($phase->color) }};"
    wire:key="fmb-phase-{{ $phase->id }}"
>
    <div class="fmb-phase-head">
        <button
            type="button"
            class="fmb-check {{ $phaseDone ? 'is-done' : ($phasePartial ? 'is-partial' : '') }}"
            wire:click="toggleItem({{ $phase->id }})"
            aria-checked="{{ $phaseDone ? 'true' : ($phasePartial ? 'mixed' : 'false') }}"
            aria-label="{{ __('focus.roadmap.mark_aria', ['title' => $phase->title]) }}"
        >{{ $phaseDone ? '✓' : ($phasePartial ? '–' : '') }}</button>

        <h3 class="fmb-phase-title">{{ $phase->title }}</h3>
        <span class="fmb-phase-count">{{ $phaseProgress->done }}/{{ $phaseProgress->total }} · {{ $phaseProgress->percent() }}%</span>
    </div>

    <div class="fmb-phase-bar"><i style="width: {{ $phaseProgress->percent() }}%"></i></div>

    @if ($phase->due_date !== null)
        <p class="fmb-phase-due {{ $overdue ? 'is-late' : '' }}">
            @if ($overdue)
                {{ __('focus.roadmap.due_passed') }}
            @elseif ($phase->due_date->isToday())
                {{ __('focus.roadmap.due_today', ['date' => $phase->due_date->translatedFormat('j M')]) }}
            @else
                {{ __('focus.roadmap.due', ['date' => $phase->due_date->translatedFormat('j M')]) }}
            @endif
        </p>
    @endif

    @if ($phase->children->isNotEmpty())
        <ul class="fmb-subtree fmb-phase-tree">
            @include('livewire.focus.partials.tree-node', [
                'items' => $phase->children,
                'currentStepId' => $currentStepId,
            ])
        </ul>
    @endif
</section>
