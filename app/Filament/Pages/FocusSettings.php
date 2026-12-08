<?php

namespace App\Filament\Pages;

use App\Focus\SettingsService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

class FocusSettings extends Page
{
    protected string $view = 'filament.pages.focus-settings';

    protected static ?string $title = null;

    protected static ?string $navigationLabel = null;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 1;

    public int $quoteInterval = 20;

    public string $blockMinutes = '10, 25, 45';

    public bool $soundEnabled = true;

    public int $shortBreakMinutes = 5;

    public int $longBreakMinutes = 15;

    public int $roundsPerCycle = 4;

    public bool $autoStartFocus = false;

    public string $theme = 'dark';

    public string $locale = 'es';

    public function getTitle(): string
    {
        return __('settings.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('settings.nav');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.groups.system');
    }

    public function mount(): void
    {
        $settings = app(SettingsService::class);

        $this->quoteInterval = (int) $settings->get('quotes.interval_minutes');
        $this->blockMinutes = implode(', ', $settings->get('timer.blocks'));
        $this->soundEnabled = (bool) $settings->get('timer.sound');
        $this->shortBreakMinutes = (int) $settings->get('timer.short_break_minutes');
        $this->longBreakMinutes = (int) $settings->get('timer.long_break_minutes');
        $this->roundsPerCycle = (int) $settings->get('timer.rounds_before_long_break');
        $this->autoStartFocus = (bool) $settings->get('timer.auto_start_focus');
        $this->theme = (string) $settings->get('focus.theme');
        $this->locale = (string) $settings->get('app.locale', 'es');
    }

    public function save(): void
    {
        $this->validate([
            'quoteInterval' => ['required', 'integer', 'min:1', 'max:240'],
            'blockMinutes' => ['required', 'string', 'max:60'],
            'soundEnabled' => ['boolean'],
            'shortBreakMinutes' => ['required', 'integer', 'min:1', 'max:60'],
            'longBreakMinutes' => ['required', 'integer', 'min:1', 'max:120'],
            'roundsPerCycle' => ['required', 'integer', 'min:1', 'max:12'],
            'autoStartFocus' => ['boolean'],
            'theme' => ['required', 'in:dark,light'],
            'locale' => ['required', 'in:es,en'],
        ]);

        $blocks = collect(preg_split('/[,\s]+/', $this->blockMinutes) ?: [])
            ->filter(fn (string $value): bool => $value !== '')
            ->map(fn (string $value): int => (int) $value)
            ->filter(fn (int $value): bool => $value >= 1 && $value <= 180)
            ->unique()
            ->sort()
            ->values();

        if ($blocks->isEmpty() || $blocks->count() > 4) {
            throw ValidationException::withMessages([
                'blockMinutes' => __('settings.validation.blocks'),
            ]);
        }

        $this->blockMinutes = $blocks->implode(', ');

        app(SettingsService::class)->put([
            'quotes.interval_minutes' => $this->quoteInterval,
            'timer.blocks' => $blocks->all(),
            'timer.sound' => $this->soundEnabled,
            'timer.short_break_minutes' => $this->shortBreakMinutes,
            'timer.long_break_minutes' => $this->longBreakMinutes,
            'timer.rounds_before_long_break' => $this->roundsPerCycle,
            'timer.auto_start_focus' => $this->autoStartFocus,
            'focus.theme' => $this->theme,
            'app.locale' => $this->locale,
        ]);

        $this->redirect(FocusSettings::getUrl());
    }
}
