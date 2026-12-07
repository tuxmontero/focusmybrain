<?php

use App\Filament\Pages\RoadmapTransfer;
use App\Filament\Resources\ParkedIdeas\Pages\ListParkedIdeas;
use App\Filament\Resources\Quotes\Pages\ListQuotes;
use App\Filament\Resources\Roadmaps\Pages\ListRoadmaps;
use App\Models\Item;
use App\Models\ParkedIdea;
use App\Models\Quote;
use App\Models\Roadmap;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('activa y duplica roadmaps desde la tabla', function () {
    $first = Roadmap::factory()->active()->create(['title' => 'Primero']);
    $second = Roadmap::factory()->create(['title' => 'Segundo']);

    Livewire::test(ListRoadmaps::class)
        ->callTableAction('activate', $second)
        ->assertHasNoErrors();

    expect($first->fresh()->is_active)->toBeFalse()
        ->and($second->fresh()->is_active)->toBeTrue();

    Livewire::test(ListRoadmaps::class)
        ->callTableAction('duplicate', $second)
        ->assertHasNoErrors();

    expect(Roadmap::query()->where('title', 'Segundo (copia)')->exists())->toBeTrue();
});

it('importa frases desde la acción del listado', function () {
    Livewire::test(ListQuotes::class)
        ->callAction('import', [
            'payload' => "Frase uno — Autora\nFrase dos",
        ])
        ->assertHasNoErrors();

    expect(Quote::query()->count())->toBe(2)
        ->and(Quote::query()->where('text', 'Frase uno')->value('author'))->toBe('Autora');
});

it('mueve una idea a la fase actual desde la tabla', function () {
    $roadmap = Roadmap::factory()->active()->create();
    $phase = Item::factory()->create(['roadmap_id' => $roadmap->id, 'sort' => 0]);
    Item::factory()->create([
        'roadmap_id' => $roadmap->id,
        'parent_id' => $phase->id,
        'sort' => 0,
    ]);
    $idea = ParkedIdea::factory()->create(['text' => 'Idea de prueba']);

    Livewire::test(ListParkedIdeas::class)
        ->callTableAction('move', $idea)
        ->assertHasNoErrors();

    expect($idea->fresh()->resolved_at)->not->toBeNull()
        ->and(Item::query()->where('title', 'Idea de prueba')->exists())->toBeTrue();
});

it('importa un roadmap desde la página de transferencia', function () {
    $payload = json_encode([
        'title' => 'Importado',
        'items' => [
            ['text' => 'Fase', 'children' => [['text' => 'Paso', 'done' => true]]],
        ],
    ], JSON_THROW_ON_ERROR);

    Livewire::test(RoadmapTransfer::class)
        ->set('importJson', $payload)
        ->call('import')
        ->assertHasNoErrors();

    $roadmap = Roadmap::query()->where('title', 'Importado')->first();

    expect($roadmap)->not->toBeNull()
        ->and($roadmap->items()->count())->toBe(2)
        ->and($roadmap->items()->whereNotNull('done_at')->count())->toBe(1);
});

it('descarga el roadmap como JSON desde Filament', function () {
    $roadmap = Roadmap::factory()->active()->create(['title' => 'Ruta exportable']);

    Livewire::test(RoadmapTransfer::class)
        ->call('download')
        ->assertFileDownloaded('focusmybrain-ruta-exportable.json');
});
