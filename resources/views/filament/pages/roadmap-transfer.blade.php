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
        <x-filament::section heading="Exportar" description="Descarga el roadmap activo en un JSON compatible con el demo">
            @if ($exportJson === '')
                <p class="fmb-note">No hay roadmaps todavía. Crea uno primero.</p>
            @else
                <div class="fmb-row" style="margin-bottom: 10px;">
                    <div style="flex: 1 1 280px;">
                        <label for="fmb-export-roadmap">Roadmap</label><br>
                        <select id="fmb-export-roadmap" class="fmb-select" wire:model.live="roadmapId">
                            @foreach ($roadmaps as $option)
                                <option value="{{ $option->id }}">{{ $option->title }}{{ $option->is_active ? ' · activo' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div x-data="{ copied: false }">
                    <textarea x-ref="json" class="fmb-json" readonly>{{ $exportJson }}</textarea>
                    <div class="fmb-actions" style="margin-top: 10px;">
                        <x-filament::button type="button" wire:click="download">
                            Descargar JSON
                        </x-filament::button>
                        <x-filament::button
                            type="button"
                            color="gray"
                            x-on:click="navigator.clipboard.writeText($refs.json.value).then(() => copied = true)"
                        >
                            Copiar
                        </x-filament::button>
                        <span class="fmb-copied" x-show="copied" x-cloak>Copiado.</span>
                    </div>
                </div>
            @endif
        </x-filament::section>

        <x-filament::section heading="Importar" description="Crea un roadmap nuevo desde un JSON del demo o de focusmybrain">
            <p class="fmb-note" style="margin-top: 0;">
                Pega el JSON completo. Se conservan título, árbol, fechas, estado de los pasos, colores e ideas
                estacionadas. La importación siempre crea un roadmap nuevo y no sobrescribe nada.
            </p>
            <label for="fmb-import-json">JSON</label>
            <textarea
                id="fmb-import-json"
                class="fmb-json"
                placeholder="Pega aquí el JSON..."
                wire:model="importJson"
                spellcheck="false"
            ></textarea>
            <div class="fmb-actions" style="margin-top: 10px;">
                <x-filament::button type="button" wire:click="import" wire:loading.attr="disabled" wire:target="import">
                    Importar como roadmap nuevo
                </x-filament::button>
                <span class="fmb-note" wire:loading wire:target="import">Importando…</span>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
