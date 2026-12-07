<?php

use App\Focus\FocusMetrics;
use App\Models\FocusSession;
use App\Models\Item;
use App\Models\Roadmap;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('cuenta días con avance sin rachas y minutos por día', function () {
    Carbon\Carbon::setTestNow('2026-12-07 12:00:00');
    $roadmap = Roadmap::factory()->create();

    Item::factory()->create([
        'roadmap_id' => $roadmap->id,
        'done_at' => now()->subDays(1),
    ]);
    Item::factory()->create([
        'roadmap_id' => $roadmap->id,
        'done_at' => now()->subDays(1)->addHour(),
    ]);
    Item::factory()->create([
        'roadmap_id' => $roadmap->id,
        'done_at' => now()->subDays(5),
    ]);

    $session = FocusSession::factory()->create([
        'started_at' => now()->subDay()->setTime(10, 0),
        'minutes_planned' => 25,
    ]);
    $session->update(['ended_at' => $session->started_at->copy()->addMinutes(30)]);

    $metrics = app(FocusMetrics::class);

    expect($metrics->daysWithProgress($roadmap, 7))->toBe(2)
        ->and($metrics->daysWithProgress($roadmap, 30))->toBe(2)
        ->and($metrics->focusMinutesByDay(7)['minutes'][5])->toBe(30)
        ->and(array_sum($metrics->focusMinutesByDay(14)['minutes']))->toBe(30);

    Carbon\Carbon::setTestNow();
});

it('agrupa pasos por día y calcula su intensidad', function () {
    Carbon\Carbon::setTestNow('2026-12-07 12:00:00');

    $roadmap = Roadmap::factory()->create();

    Item::factory()->create(['roadmap_id' => $roadmap->id, 'done_at' => now()->subDay()->setTime(9, 0)]);
    Item::factory()->create(['roadmap_id' => $roadmap->id, 'done_at' => now()->setTime(9, 0)]);
    Item::factory()->create(['roadmap_id' => $roadmap->id, 'done_at' => now()->setTime(10, 0)]);
    Item::factory()->create(['roadmap_id' => $roadmap->id, 'done_at' => now()->setTime(11, 0)]);

    $week = app(FocusMetrics::class)->stepsPerDay($roadmap, 7);

    expect($week['days'])->toHaveCount(7)
        ->and($week['days_with_progress'])->toBe(2)
        ->and($week['days'][5]['count'])->toBe(1)
        ->and($week['days'][5]['level'])->toBe(1)
        ->and($week['days'][6]['count'])->toBe(3)
        ->and($week['days'][6]['level'])->toBe(2)
        ->and($week['days'][6]['is_today'])->toBeTrue()
        ->and(app(FocusMetrics::class)->stepsDoneToday($roadmap))->toBe(3);

    Carbon\Carbon::setTestNow();
});

it('no cuenta los descansos como minutos de enfoque', function () {
    Carbon\Carbon::setTestNow('2026-12-08 12:00:00');

    $focus = FocusSession::factory()->create([
        'type' => 'focus',
        'started_at' => now()->setTime(10, 0),
        'ended_at' => now()->setTime(10, 25),
    ]);
    FocusSession::factory()->create([
        'type' => 'break',
        'started_at' => now()->setTime(10, 25),
        'ended_at' => now()->setTime(10, 30),
    ]);

    expect(app(FocusMetrics::class)->totalFocusMinutes(7))->toBe(25);

    Carbon\Carbon::setTestNow();
});
