<?php

use App\Focus\ParkedIdeaService;
use App\Models\Item;
use App\Models\ParkedIdea;
use App\Models\Roadmap;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('mueve una idea a la fase actual y la resuelve', function () {
    $roadmap = Roadmap::factory()->active()->create();
    $phase = Item::factory()->create(['roadmap_id' => $roadmap->id, 'title' => 'Fase actual', 'sort' => 0]);
    Item::factory()->create([
        'roadmap_id' => $roadmap->id,
        'parent_id' => $phase->id,
        'title' => 'Paso actual',
        'sort' => 0,
    ]);
    $idea = ParkedIdea::factory()->create(['text' => 'Idea aparcada']);

    $item = app(ParkedIdeaService::class)->moveToRoadmap($idea);

    expect($item->title)->toBe('Idea aparcada')
        ->and($item->parent_id)->toBe($phase->id)
        ->and($idea->fresh()->resolved_at)->not->toBeNull();
});

it('descarta una idea sin borrarla', function () {
    $idea = ParkedIdea::factory()->create();

    app(ParkedIdeaService::class)->discard($idea);

    expect($idea->fresh()->resolved_at)->not->toBeNull()
        ->and(ParkedIdea::query()->find($idea->id))->not->toBeNull();
});

it('falla si no hay roadmap activo', function () {
    $idea = ParkedIdea::factory()->create();

    expect(fn () => app(ParkedIdeaService::class)->moveToRoadmap($idea))
        ->toThrow(RuntimeException::class);
});
