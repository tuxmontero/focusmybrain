@php
    $isPhase = $item->parent_id === null;
    $progress = $item->progress();
    $isDone = $item->isFullyDone();
    $isPartial = ! $isDone && $item->isPartiallyDone();
    $hasChildren = $item->children->isNotEmpty();
    $tint = $isPhase && $item->color !== null ? \App\Focus\Palette::tint($item->color) : null;
    $ink = $isPhase && $item->color !== null ? \App\Focus\Palette::ink($item->color) : null;
    $overdue = $isPhase && $item->due_date !== null && ! $isDone && $item->due_date->isBefore(today());
@endphp

<li
    class="fmb-node {{ $isPhase ? 'fmb-phase fmb-phase-head' : '' }} {{ $item->id === $currentStepId ? 'fmb-current' : '' }}"
    data-id="{{ $item->id }}"
    @if ($tint !== null) style="--fmb-tint: {{ $tint }}; --fmb-ink: {{ $ink }};" @endif
    x-data="{ open: true }"
    wire:key="fmb-item-{{ $item->id }}"
    data-flip-id="admin-item-{{ $item->id }}"
>
    <div class="fmb-row">
        <button type="button" class="fmb-handle" aria-label="Arrastrar para reordenar o anidar">⠿</button>

        @if ($hasChildren)
            <button type="button" class="fmb-fold" aria-label="Plegar o desplegar" x-on:click="open = ! open" :class="{ 'is-closed': ! open }">▾</button>
        @else
            <span class="fmb-fold-spacer"></span>
        @endif

        <button
            type="button"
            class="fmb-check {{ $isDone ? 'is-done' : ($isPartial ? 'is-partial' : '') }}"
            wire:click="toggle({{ $item->id }})"
            aria-checked="{{ $isDone ? 'true' : ($isPartial ? 'mixed' : 'false') }}"
            aria-label="Marcar {{ $isPhase ? 'fase' : 'paso' }}"
            title="{{ $isDone ? 'Desmarcar' : 'Marcar completado' }}"
        >{{ $isDone ? '✓' : ($isPartial ? '–' : '') }}</button>

        <input
            type="text"
            class="fmb-title"
            data-fmb-id="{{ $item->id }}"
            value="{{ $item->title }}"
            placeholder="{{ $isPhase ? 'Nombre de la fase' : 'Escribe un paso…' }}"
            autocomplete="off"
            spellcheck="false"
            wire:change="updateTitle({{ $item->id }}, $event.target.value)"
            x-on:keydown.enter.prevent="$wire.addSibling({{ $item->id }}, $el.value)"
            x-on:keydown.tab.prevent="$event.shiftKey ? $wire.outdent({{ $item->id }}, $el.value) : $wire.indent({{ $item->id }}, $el.value)"
            x-on:keydown.backspace="if ($el.value === '') { $event.preventDefault(); $wire.deleteEmpty({{ $item->id }}) }"
            x-on:keydown.escape="$el.blur()"
        />

        @if ($item->id === $currentStepId)
            <span class="fmb-now">Ahora</span>
        @endif

        @if ($isDone)
            <span class="fmb-done-label">hecho</span>
        @endif

        <span class="fmb-count">{{ $progress->done }}/{{ $progress->total }}</span>

        <div class="fmb-actions">
            <button type="button" class="fmb-mini" wire:click="addChild({{ $item->id }})" title="Añadir hijo">+ hijo</button>
            <button type="button" class="fmb-mini" wire:click="addSibling({{ $item->id }}, '')" title="Añadir hermano">+ hermano</button>
            <button type="button" class="fmb-mini fmb-del" wire:click="deleteItem({{ $item->id }})" wire:confirm="¿Eliminar «{{ $item->title ?: 'este ítem' }}» y todo su contenido?" title="Eliminar">×</button>
        </div>
    </div>

    @if ($isPhase)
        <div class="fmb-meta">
            <label>
                Meta
                <input
                    type="date"
                    class="fmb-date"
                    value="{{ $item->due_date?->toDateString() }}"
                    wire:change="setDueDate({{ $item->id }}, $event.target.value)"
                >
            </label>

            <label>
                Color
                <select class="fmb-color" wire:change="setColor({{ $item->id }}, $event.target.value)">
                    <option value="">Neutro</option>
                    @foreach (\App\Focus\Palette::options() as $key => $name)
                        <option value="{{ $key }}" @selected(($item->color ?? '') === (string) $key)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>

            @if ($overdue)
                <span class="fmb-late">La fecha pasó · ajústala sin culpa</span>
            @elseif ($item->due_date !== null)
                <span>Meta: {{ $item->due_date->translatedFormat('j M') }}</span>
            @else
                <span>Sin fecha meta</span>
            @endif

            <div class="fmb-phase-bar"><i style="width: {{ $progress->percent() }}%"></i></div>
        </div>
    @endif

    <ul
        class="fmb-sortable fmb-children {{ $hasChildren ? '' : 'is-empty' }}"
        data-parent-id="{{ $item->id }}"
        x-show="open"
    >
        @foreach ($item->children as $child)
            @include('filament.pages.partials.item-node', [
                'item' => $child,
                'currentStepId' => $currentStepId,
            ])
        @endforeach
    </ul>
</li>
