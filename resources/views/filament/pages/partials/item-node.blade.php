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
        <button type="button" class="fmb-handle" aria-label="{{ __('admin.tree.drag') }}">⠿</button>

        @if ($hasChildren)
            <button type="button" class="fmb-fold" aria-label="{{ __('admin.tree.fold') }}" x-on:click="open = ! open" :class="{ 'is-closed': ! open }">▾</button>
        @else
            <span class="fmb-fold-spacer"></span>
        @endif

        <button
            type="button"
            class="fmb-check {{ $isDone ? 'is-done' : ($isPartial ? 'is-partial' : '') }}"
            wire:click="toggle({{ $item->id }})"
            aria-checked="{{ $isDone ? 'true' : ($isPartial ? 'mixed' : 'false') }}"
            aria-label="{{ $isPhase ? __('admin.tree.mark_phase') : __('admin.tree.mark_step') }}"
            title="{{ $isDone ? __('admin.tree.unmark') : __('admin.tree.mark_done') }}"
        >{{ $isDone ? '✓' : ($isPartial ? '–' : '') }}</button>

        <input
            type="text"
            class="fmb-title"
            data-fmb-id="{{ $item->id }}"
            value="{{ $item->title }}"
            placeholder="{{ $isPhase ? __('admin.tree.placeholder_phase') : __('admin.tree.placeholder_step') }}"
            autocomplete="off"
            spellcheck="false"
            wire:change="updateTitle({{ $item->id }}, $event.target.value)"
            x-on:keydown.enter.prevent="$wire.addSibling({{ $item->id }}, $el.value)"
            x-on:keydown.tab.prevent="$event.shiftKey ? $wire.outdent({{ $item->id }}, $el.value) : $wire.indent({{ $item->id }}, $el.value)"
            x-on:keydown.backspace="if ($el.value === '') { $event.preventDefault(); $wire.deleteEmpty({{ $item->id }}) }"
            x-on:keydown.escape="$el.blur()"
        />

        @if ($item->id === $currentStepId)
            <span class="fmb-now">{{ __('admin.tree.now_pill') }}</span>
        @endif

        @if ($isDone)
            <span class="fmb-done-label">{{ __('admin.tree.done') }}</span>
        @endif

        <span class="fmb-count">{{ $progress->done }}/{{ $progress->total }}</span>

        <div class="fmb-actions">
            <button type="button" class="fmb-mini" wire:click="addChild({{ $item->id }})" title="{{ __('admin.tree.add_child') }}">{{ __('admin.tree.add_child') }}</button>
            <button type="button" class="fmb-mini" wire:click="addSibling({{ $item->id }}, '')" title="{{ __('admin.tree.add_sibling') }}">{{ __('admin.tree.add_sibling') }}</button>
            <button type="button" class="fmb-mini fmb-del" wire:click="deleteItem({{ $item->id }})" wire:confirm="{{ __('admin.tree.delete_confirm', ['title' => $item->title ?: __('admin.tree.item')]) }}" title="{{ __('admin.tree.delete') }}">×</button>
        </div>
    </div>

    @if ($isPhase)
        <div class="fmb-meta">
            <label>
                {{ __('admin.tree.meta') }}
                <input
                    type="date"
                    class="fmb-date"
                    value="{{ $item->due_date?->toDateString() }}"
                    wire:change="setDueDate({{ $item->id }}, $event.target.value)"
                >
            </label>

            <label>
                {{ __('admin.tree.color') }}
                <select class="fmb-color" wire:change="setColor({{ $item->id }}, $event.target.value)">
                    <option value="">{{ __('admin.tree.neutral') }}</option>
                    @foreach (\App\Focus\Palette::options() as $key => $name)
                        <option value="{{ $key }}" @selected(($item->color ?? '') === (string) $key)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>

            @if ($overdue)
                <span class="fmb-late">{{ __('admin.tree.due_passed') }}</span>
            @elseif ($item->due_date !== null)
                <span>{{ __('admin.tree.due', ['date' => $item->due_date->translatedFormat('j M')]) }}</span>
            @else
                <span>{{ __('admin.tree.no_due') }}</span>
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
