<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('aplica inglés y español a toda la interfaz', function () {
    Setting::setValue('app.locale', 'en');

    $this->get('/admin/login')
        ->assertSee('Sign in')
        ->assertSee('Email address');

    $this->actingAs(User::factory()->create())
        ->get('/focus')
        ->assertSee('Edit layout')
        ->assertSee('Activate a roadmap to start.');

    Setting::setValue('app.locale', 'es');

    $this->get('/focus')
        ->assertSee('Editar diseño')
        ->assertSee('Activa un roadmap para empezar.');
});
