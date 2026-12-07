<x-filament-panels::page>
    <style>
        .fmb-settings { display: grid; gap: 16px; max-width: 840px; }
        .fmb-settings-grid { display: grid; gap: 16px; }
        @media (min-width: 720px) { .fmb-settings-grid { grid-template-columns: 1fr 1fr; } }
        .fmb-field { display: grid; gap: 6px; }
        .fmb-field label { font-size: 13px; font-weight: 650; }
        .fmb-field .fmb-help { font-size: 12px; color: color-mix(in srgb, currentColor 62%, transparent); line-height: 1.45; }
        .fmb-input {
            width: 100%; min-height: 40px; padding: 8px 11px;
            border-radius: 10px; border: 1px solid color-mix(in srgb, currentColor 22%, transparent);
            background: color-mix(in srgb, currentColor 5%, transparent);
            color: inherit; font: inherit;
        }
        .fmb-input:focus {
            outline: none; border-color: #1a73e8;
            box-shadow: 0 0 0 3px color-mix(in srgb, #1a73e8 20%, transparent);
        }
        .fmb-check {
            display: flex; align-items: center; gap: 10px;
            padding: 11px 12px; border-radius: 10px;
            border: 1px solid color-mix(in srgb, currentColor 18%, transparent);
            background: color-mix(in srgb, currentColor 4%, transparent);
            font-size: 13px;
        }
        .fmb-check input { width: 18px; height: 18px; accent-color: #1a73e8; }
        .fmb-actions { display: flex; align-items: center; gap: 12px; }
        .fmb-note { font-size: 12px; color: color-mix(in srgb, currentColor 60%, transparent); }
    </style>

    <form wire:submit="save" class="fmb-settings">
        <x-filament::section heading="Frases de ánimo" description="Cuándo aparecen durante un bloque de enfoque">
            <div class="fmb-settings-grid">
                <div class="fmb-field">
                    <label for="fmb-quote-interval">Cada cuántos minutos</label>
                    <input
                        id="fmb-quote-interval"
                        type="number"
                        min="1"
                        max="240"
                        class="fmb-input"
                        wire:model="quoteInterval"
                    >
                    <span class="fmb-help">Durante un bloque activo, las frases sólo aparecen en su widget. Nunca tapan el timer, el paso actual ni el porcentaje.</span>
                </div>

                <div class="fmb-field">
                    <label>Duración visible</label>
                    <div class="fmb-check" style="justify-content: space-between;">
                        <span>Unos 12 segundos, con revelado por palabras</span>
                        <span class="fmb-note">fijo</span>
                    </div>
                    <span class="fmb-help">El revelado se desactiva con «reducir movimiento».</span>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section heading="Temporizador" description="Bloques rápidos del timer flotante">
            <div class="fmb-settings-grid">
                <div class="fmb-field">
                    <label for="fmb-block-minutes">Duraciones de bloque</label>
                    <input
                        id="fmb-block-minutes"
                        type="text"
                        class="fmb-input"
                        placeholder="10, 25, 45"
                        wire:model="blockMinutes"
                    >
                    <span class="fmb-help">De 1 a 4 valores en minutos, separados por comas. Por defecto: 10, 25 y 45.</span>
                </div>

                <div class="fmb-field">
                    <label>Sonido</label>
                    <label class="fmb-check">
                        <input type="checkbox" wire:model="soundEnabled">
                        <span>Aviso suave al terminar un bloque</span>
                    </label>
                    <span class="fmb-help">Se reproduce con Web Audio, sin archivos externos.</span>
                </div>
            </div>
        </x-filament::section>


        <x-filament::section heading="Pomodoro" description="Descansos y rondas después de cada bloque de enfoque">
            <div class="fmb-settings-grid">
                <div class="fmb-field">
                    <label for="fmb-short-break">Descanso corto (min)</label>
                    <input
                        id="fmb-short-break"
                        type="number"
                        min="1"
                        max="60"
                        class="fmb-input"
                        wire:model="shortBreakMinutes"
                    >
                    <span class="fmb-help">Se usa en las primeras rondas del ciclo. Por defecto: 5.</span>
                </div>

                <div class="fmb-field">
                    <label for="fmb-long-break">Descanso largo (min)</label>
                    <input
                        id="fmb-long-break"
                        type="number"
                        min="1"
                        max="120"
                        class="fmb-input"
                        wire:model="longBreakMinutes"
                    >
                    <span class="fmb-help">Se usa al completar el ciclo. Por defecto: 15.</span>
                </div>

                <div class="fmb-field">
                    <label for="fmb-rounds">Bloques por ciclo</label>
                    <input
                        id="fmb-rounds"
                        type="number"
                        min="1"
                        max="12"
                        class="fmb-input"
                        wire:model="roundsPerCycle"
                    >
                    <span class="fmb-help">Después de este número de bloques completados toca el descanso largo. Por defecto: 4.</span>
                </div>

                <div class="fmb-field">
                    <label>Inicio automático</label>
                    <label class="fmb-check">
                        <input type="checkbox" wire:model="autoStartFocus">
                        <span>Empezar el siguiente bloque de enfoque al terminar el descanso</span>
                    </label>
                    <span class="fmb-help">Si está desactivado, tras el descanso verás «Descanso terminado» y decidirás tú.</span>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section heading="Aspecto" description="Tema del dashboard /focus">
            <div class="fmb-field" style="max-width: 360px;">
                <label for="fmb-theme">Tema</label>
                <select id="fmb-theme" class="fmb-input" wire:model="theme">
                    <option value="dark">Oscuro (recomendado para el monitor)</option>
                    <option value="light">Claro</option>
                </select>
                <span class="fmb-help">El panel de administración sigue el tema del sistema; /focus usa este ajuste.</span>
            </div>
        </x-filament::section>

        <div class="fmb-actions">
            <x-filament::button type="submit">
                Guardar ajustes
            </x-filament::button>
            <span class="fmb-note">Los cambios se aplican al recargar /focus.</span>
        </div>
    </form>
</x-filament-panels::page>
