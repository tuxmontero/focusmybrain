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

        <x-filament::section heading="{{ __('settings.language.heading') }}" description="{{ __('settings.language.description') }}">
            <div class="fmb-field" style="max-width: 360px;">
                <label for="fmb-locale">{{ __('settings.language.label') }}</label>
                <select id="fmb-locale" class="fmb-input" wire:model="locale">
                    <option value="es">{{ __('settings.language.es') }}</option>
                    <option value="en">{{ __('settings.language.en') }}</option>
                </select>
                <span class="fmb-help">{{ __('settings.language.help') }}</span>
            </div>
        </x-filament::section>

        <x-filament::section heading="{{ __('settings.quotes.heading') }}" description="{{ __('settings.quotes.description') }}">
            <div class="fmb-settings-grid">
                <div class="fmb-field">
                    <label for="fmb-quote-interval">{{ __('settings.quotes.interval') }}</label>
                    <input
                        id="fmb-quote-interval"
                        type="number"
                        min="1"
                        max="240"
                        class="fmb-input"
                        wire:model="quoteInterval"
                    >
                    <span class="fmb-help">{{ __('settings.quotes.interval_help') }}</span>
                </div>

                <div class="fmb-field">
                    <label>{{ __('settings.quotes.duration') }}</label>
                    <div class="fmb-check" style="justify-content: space-between;">
                        <span>{{ __('settings.quotes.duration_value') }}</span>
                        <span class="fmb-note">{{ __('settings.quotes.fixed') }}</span>
                    </div>
                    <span class="fmb-help">{{ __('settings.quotes.duration_help') }}</span>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section heading="{{ __('settings.timer.heading') }}" description="{{ __('settings.timer.description') }}">
            <div class="fmb-settings-grid">
                <div class="fmb-field">
                    <label for="fmb-block-minutes">{{ __('settings.timer.blocks') }}</label>
                    <input
                        id="fmb-block-minutes"
                        type="text"
                        class="fmb-input"
                        placeholder="10, 25, 45"
                        wire:model="blockMinutes"
                    >
                    <span class="fmb-help">{{ __('settings.timer.blocks_help') }}</span>
                </div>

                <div class="fmb-field">
                    <label>{{ __('settings.timer.sound') }}</label>
                    <label class="fmb-check">
                        <input type="checkbox" wire:model="soundEnabled">
                        <span>{{ __('settings.timer.sound_label') }}</span>
                    </label>
                    <span class="fmb-help">{{ __('settings.timer.sound_help') }}</span>
                </div>
            </div>
        </x-filament::section>


        <x-filament::section heading="{{ __('settings.pomodoro.heading') }}" description="{{ __('settings.pomodoro.description') }}">
            <div class="fmb-settings-grid">
                <div class="fmb-field">
                    <label for="fmb-short-break">{{ __('settings.pomodoro.short_break') }}</label>
                    <input
                        id="fmb-short-break"
                        type="number"
                        min="1"
                        max="60"
                        class="fmb-input"
                        wire:model="shortBreakMinutes"
                    >
                    <span class="fmb-help">{{ __('settings.pomodoro.short_break_help') }}</span>
                </div>

                <div class="fmb-field">
                    <label for="fmb-long-break">{{ __('settings.pomodoro.long_break') }}</label>
                    <input
                        id="fmb-long-break"
                        type="number"
                        min="1"
                        max="120"
                        class="fmb-input"
                        wire:model="longBreakMinutes"
                    >
                    <span class="fmb-help">{{ __('settings.pomodoro.long_break_help') }}</span>
                </div>

                <div class="fmb-field">
                    <label for="fmb-rounds">{{ __('settings.pomodoro.rounds') }}</label>
                    <input
                        id="fmb-rounds"
                        type="number"
                        min="1"
                        max="12"
                        class="fmb-input"
                        wire:model="roundsPerCycle"
                    >
                    <span class="fmb-help">{{ __('settings.pomodoro.rounds_help') }}</span>
                </div>

                <div class="fmb-field">
                    <label>{{ __('settings.pomodoro.auto_start') }}</label>
                    <label class="fmb-check">
                        <input type="checkbox" wire:model="autoStartFocus">
                        <span>{{ __('settings.pomodoro.auto_start_label') }}</span>
                    </label>
                    <span class="fmb-help">{{ __('settings.pomodoro.auto_start_help') }}</span>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section heading="{{ __('settings.appearance.heading') }}" description="{{ __('settings.appearance.description') }}">
            <div class="fmb-field" style="max-width: 360px;">
                <label for="fmb-theme">{{ __('settings.appearance.theme') }}</label>
                <select id="fmb-theme" class="fmb-input" wire:model="theme">
                    <option value="dark">{{ __('settings.appearance.dark') }}</option>
                    <option value="light">{{ __('settings.appearance.light') }}</option>
                </select>
                <span class="fmb-help">{{ __('settings.appearance.help') }}</span>
            </div>
        </x-filament::section>

        <div class="fmb-actions">
            <x-filament::button type="submit">
                {{ __('settings.save') }}
            </x-filament::button>
            <span class="fmb-note">{{ __('settings.reload_help') }}</span>
        </div>
    </form>
</x-filament-panels::page>
