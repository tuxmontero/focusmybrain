<?php

namespace App\Filament\Pages;

use App\Focus\SettingsService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

class FocusSettings extends Page
{
    protected string $view = 'filament.pages.focus-settings';

    protected static ?string $title = 'Ajustes';

    protected static ?string $navigationLabel = 'Ajustes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 1;

    public int $quoteInterval = 20;

    public string $blockMinutes = '10, 25, 45';

    public bool $soundEnabled = true;

    public string $theme = 'dark';

    public static function getNavigationGroup(): ?string
    {
        return 'Sistema';
    }

    public function mount(): void
    {
        $settings = app(SettingsService::class);

        $this->quoteInterval = (int) $settings->get('quotes.interval_minutes');
        $this->blockMinutes = implode(', ', $settings->get('timer.blocks'));
        $this->soundEnabled = (bool) $settings->get('timer.sound');
        $this->theme = (string) $settings->get('focus.theme');
    }

    public function save(): void
    {
        $this->validate([
            'quoteInterval' => ['required', 'integer', 'min:1', 'max:240'],
            'blockMinutes' => ['required', 'string', 'max:60'],
            'soundEnabled' => ['boolean'],
            'theme' => ['required', 'in:dark,light'],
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
                'blockMinutes' => 'Indica de 1 a 4 duraciones entre 1 y 180 minutos, separadas por comas.',
            ]);
        }

        $this->blockMinutes = $blocks->implode(', ');

        app(SettingsService::class)->put([
            'quotes.interval_minutes' => $this->quoteInterval,
            'timer.blocks' => $blocks->all(),
            'timer.sound' => $this->soundEnabled,
            'focus.theme' => $this->theme,
        ]);

        Notification::make()
            ->title('Ajustes guardados')
            ->success()
            ->send();
    }
}
