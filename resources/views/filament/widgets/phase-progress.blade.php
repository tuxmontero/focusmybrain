@php
    $currentPhaseId = $currentStep?->path()->first()?->id ?? $currentStep?->id;
    $totalPhases = $phases->count();
    $donePhases = $phases->filter(fn ($phase) => $phase->isFullyDone())->count();
@endphp

<x-filament-widgets::widget>
    <x-filament::section heading="{{ __('admin.widgets.phase_heading') }}" description="{{ __('admin.widgets.phase_description') }}">

        <style>
            .fmb-phases-head {
                display: flex; justify-content: space-between; align-items: center; gap: 12px;
                margin-bottom: 10px; font-size: 12px;
                color: color-mix(in srgb, currentColor 62%, transparent);
            }
            .fmb-phases-head a { color: inherit; text-decoration: underline; text-underline-offset: 2px; }
            .fmb-phase-row {
                display: grid; grid-template-columns: 10px minmax(0, 1fr) auto; align-items: center;
                gap: 10px; padding: 8px 0;
                border-bottom: 1px solid color-mix(in srgb, currentColor 10%, transparent);
            }
            .fmb-phase-row:last-child { border-bottom: 0; }
            .fmb-phase-dot {
                width: 10px; height: 10px; border-radius: 50%;
                background: var(--fmb-phase-color);
                box-shadow: 0 0 0 2px color-mix(in srgb, var(--fmb-phase-color) 22%, transparent);
            }
            .fmb-phase-title {
                font-size: 13.5px; font-weight: 650; line-height: 1.3;
                overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
            }
            .fmb-phase-title small {
                margin-left: 6px; font-size: 9px; font-weight: 800; letter-spacing: .05em;
                text-transform: uppercase; opacity: .65;
            }
            .fmb-phase-bar {
                height: 5px; margin-top: 5px; border-radius: 99px; overflow: hidden;
                background: color-mix(in srgb, currentColor 12%, transparent);
            }
            .fmb-phase-bar i {
                display: block; height: 100%; border-radius: inherit;
                background: var(--fmb-phase-color);
                transition: width .45s ease;
            }
            .fmb-phase-count {
                font-size: 11px; font-variant-numeric: tabular-nums; white-space: nowrap;
                color: color-mix(in srgb, currentColor 65%, transparent);
            }
            .fmb-phase-empty { font-size: 13px; color: color-mix(in srgb, currentColor 60%, transparent); }
            @media (prefers-reduced-motion: reduce) {
                .fmb-phase-bar i { transition: none; }
            }
        </style>

        @if ($roadmap === null)
            <p class="fmb-phase-empty">{{ __('admin.widgets.no_active') }}</p>
        @elseif ($phases->isEmpty())
            <p class="fmb-phase-empty">{{ __('admin.widgets.no_phases') }}</p>
        @else
            <div class="fmb-phases-head">
                <span>{{ __('admin.widgets.phases_done', ['done' => $donePhases, 'total' => $totalPhases, 'title' => $roadmap->title]) }}</span>
                <a href="{{ \App\Filament\Pages\ItemTree::getUrl(['roadmap' => $roadmap->id]) }}">{{ __('admin.widgets.edit_tree') }}</a>
            </div>

            @foreach ($phases as $phase)
                @php
                    $phaseProgress = $phase->progress();
                    $isCurrentPhase = $phase->id === $currentPhaseId;
                @endphp
                <div
                    class="fmb-phase-row"
                    style="--fmb-phase-color: {{ \App\Focus\Palette::hex($phase->color) }};"
                >
                    <span class="fmb-phase-dot" aria-hidden="true"></span>
                    <div style="min-width: 0;">
                        <div class="fmb-phase-title">
                            {{ $phase->title }}
                            @if ($isCurrentPhase)
                                <small>{{ __('admin.widgets.active_phase') }}</small>
                            @endif
                        </div>
                        <div class="fmb-phase-bar"><i style="width: {{ $phaseProgress->percent() }}%"></i></div>
                    </div>
                    <span class="fmb-phase-count">{{ $phaseProgress->done }}/{{ $phaseProgress->total }} · {{ $phaseProgress->percent() }}%</span>
                </div>
            @endforeach
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
