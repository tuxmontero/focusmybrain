<?php

use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('redirige a los invitados del panel al login', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('muestra la pantalla de login de Filament', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('focusmybrain');
});

it('permite entrar al panel a un usuario autenticado', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/admin')->assertOk();
});

it('redirige la raíz a focus', function () {
    $this->get('/')->assertRedirect('/focus');
});

it('redirige a los invitados de focus al login de Filament', function () {
    $this->get('/focus')->assertRedirect('/admin/login');
});

it('permite ver focus a un usuario autenticado', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/focus')->assertOk();
});

it('autentica con email y contraseña desde el formulario de Filament', function () {
    $user = User::factory()->create(['password' => 'clave-segura-123']);

    Livewire::test(Login::class)
        ->fillForm([
            'email' => $user->email,
            'password' => 'clave-segura-123',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($user);
});
