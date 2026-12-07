<?php

use App\Focus\RoadmapJsonService;
use App\Models\ParkedIdea;
use App\Models\Roadmap;
use Database\Seeders\DemoRoadmapSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('exporta e importa el roadmap conservando árbol, estado y fechas', function () {
    $this->seed(DemoRoadmapSeeder::class);

    $original = Roadmap::query()->first();
    $service = app(RoadmapJsonService::class);
    $json = $service->exportJson($original);
    $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

    expect($payload['title'])->toBe('Mi ruta SRE 2027')
        ->and($payload['items'])->toHaveCount(5)
        ->and($json)->toContain('doneAt');

    $copy = $service->import($payload);

    expect($copy->title)->toBe('Mi ruta SRE 2027')
        ->and($copy->items()->count())->toBe($original->items()->count())
        ->and($copy->rootItems()->count())->toBe(5)
        ->and($copy->items()->whereNotNull('done_at')->count())->toBe(7)
        ->and($copy->is_active)->toBeFalse();
});

it('importa el formato del demo y las ideas estacionadas', function () {
    $payload = [
        'title' => 'Demo importado',
        'items' => [
            [
                'text' => 'Fase',
                'c' => 2,
                'due' => '2027-02-01',
                'children' => [
                    ['text' => 'Hecha', 'done' => true, 'doneAt' => now()->getTimestampMs()],
                    ['text' => 'Pendiente', 'done' => false],
                ],
            ],
        ],
        'parking' => [
            ['text' => 'Idea importada', 'at' => now()->getTimestampMs()],
        ],
    ];

    $roadmap = app(RoadmapJsonService::class)->import($payload);

    $phase = $roadmap->rootItems()->first();

    expect($roadmap->title)->toBe('Demo importado')
        ->and($phase->color)->toBe('2')
        ->and($phase->due_date->toDateString())->toBe('2027-02-01')
        ->and($phase->children()->count())->toBe(2)
        ->and($phase->children()->whereNotNull('done_at')->count())->toBe(1)
        ->and($phase->fresh()->isPartiallyDone())->toBeTrue()
        ->and(ParkedIdea::query()->where('text', 'Idea importada')->exists())->toBeTrue();
});

it('rechaza payloads sin título o sin items', function () {
    $service = app(RoadmapJsonService::class);

    expect(fn () => $service->import(['items' => []]))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $service->import(['title' => 'Sin items']))->toThrow(InvalidArgumentException::class);
});
