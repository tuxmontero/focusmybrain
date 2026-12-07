<?php

use App\Filament\Pages\FocusSettings;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('carga los valores por defecto y guarda los ajustes', function () {
    Livewire::test(FocusSettings::class)
        ->assertSet('quoteInterval', 20)
        ->assertSet('blockMinutes', '10, 25, 45')
        ->assertSet('soundEnabled', true)
        ->set('quoteInterval', 30)
        ->set('blockMinutes', '15, 30')
        ->set('soundEnabled', false)
        ->set('theme', 'light')
        ->call('save')
        ->assertHasNoErrors();

    expect((int) Setting::getValue('quotes.interval_minutes'))->toBe(30)
        ->and(Setting::getValue('timer.blocks'))->toBe('[15,30]')
        ->and(Setting::getValue('timer.sound'))->toBe('0')
        ->and(Setting::getValue('focus.theme'))->toBe('light');
});

it('rechaza duraciones de bloque inválidas', function () {
    Livewire::test(FocusSettings::class)
        ->set('blockMinutes', '0, 500')
        ->call('save')
        ->assertHasErrors('blockMinutes');
});
