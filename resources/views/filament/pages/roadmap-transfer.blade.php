<x-filament-panels::page>
    <style>
        .fmb-transfer { display: grid; gap: 16px; max-width: 960px; }
        .fmb-transfer .fmb-row { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .fmb-transfer label { font-size: 13px; font-weight: 650; }
        .fmb-select, .fmb-json {
            width: 100%; color: inherit; font: inherit;
            border: 1px solid color-mix(in srgb, currentColor 22%, transparent);
            border-radius: 10px; background: color-mix(in srgb, currentColor 4%, transparent);
        }
        .fmb-select { min-height: 40px; padding: 8px 11px; max-width: 460px; }
        .fmb-json {
            min-height: 260px; padding: 12px; resize: vertical;
            font: 12px/1.5 ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            white-space: pre;
        }
        .fmb-json:focus { outline: none; border-color: #1a73e8; box-shadow: 0 0 0 3px color-mix(in srgb, #1a73e8 18%, transparent); }
        .fmb-note { font-size: 12px; line-height: 1.5; color: color-mix(in srgb, currentColor 62%, transparent); }
        .fmb-actions { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
        .fmb-copied { font-size: 12px; color: #188038; }
        .dark .fmb-copied { color: #81c995; }
    </style>

    <div class="fmb-transfer">
        <x-filament::section heading="{{ __('admin.transfer.export_heading') }}" description="{{ __('admin.transfer.export_description') }}">
            @if ($exportJson === '')
                <p class="fmb-note">{{ __('admin.transfer.no_roadmaps') }}</p>
            @else
                <div class="fmb-row" style="margin-bottom: 10px;">
                    <div style="flex: 1 1 280px;">
                        <label for="fmb-export-roadmap">{{ __('admin.transfer.roadmap') }}</label><br>
                        <select id="fmb-export-roadmap" class="fmb-select" wire:model.live="roadmapId">
                            @foreach ($roadmaps as $option)
                                <option value="{{ $option->id }}">{{ $option->title }}{{ $option->is_active ? __('admin.transfer.active') : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div x-data="{ copied: false }">
                    <textarea x-ref="json" class="fmb-json" readonly>{{ $exportJson }}</textarea>
                    <div class="fmb-actions" style="margin-top: 10px;">
                        <x-filament::button type="button" wire:click="download">
                            {{ __('admin.transfer.download') }}
                        </x-filament::button>
                        <x-filament::button
                            type="button"
                            color="gray"
                            x-on:click="navigator.clipboard.writeText($refs.json.value).then(() => copied = true)"
                        >
                            {{ __('admin.transfer.copy') }}
                        </x-filament::button>
                        <span class="fmb-copied" x-show="copied" x-cloak>{{ __('admin.transfer.copied') }}</span>
                    </div>
                </div>
            @endif
        </x-filament::section>

        <x-filament::section heading="{{ __('admin.transfer.import_heading') }}" description="{{ __('admin.transfer.import_description') }}">
            <p class="fmb-note" style="margin-top: 0;">{{ __('admin.transfer.import_help') }}</p>
            <label for="fmb-import-json">{{ __('admin.transfer.json') }}</label>
            <textarea
                id="fmb-import-json"
                class="fmb-json"
                placeholder="{{ __('admin.transfer.json_placeholder') }}"
                wire:model="importJson"
                spellcheck="false"
            ></textarea>
            <div class="fmb-actions" style="margin-top: 10px;">
                <x-filament::button type="button" wire:click="import" wire:loading.attr="disabled" wire:target="import">
                    {{ __('admin.transfer.import_button') }}
                </x-filament::button>
                <span class="fmb-note" wire:loading wire:target="import">{{ __('admin.transfer.importing') }}</span>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
