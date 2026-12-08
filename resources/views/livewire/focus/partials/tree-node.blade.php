@foreach ($items as $node)
    @php
        $nodeDone = $node->isFullyDone();
        $nodePartial = ! $nodeDone && $node->isPartiallyDone();
        $nodeProgress = $node->progress();
    @endphp
    <li class="fmb-leaf {{ $nodeDone ? 'is-done' : '' }} {{ $node->id === $currentStepId ? 'is-current' : '' }}" wire:key="fmb-tree-{{ $node->id }}" data-flip-id="leaf-{{ $node->id }}">
        <div class="fmb-leaf-row">
            <button
                type="button"
                class="fmb-check {{ $nodeDone ? 'is-done' : ($nodePartial ? 'is-partial' : '') }}"
                wire:click="toggleItem({{ $node->id }})"
                aria-checked="{{ $nodeDone ? 'true' : ($nodePartial ? 'mixed' : 'false') }}"
                aria-label="{{ __('focus.roadmap.mark_aria', ['title' => $node->title]) }}"
            >{{ $nodeDone ? '✓' : ($nodePartial ? '–' : '') }}</button>

            <span class="fmb-leaf-title">{{ $node->title }}</span>

            @if ($node->children->isNotEmpty())
                <span class="fmb-leaf-count">{{ $nodeProgress->done }}/{{ $nodeProgress->total }}</span>
            @endif

            @if ($node->id === $currentStepId)
                <span class="fmb-now-pill">{{ __('focus.roadmap.now') }}</span>
            @endif
        </div>

        @if ($node->children->isNotEmpty())
            <ul class="fmb-subtree">
                @include('livewire.focus.partials.tree-node', [
                    'items' => $node->children,
                    'currentStepId' => $currentStepId,
                ])
            </ul>
        @endif
    </li>
@endforeach
