@php
    $phaseProgress = $phase->progress();
    $phaseDone = $phase->isFullyDone();
    $phasePartial = ! $phaseDone && $phase->isPartiallyDone();
@endphp

<div
    class="fmb-phase-compact {{ $phaseDone ? 'is-done' : '' }} {{ $phase->id === $currentPhaseId ? 'is-current' : '' }}"
    data-phase-id="{{ $phase->id }}"
    data-flip-id="compact-{{ $phase->id }}"
    style="--phase-color: {{ \App\Focus\Palette::hex($phase->color) }}; --phase-tint: {{ \App\Focus\Palette::tint($phase->color) }};"
    wire:key="fmb-compact-{{ $phase->id }}"
>
    <button
        type="button"
        class="fmb-check {{ $phaseDone ? 'is-done' : ($phasePartial ? 'is-partial' : '') }}"
        wire:click="toggleItem({{ $phase->id }})"
        aria-checked="{{ $phaseDone ? 'true' : ($phasePartial ? 'mixed' : 'false') }}"
        aria-label="{{ __('focus.roadmap.mark_aria', ['title' => $phase->title]) }}"
    >{{ $phaseDone ? '✓' : ($phasePartial ? '–' : '') }}</button>

    <button type="button" class="fmb-compact-main" wire:click="toggleTree" title="{{ __('focus.roadmap.view_all_title') }}">
        <span class="fmb-compact-title">{{ $phase->title }}</span>
        <span class="fmb-compact-bar"><i style="width: {{ $phaseProgress->percent() }}%"></i></span>
    </button>

    <span class="fmb-compact-pct">{{ $phaseProgress->percent() }}%</span>
</div>
