<?php

use App\Focus\TimerService;
use App\Models\FocusSession;
use App\Models\Item;
use App\Models\Roadmap;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-07 10:00:00');
    $this->roadmap = Roadmap::factory()->create();
    $this->item = Item::factory()->create(['roadmap_id' => $this->roadmap->id]);
    $this->timer = app(TimerService::class);
});

afterEach(function () {
    Carbon::setTestNow();
});

it('inicia un bloque y calcula el estado desde el servidor', function () {
    $session = $this->timer->start(25, $this->item);
    $state = $this->timer->state();

    expect($session->minutes_planned)->toBe(25)
        ->and($state['mode'])->toBe('running')
        ->and($state['remaining_seconds'])->toBe(1500)
        ->and($state['total_seconds'])->toBe(1500)
        ->and($state['item_id'])->toBe($this->item->id);
});

it('mantiene el tiempo aunque recargues otro cliente', function () {
    $this->timer->start(25, $this->item);
    Carbon::setTestNow('2026-12-07 10:10:00');

    expect($this->timer->state()['remaining_seconds'])->toBe(900);
});

it('extiende el bloque sin perder el inicio', function () {
    $this->timer->start(25, $this->item);
    Carbon::setTestNow('2026-12-07 10:10:00');

    $this->timer->extend(10);
    $state = $this->timer->state();

    expect($state['mode'])->toBe('running')
        ->and($state['minutes_planned'])->toBe(35)
        ->and($state['remaining_seconds'])->toBe(1500);
});

it('pasa a tiempo cumplido y permite 10 minutos más desde cero', function () {
    $this->timer->start(25, $this->item);
    Carbon::setTestNow('2026-12-07 10:30:00');

    expect($this->timer->state()['mode'])->toBe('over');

    $newSession = $this->timer->extend(10);
    $state = $this->timer->state();

    expect($newSession->minutes_planned)->toBe(10)
        ->and($state['mode'])->toBe('running')
        ->and($state['remaining_seconds'])->toBe(600)
        ->and(FocusSession::query()->whereNull('ended_at')->count())->toBe(1);
});

it('marca completado solo cuando el usuario lo confirma', function () {
    $this->timer->start(10, $this->item);
    $session = $this->timer->complete();

    expect($session->completed)->toBeTrue()
        ->and($session->ended_at)->not->toBeNull()
        ->and($this->timer->state()['mode'])->toBe('idle');
});

it('parar cierra el bloque sin completarlo', function () {
    $this->timer->start(10, $this->item);
    $this->timer->stop();

    expect($this->timer->state()['mode'])->toBe('idle')
        ->and(FocusSession::query()->first()->completed)->toBeFalse();
});

it('solo permite un bloque corriendo a la vez', function () {
    $this->timer->start(25, $this->item);
    Carbon::setTestNow('2026-12-07 10:05:00');
    $this->timer->start(10, $this->item);

    expect(FocusSession::query()->whereNull('ended_at')->count())->toBe(1)
        ->and($this->timer->state()['minutes_planned'])->toBe(10);
});
