<x-filament-panels::page>
    @vite('resources/js/filament.js')
    <style>
        .fmb-page {
            --fmb-ink: #202124;
            --fmb-mute: #5f6368;
            --fmb-line: #dadce0;
            --fmb-card: #ffffff;
            --fmb-soft: #f1f3f4;
            --fmb-acc: #1a73e8;
            --fmb-ok: #188038;
            --fmb-soft-ok: #e6f4ea;
            --fmb-warn: #b06000;
            --fmb-danger: #5f6368;
            color: var(--fmb-ink);
        }

        .dark .fmb-page {
            --fmb-ink: #e8eaed;
            --fmb-mute: #9aa0a6;
            --fmb-line: #3c4043;
            --fmb-card: #202124;
            --fmb-soft: #141517;
            --fmb-acc: #8ab4f8;
            --fmb-ok: #81c995;
            --fmb-soft-ok: #1e3a29;
            --fmb-warn: #fdd663;
            --fmb-danger: #9aa0a6;
        }

        .fmb-page * { box-sizing: border-box; }
        .fmb-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 18px;
            padding: 16px 18px;
            margin-bottom: 14px;
            background: var(--fmb-card);
            border: 1px solid var(--fmb-line);
            border-radius: 16px;
        }
        .fmb-toolbar label { font-size: 12px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--fmb-mute); }
        .fmb-select, .fmb-date, .fmb-color {
            font: inherit;
            color: var(--fmb-ink);
            background: var(--fmb-soft);
            border: 1px solid var(--fmb-line);
            border-radius: 10px;
            padding: 8px 10px;
            min-height: 38px;
        }
        .fmb-select { min-width: 220px; font-weight: 650; }
        .fmb-summary { display: flex; align-items: center; gap: 12px; flex: 1; min-width: 240px; }
        .fmb-summary strong { font-size: 30px; line-height: 1; letter-spacing: -.02em; }
        .fmb-summary span { color: var(--fmb-mute); font-size: 14px; }
        .fmb-bar { flex: 1; min-width: 90px; height: 9px; border-radius: 99px; background: var(--fmb-line); overflow: hidden; }
        .fmb-bar i { display: block; height: 100%; border-radius: inherit; background: var(--fmb-acc); transition: width .4s ease; }
        .fmb-link { color: var(--fmb-acc); font-weight: 600; font-size: 14px; text-decoration: none; }
        .fmb-hint { color: var(--fmb-mute); font-size: 13px; margin: 0 2px 12px; line-height: 1.55; }
        .fmb-hint b { color: var(--fmb-ink); font-weight: 650; }
        .fmb-tree { padding: 12px; background: var(--fmb-card); border: 1px solid var(--fmb-line); border-radius: 18px; }
        .fmb-roots { padding-left: 0; }
        .fmb-sortable { list-style: none; margin: 0; padding: 0; }
        .fmb-children { margin: 2px 0 4px 28px; padding-left: 8px; border-left: 1px dashed var(--fmb-line); min-height: 6px; }
        .fmb-children.is-empty { transition: min-height .15s ease, background .15s ease; }
        .fmb-children.is-empty:hover { min-height: 26px; background: color-mix(in srgb, var(--fmb-acc) 8%, transparent); border-radius: 8px; }
        .fmb-node { margin: 2px 0; border-radius: 11px; }
        .fmb-row {
            display: flex;
            align-items: center;
            gap: 7px;
            min-height: 44px;
            padding: 3px 6px;
            border-radius: 11px;
        }
        .fmb-row:hover { background: color-mix(in srgb, var(--fmb-ink) 5%, transparent); }
        .fmb-phase-head > .fmb-row {
            background: color-mix(in srgb, var(--fmb-tint) 34%, var(--fmb-card));
            border: 1px solid color-mix(in srgb, var(--fmb-tint) 45%, var(--fmb-line));
        }
        .dark .fmb-phase-head > .fmb-row { background: color-mix(in srgb, var(--fmb-tint) 13%, var(--fmb-card)); }
        .fmb-handle {
            flex: none; width: 24px; height: 32px; border: 0; border-radius: 8px;
            background: transparent; color: var(--fmb-mute); cursor: grab; opacity: .35;
            font-size: 16px; line-height: 1; letter-spacing: -2px;
        }
        .fmb-row:hover .fmb-handle { opacity: 1; }
        .fmb-handle:active { cursor: grabbing; }
        .fmb-fold {
            flex: none; width: 22px; height: 30px; border: 0; border-radius: 7px;
            background: transparent; color: var(--fmb-mute); cursor: pointer; transition: transform .14s ease;
        }
        .fmb-fold.is-closed { transform: rotate(-90deg); }
        .fmb-fold-spacer { flex: none; width: 22px; }
        .fmb-check {
            flex: none; width: 27px; height: 27px; margin: 0 2px;
            border: 2px solid var(--fmb-mute); border-radius: 7px;
            background: transparent; color: var(--fmb-card);
            display: grid; place-items: center; font-size: 16px; font-weight: 800;
            cursor: pointer; transition: transform .12s ease, background .12s ease, border-color .12s ease;
        }
        .fmb-check:active { transform: scale(.9); }
        .fmb-check.is-done { background: var(--fmb-ok); border-color: var(--fmb-ok); color: #fff; }
        .fmb-check.is-partial { border-color: var(--fmb-ink); color: var(--fmb-ink); }
        .fmb-title {
            flex: 1; min-width: 80px; padding: 7px 8px; border: 1px solid transparent;
            border-radius: 8px; background: transparent; color: inherit;
            font: inherit; font-size: 16px; line-height: 1.3; outline: none;
        }
        .fmb-title:hover { border-color: color-mix(in srgb, var(--fmb-line) 60%, transparent); }
        .fmb-title:focus { background: var(--fmb-card); border-color: var(--fmb-acc); box-shadow: 0 0 0 3px color-mix(in srgb, var(--fmb-acc) 18%, transparent); }
        .fmb-phase-head .fmb-title { font-size: 17px; font-weight: 750; }
        .fmb-title::placeholder { color: var(--fmb-mute); opacity: .8; }
        .fmb-count { flex: none; color: var(--fmb-mute); font-size: 12px; font-variant-numeric: tabular-nums; padding: 2px 6px; }
        .fmb-done-label { flex: none; color: var(--fmb-ok); font-size: 12px; font-weight: 700; }
        .fmb-now {
            flex: none; padding: 3px 8px; border-radius: 99px;
            background: color-mix(in srgb, var(--fmb-acc) 16%, transparent);
            color: var(--fmb-acc); font-size: 11px; font-weight: 800; letter-spacing: .04em; text-transform: uppercase;
        }
        .fmb-actions { display: flex; flex: none; align-items: center; gap: 2px; opacity: 0; transition: opacity .12s ease; }
        .fmb-row:hover .fmb-actions, .fmb-row:focus-within .fmb-actions { opacity: 1; }
        .fmb-mini {
            border: 0; background: transparent; color: var(--fmb-mute); cursor: pointer;
            font: inherit; font-size: 12px; padding: 5px 6px; border-radius: 7px; white-space: nowrap;
        }
        .fmb-mini:hover { background: color-mix(in srgb, var(--fmb-ink) 8%, transparent); color: var(--fmb-ink); }
        .fmb-mini.fmb-del { font-size: 18px; line-height: 1; padding: 2px 8px; }
        .fmb-mini.fmb-del:hover { color: var(--fmb-ink); }
        .fmb-meta {
            display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px;
            margin: 2px 0 6px 55px; padding: 0 6px 8px;
            color: var(--fmb-mute); font-size: 12px;
        }
        .fmb-meta label { display: inline-flex; align-items: center; gap: 6px; }
        .fmb-meta .fmb-date { min-height: 30px; padding: 4px 7px; font-size: 12px; }
        .fmb-meta .fmb-color { min-height: 30px; padding: 4px 7px; font-size: 12px; }
        .fmb-late { color: var(--fmb-warn); font-weight: 650; }
        .fmb-phase-bar { flex: 1 1 100px; height: 5px; border-radius: 99px; background: color-mix(in srgb, var(--fmb-line) 70%, transparent); overflow: hidden; }
        .fmb-phase-bar i { display: block; height: 100%; background: var(--fmb-ink); opacity: .55; border-radius: inherit; }
        .fmb-current > .fmb-row { box-shadow: inset 3px 0 0 var(--fmb-acc); background: color-mix(in srgb, var(--fmb-acc) 8%, transparent); }
        .fmb-add-root {
            display: inline-flex; align-items: center; gap: 6px; margin-top: 12px;
            min-height: 40px; padding: 8px 16px; border-radius: 99px;
            border: 1px dashed var(--fmb-mute); background: transparent;
            color: var(--fmb-ink); font: inherit; font-size: 14px; font-weight: 600; cursor: pointer;
        }
        .fmb-add-root:hover { border-color: var(--fmb-acc); color: var(--fmb-acc); }
        .fmb-empty {
            padding: 28px; text-align: center; color: var(--fmb-mute);
            border: 1px dashed var(--fmb-line); border-radius: 16px; background: var(--fmb-card);
        }
        .fmb-empty strong { display: block; margin-bottom: 6px; color: var(--fmb-ink); font-size: 18px; }
        .fmb-ghost { opacity: .35; }
        .fmb-drag { opacity: .9; }
        @media (max-width: 720px) {
            .fmb-actions { opacity: 1; }
            .fmb-mini { font-size: 0; padding: 5px 7px; }
            .fmb-mini::first-letter { font-size: 15px; }
            .fmb-meta { margin-left: 34px; }
            .fmb-children { margin-left: 14px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .fmb-page * { transition: none !important; animation: none !important; }
        }
    </style>

    <div class="fmb-page">
        @if ($roadmaps->isEmpty())
            <div class="fmb-empty">
                <strong>{{ __('admin.tree.empty_title') }}</strong>
                <p>{{ __('admin.tree.empty_description') }}</p>
                <a class="fmb-link" href="{{ \App\Filament\Resources\Roadmaps\RoadmapResource::getUrl('create') }}">{{ __('admin.tree.create_first') }}</a>
            </div>
        @else
            <div class="fmb-toolbar">
                <div>
                    <label for="fmb-roadmap">{{ __('admin.tree.roadmap') }}</label><br>
                    <select id="fmb-roadmap" class="fmb-select" wire:model.live="roadmapId">
                        @foreach ($roadmaps as $option)
                            <option value="{{ $option->id }}">{{ $option->title }}{{ $option->is_active ? __('admin.tree.active_suffix') : '' }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($roadmap !== null && $progress !== null)
                    <div class="fmb-summary">
                        <strong>{{ $progress->percent() }}%</strong>
                        <div style="flex:1; min-width:130px;">
                            <div class="fmb-bar"><i style="width: {{ $progress->percent() }}%"></i></div>
                            <span style="display:block; margin-top:5px;">{{ __('admin.tree.progress_steps', ['done' => $progress->done, 'total' => $progress->total]) }}</span>
                        </div>
                    </div>
                    <a class="fmb-link" href="{{ \App\Filament\Resources\Roadmaps\RoadmapResource::getUrl('edit', ['record' => $roadmap]) }}">{{ __('admin.tree.roadmap_settings') }}</a>
                @endif
            </div>

            @if ($roadmap === null || $progress === null)
                <div class="fmb-empty"><strong>{{ __('admin.tree.select') }}</strong></div>
            @else
                <p class="fmb-hint">
                    {!! __('admin.tree.hint') !!}
                    @if ($currentStep !== null)
                        <br>{!! __('admin.tree.now', ['title' => '<b>'.e($currentStep->title).'</b>']) !!}
                    @endif
                </p>

                <div class="fmb-tree">
                    <ul class="fmb-sortable fmb-roots" data-parent-id="">
                        @foreach ($tree as $item)
                            @include('filament.pages.partials.item-node', [
                                'item' => $item,
                                'currentStepId' => $currentStepId,
                            ])
                        @endforeach
                    </ul>

                    <button type="button" class="fmb-add-root" wire:click="addRoot">＋ {{ __('admin.tree.add_phase') }}</button>
                </div>
            @endif
        @endif
    </div>
</x-filament-panels::page>
