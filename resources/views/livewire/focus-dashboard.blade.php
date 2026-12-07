<div
    id="fmb-focus"
    class="fmb-focus {{ $editingLayout ? 'is-editing' : '' }}"
    data-layouts="{{ json_encode($layouts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}"
    data-timezone="{{ config('app.timezone') }}"
    data-show-full-tree="{{ $showFullTree ? '1' : '0' }}"
    @if (! $editingLayout) wire:poll.10s="refreshState" @endif
>
    <header class="fmb-topbar">
        <div class="fmb-brand">
            <span class="fmb-brand-dot" aria-hidden="true"></span>
            focusmybrain
        </div>

        <div class="fmb-roadmap-name">
            {{ $roadmap?->title ?? 'Sin roadmap activo' }}
        </div>

        <div class="fmb-top-actions">
            <button type="button" class="fmb-btn-ghost" data-layout-edit>
                Editar diseño <kbd>E</kbd>
            </button>
            <a href="{{ url('/admin') }}" class="fmb-btn-ghost">Panel</a>
        </div>
    </header>

    <div class="fmb-editbar" data-editbar @if (! $editingLayout) hidden @endif>
        <span class="fmb-edit-title">Mueve con ⠿ · redimensiona desde las esquinas · elige qué se ve</span>
        @foreach (['now' => 'Ahora', 'progress' => 'Progreso', 'week' => 'Semana', 'clock' => 'Reloj', 'roadmap' => 'Roadmap', 'parking' => 'Ideas', 'quotes' => 'Frases'] as $widgetId => $widgetLabel)
            <button type="button" class="fmb-chip" data-widget-toggle="{{ $widgetId }}" aria-pressed="true">
                {{ $widgetLabel }}
            </button>
        @endforeach
        <span class="fmb-edit-spacer"></span>
        <button type="button" class="fmb-btn-save" data-layout-save>Guardar</button>
        <button type="button" class="fmb-btn-cancel" data-layout-cancel>Cancelar</button>
    </div>

    <div class="grid-stack" id="fmb-grid">
        {{-- 1. Ahora toca --}}
        <div class="grid-stack-item" gs-id="now" data-widget="now">
            <div class="grid-stack-item-content fmb-widget fmb-widget-now">
                <span class="fmb-widget-drag widget-drag" aria-hidden="true">⠿</span>

                @if ($roadmap === null)
                    <p class="fmb-eyebrow">Sin roadmap</p>
                    <h1 class="fmb-now-title">Activa un roadmap para empezar.</h1>
                    <p class="fmb-muted">Puedes crearlo o activarlo desde el <a href="{{ url('/admin') }}">panel</a>.</p>
                @elseif ($current !== null)
                    <div class="fmb-now-main">
                        <button
                            type="button"
                            class="fmb-bigcheck"
                            wire:click="completeCurrent"
                            aria-label="Marcar el paso actual como hecho"
                            title="Marcar como hecho"
                        ></button>

                        <div class="fmb-now-copy">
                            <p class="fmb-eyebrow">Ahora toca · solo esto</p>
                            <h1 class="fmb-now-title">{{ $current->title !== '' ? $current->title : 'Ponle nombre a este paso' }}</h1>

                            @if ($current->pathTitles()->isNotEmpty())
                                <p class="fmb-now-path">{{ $current->pathTitles()->implode(' › ') }}</p>
                            @endif

                            <p class="fmb-now-next">
                                @if ($next !== null)
                                    Después: <b>{{ $next->title }}</b>
                                @else
                                    Es el último paso. Lo estás haciendo.
                                @endif
                            </p>

                            @if ($showLastAdvance && $lastAdvanceItem !== null)
                                <p class="fmb-now-last">
                                    Último avance: <b>{{ $lastAdvanceItem->title }}</b> · {{ $lastAdvanceAt?->diffForHumans() }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="fmb-now-footer">
                        <button type="button" class="fmb-link-button" wire:click="splitCurrent">
                            ¿Muy grande? Divídelo
                        </button>

                        @if ($splitItemId !== null)
                            <form class="fmb-split" wire:submit.prevent="saveSplit">
                                <label for="fmb-split-title">Primera parte:</label>
                                <input
                                    id="fmb-split-title"
                                    type="text"
                                    wire:model="splitTitle"
                                    placeholder="Nombre de la primera parte"
                                    autofocus
                                >
                                <button type="submit" class="fmb-btn-save">Guardar</button>
                                <button type="button" class="fmb-btn-cancel" wire:click="cancelSplit">Cancelar</button>
                            </form>
                        @endif
                    </div>
                @else
                    <p class="fmb-eyebrow">Ruta completa</p>
                    <h1 class="fmb-now-title">Buen trabajo.</h1>
                    <p class="fmb-muted">No queda ningún paso pendiente. Disfruta el final.</p>
                @endif
            </div>
        </div>

        {{-- 2. Progreso --}}
        <div class="grid-stack-item" gs-id="progress" data-widget="progress">
            <div class="grid-stack-item-content fmb-widget fmb-widget-progress">
                <span class="fmb-widget-drag widget-drag" aria-hidden="true">⠿</span>
                <p class="fmb-eyebrow">Progreso</p>
                <div class="fmb-pct">
                    <span class="fmb-pct-number">{{ $progress?->percent() ?? 0 }}</span><span class="fmb-pct-sign">%</span>
                </div>
                <div class="fmb-progress-bar"><i style="width: {{ $progress?->percent() ?? 0 }}%"></i></div>
                <p class="fmb-progress-meta">
                    <b>{{ $progress?->done ?? 0 }}</b> de <b>{{ $progress?->total ?? 0 }}</b> pasos ·
                    <b>{{ $doneToday }}</b> hoy
                </p>
            </div>
        </div>

        {{-- 3. Semana --}}
        <div class="grid-stack-item" gs-id="week" data-widget="week">
            <div class="grid-stack-item-content fmb-widget fmb-widget-week">
                <span class="fmb-widget-drag widget-drag" aria-hidden="true">⠿</span>
                <p class="fmb-eyebrow">Semana</p>
                <div class="fmb-week-days">
                    @foreach ($week['days'] as $day)
                        <div class="fmb-day level-{{ $day['level'] }} {{ $day['is_today'] ? 'is-today' : '' }}" title="{{ $day['count'] }} pasos">
                            <span class="fmb-day-letter">{{ $day['letter'] }}</span>
                            <i class="fmb-day-box" aria-hidden="true"></i>
                            <span class="fmb-day-number">{{ \Carbon\Carbon::parse($day['date'])->day }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="fmb-week-meta">Avanzaste <b>{{ $week['days_with_progress'] }} de 7 días</b>. Sin rachas que se rompan.</p>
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
                    <p class="fmb-eyebrow">Roadmap</p>
                    <button type="button" class="fmb-link-button" wire:click="toggleTree">
                        {{ $showFullTree ? 'Vista foco' : 'Ver todo' }}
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
                        <p class="fmb-muted">Todavía no hay fases.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- 6. Estacionar ideas --}}
        <div class="grid-stack-item" gs-id="parking" data-widget="parking">
            <div class="grid-stack-item-content fmb-widget fmb-widget-parking">
                <span class="fmb-widget-drag widget-drag" aria-hidden="true">⠿</span>
                <p class="fmb-eyebrow">Estacionar ideas</p>

                <form class="fmb-park-form" wire:submit.prevent="parkIdea">
                    <input
                        type="text"
                        class="fmb-park-input"
                        data-park-input
                        wire:model="parkedIdeaText"
                        placeholder="¿Se te cruzó otra idea? Anótala aquí y vuelve a lo tuyo  ( / )"
                        aria-label="Estacionar una idea"
                        autocomplete="off"
                    >
                    <button type="submit" class="fmb-park-submit" aria-label="Estacionar idea">↵</button>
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
                        <blockquote class="fmb-quote-empty">Añade frases desde el panel para verte aquí.</blockquote>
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
