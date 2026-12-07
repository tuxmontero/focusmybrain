<?php

use App\Focus\FocusMetrics;
use App\Models\FocusSession;
use App\Models\Item;
use App\Models\Roadmap;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('cuenta días con avance sin rachas y minutos por día', function () {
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
});
