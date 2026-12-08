<div
    id="fmb-focus"
    class="fmb-focus {{ $editingLayout ? 'is-editing' : '' }}"
    data-layouts="{{ json_encode($layouts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}"
    data-timezone="{{ config('app.timezone') }}"
    data-locale="{{ app()->getLocale() }}"
    data-intl-locale="{{ app()->getLocale() === 'en' ? 'en-GB' : 'es-NL' }}"
    data-show-full-tree="{{ $showFullTree ? '1' : '0' }}"
    @if (! $editingLayout) wire:poll.10s="refreshState" @endif
>
    <header class="fmb-topbar">
        <div class="fmb-brand">
            <span class="fmb-brand-dot" aria-hidden="true"></span>
            focusmybrain
        </div>

        <div class="fmb-roadmap-name">
            {{ $roadmap?->title ?? __('focus.no_roadmap') }}
        </div>

        <div class="fmb-top-actions">
            <button type="button" class="fmb-btn-ghost" data-layout-edit>
                {{ __('focus.edit_layout') }} <kbd>E</kbd>
            </button>
            <a href="{{ url('/admin') }}" class="fmb-btn-ghost">{{ __('focus.panel') }}</a>
        </div>
    </header>

    <div class="fmb-editbar" data-editbar @if (! $editingLayout) hidden @endif>
        <span class="fmb-edit-title">{{ __('focus.edit_hint') }}</span>
        @foreach (['now' => __('focus.widgets.now'), 'progress' => __('focus.widgets.progress'), 'week' => __('focus.widgets.week'), 'clock' => __('focus.widgets.clock'), 'roadmap' => __('focus.widgets.roadmap'), 'parking' => __('focus.widgets.parking'), 'quotes' => __('focus.widgets.quotes')] as $widgetId => $widgetLabel)
            <button type="button" class="fmb-chip" data-widget-toggle="{{ $widgetId }}" aria-pressed="true">
                {{ $widgetLabel }}
            </button>
        @endforeach
        <span class="fmb-edit-spacer"></span>
        <button type="button" class="fmb-btn-save" data-layout-save>{{ __('focus.common.save') }}</button>
        <button type="button" class="fmb-btn-cancel" data-layout-cancel>{{ __('focus.common.cancel') }}</button>
    </div>

    <div class="grid-stack" id="fmb-grid">
        {{-- 1. Ahora toca --}}
        <div class="grid-stack-item" gs-id="now" data-widget="now">
            <div class="grid-stack-item-content fmb-widget fmb-widget-now">
                <span class="fmb-widget-drag widget-drag" aria-hidden="true">⠿</span>

                @if ($roadmap === null)
                    <p class="fmb-eyebrow">{{ __('focus.now.no_roadmap_eyebrow') }}</p>
                    <h1 class="fmb-now-title">{{ __('focus.now.no_roadmap_title') }}</h1>
                    <p class="fmb-muted">{{ __('focus.now.no_roadmap_hint') }} <a href="{{ url('/admin') }}">{{ __('focus.panel') }}</a>.</p>
                @elseif ($current !== null)
                    <div class="fmb-now-main">
                        <button
                            type="button"
                            class="fmb-bigcheck"
                            wire:click="completeCurrent"
                            aria-label="{{ __('focus.now.check_aria') }}"
                            title="{{ __('focus.now.check_title') }}"
                        ></button>

                        <div class="fmb-now-copy">
                            <p class="fmb-eyebrow">{{ __('focus.now.eyebrow') }}</p>
                            <h1 class="fmb-now-title">{{ $current->title !== '' ? $current->title : __('focus.now.untitled') }}</h1>

                            @if ($current->pathTitles()->isNotEmpty())
                                <p class="fmb-now-path">{{ $current->pathTitles()->implode(' › ') }}</p>
                            @endif

                            <p class="fmb-now-next">
                                @if ($next !== null)
                                    {{ __('focus.now.after') }} <b>{{ $next->title }}</b>
                                @else
                                    {{ __('focus.now.last_step') }}
                                @endif
                            </p>

                            @if ($showLastAdvance && $lastAdvanceItem !== null)
                                <p class="fmb-now-last">
                                    {{ __('focus.now.last_advance') }} <b>{{ $lastAdvanceItem->title }}</b> · {{ $lastAdvanceAt?->diffForHumans() }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="fmb-now-footer">
                        <button type="button" class="fmb-link-button" wire:click="splitCurrent">
                            {{ __('focus.now.split') }}
                        </button>

                        @if ($splitItemId !== null)
                            <form class="fmb-split" wire:submit.prevent="saveSplit">
                                <label for="fmb-split-title">{{ __('focus.now.first_part') }}</label>
                                <input
                                    id="fmb-split-title"
                                    type="text"
                                    wire:model="splitTitle"
                                    placeholder="{{ __('focus.now.first_part_placeholder') }}"
                                    autofocus
                                >
                                <button type="submit" class="fmb-btn-save">{{ __('focus.common.save') }}</button>
                                <button type="button" class="fmb-btn-cancel" wire:click="cancelSplit">{{ __('focus.common.cancel') }}</button>
                            </form>
                        @endif
                    </div>
                @else
                    <p class="fmb-eyebrow">{{ __('focus.now.complete_eyebrow') }}</p>
                    <h1 class="fmb-now-title">{{ __('focus.now.complete_title') }}</h1>
                    <p class="fmb-muted">{{ __('focus.now.complete_hint') }}</p>
                @endif
            </div>
        </div>

        {{-- 2. Progreso --}}
        <div class="grid-stack-item" gs-id="progress" data-widget="progress">
            <div class="grid-stack-item-content fmb-widget fmb-widget-progress">
                <span class="fmb-widget-drag widget-drag" aria-hidden="true">⠿</span>
                <p class="fmb-eyebrow">{{ __('focus.progress.eyebrow') }}</p>
                <div class="fmb-pct">
                    <span class="fmb-pct-number">{{ $progress?->percent() ?? 0 }}</span><span class="fmb-pct-sign">%</span>
                </div>
                <div class="fmb-progress-bar"><i style="width: {{ $progress?->percent() ?? 0 }}%"></i></div>
                <p class="fmb-progress-meta">
                    {{ __('focus.progress.meta', ['done' => $progress?->done ?? 0, 'total' => $progress?->total ?? 0, 'today' => $doneToday]) }}
                </p>
            </div>
        </div>

        {{-- 3. Semana --}}
        <div class="grid-stack-item" gs-id="week" data-widget="week">
            <div class="grid-stack-item-content fmb-widget fmb-widget-week">
                <span class="fmb-widget-drag widget-drag" aria-hidden="true">⠿</span>
                <p class="fmb-eyebrow">{{ __('focus.week.eyebrow') }}</p>
                <div class="fmb-week-days">
                    @foreach ($week['days'] as $day)
                        <div class="fmb-day level-{{ $day['level'] }} {{ $day['is_today'] ? 'is-today' : '' }}" title="{{ trans_choice('focus.week.steps', $day['count'], ['count' => $day['count']]) }}">
                            <span class="fmb-day-letter">{{ $day['letter'] }}</span>
                            <i class="fmb-day-box" aria-hidden="true"></i>
                            <span class="fmb-day-number">{{ \Carbon\Carbon::parse($day['date'])->day }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="fmb-week-meta">{{ __('focus.week.summary', ['days' => $week['days_with_progress']]) }}</p>
            </div>
        </div>

        {{-- 4. Reloj --}}
        <div class="grid-stack-item" gs-id="clock" data-widget="clock">
            <div class="grid-stack-item-content fmb-widget fmb-widget-clock">
                <span class="fmb-widget-drag widget-drag" aria-hidden="true">⠿</span>
                <time class="fmb-clock" data-clock>
                    <b data-clock-time>{{ now()->format('H:i') }}</b>
                    <span data-clock-date>{{ now()->translatedFormat('l j \d\e F') }}</span>
                </time>
            </div>
        </div>

        {{-- 5. Roadmap --}}
        <div class="grid-stack-item" gs-id="roadmap" data-widget="roadmap">
            <div class="grid-stack-item-content fmb-widget fmb-widget-roadmap">
                <span class="fmb-widget-drag widget-drag" aria-hidden="true">⠿</span>
                <div class="fmb-widget-head">
                    <p class="fmb-eyebrow">{{ __('focus.roadmap.eyebrow') }}</p>
                    <button type="button" class="fmb-link-button" wire:click="toggleTree">
                        {{ $showFullTree ? __('focus.roadmap.focus_view') : __('focus.roadmap.view_all') }}
                    </button>
                </div>

                <div class="fmb-roadmap-scroll">
                    @forelse ($tree as $phase)
                        @if ($showFullTree || $phase->id === $currentPhaseId)
                            @include('livewire.focus.partials.phase', [
                                'phase' => $phase,
                                'currentPhaseId' => $currentPhaseId,
                                'currentStepId' => $current?->id,
                            ])
                        @else
                            @include('livewire.focus.partials.compact-phase', [
                                'phase' => $phase,
                                'currentPhaseId' => $currentPhaseId,
                            ])
                        @endif
                    @empty
                        <p class="fmb-muted">{{ __('focus.roadmap.empty') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- 6. Estacionar ideas --}}
        <div class="grid-stack-item" gs-id="parking" data-widget="parking">
            <div class="grid-stack-item-content fmb-widget fmb-widget-parking">
                <span class="fmb-widget-drag widget-drag" aria-hidden="true">⠿</span>
                <p class="fmb-eyebrow">{{ __('focus.parking.eyebrow') }}</p>

                <form class="fmb-park-form" wire:submit.prevent="parkIdea">
                    <input
                        type="text"
                        class="fmb-park-input"
                        data-park-input
                        wire:model="parkedIdeaText"
                        placeholder="{{ __('focus.parking.placeholder') }}"
                        aria-label="{{ __('focus.parking.aria') }}"
                        autocomplete="off"
                    >
                    <button type="submit" class="fmb-park-submit" aria-label="{{ __('focus.parking.submit') }}">↵</button>
                </form>

                <p class="fmb-park-message" aria-live="polite" data-park-message>{{ $parkedMessage }}</p>

                @if ($parkedIdeas->isNotEmpty())
                    <ul class="fmb-park-list">
                        @foreach ($parkedIdeas as $idea)
                            <li>{{ $idea->text }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        {{-- 7. Frases --}}
        <div class="grid-stack-item" gs-id="quotes" data-widget="quotes">
            <div class="grid-stack-item-content fmb-widget fmb-widget-quotes">
                <span class="fmb-widget-drag widget-drag" aria-hidden="true">⠿</span>
                <figure class="fmb-quote" wire:key="fmb-quote-{{ $quote?->id ?? 'none' }}" data-quote-block data-quote-id="{{ $quote?->id ?? 'none' }}">
                    @if ($quote !== null)
                        <blockquote data-quote-text>{{ $quote->text }}</blockquote>
                        @if ($quote->author !== null)
                            <figcaption>— {{ $quote->author }}</figcaption>
                        @endif
                    @else
                        <blockquote class="fmb-quote-empty">{{ __('focus.quotes.empty') }}</blockquote>
                    @endif
                </figure>
            </div>
        </div>
    </div>

    @include('livewire.focus.partials.timer', [
        'timer' => $timer,
        'timerItem' => $timerItem,
        'blocks' => $blocks,
        'sound' => $sound,
        'progress' => $progress,
    ])
</div>
