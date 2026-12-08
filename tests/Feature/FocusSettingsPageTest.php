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
        ->assertSet('shortBreakMinutes', 5)
        ->assertSet('longBreakMinutes', 15)
        ->assertSet('roundsPerCycle', 4)
        ->assertSet('autoStartFocus', false)
        ->set('quoteInterval', 30)
        ->set('shortBreakMinutes', 7)
        ->set('longBreakMinutes', 20)
        ->set('roundsPerCycle', 3)
        ->set('autoStartFocus', true)
        ->set('blockMinutes', '15, 30')
        ->set('soundEnabled', false)
        ->set('theme', 'light')
        ->call('save')
        ->assertHasNoErrors();

    expect((int) Setting::getValue('quotes.interval_minutes'))->toBe(30)
        ->and(Setting::getValue('timer.blocks'))->toBe('[15,30]')
        ->and(Setting::getValue('timer.sound'))->toBe('0')
        ->and((int) Setting::getValue('timer.short_break_minutes'))->toBe(7)
        ->and((int) Setting::getValue('timer.long_break_minutes'))->toBe(20)
        ->and((int) Setting::getValue('timer.rounds_before_long_break'))->toBe(3)
        ->and(Setting::getValue('timer.auto_start_focus'))->toBe('1')
        ->and(Setting::getValue('focus.theme'))->toBe('light');
});

it('rechaza duraciones de bloque inválidas', function () {
    Livewire::test(FocusSettings::class)
        ->set('blockMinutes', '0, 500')
        ->call('save')
        ->assertHasErrors('blockMinutes');
});

it('guarda el idioma del sistema', function () {
    Livewire::test(FocusSettings::class)
        ->set('locale', 'en')
        ->call('save')
        ->assertRedirect(FocusSettings::getUrl());

    expect(Setting::getValue('app.locale'))->toBe('en');
});
