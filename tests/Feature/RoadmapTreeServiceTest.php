<?php

use App\Focus\RoadmapService;
use App\Focus\RoadmapTreeService;
use App\Models\Item;
use App\Models\Roadmap;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->service = app(RoadmapTreeService::class);
    $this->roadmapService = app(RoadmapService::class);
    $this->roadmap = Roadmap::factory()->create(['title' => 'Ruta de prueba']);
});

function fmbItem(
    Roadmap $roadmap,
    string $title,
    ?Item $parent = null,
    int $sort = 0,
    ?DateTimeInterface $doneAt = null,
): Item {
    return Item::factory()->create([
        'roadmap_id' => $roadmap->id,
        'parent_id' => $parent?->id,
        'title' => $title,
        'sort' => $sort,
        'done_at' => $doneAt,
    ]);
}

it('marca todos los descendientes cuando se marca un padre', function () {
    $phase = fmbItem($this->roadmap, 'Fase', sort: 0);
    $group = fmbItem($this->roadmap, 'Grupo', $phase, 0);
    $leafA = fmbItem($this->roadmap, 'Hoja A', $group, 0);
    $leafB = fmbItem($this->roadmap, 'Hoja B', $phase, 1);

    $this->service->toggle($phase);

    expect($leafA->fresh()->done_at)->not->toBeNull()
        ->and($leafB->fresh()->done_at)->not->toBeNull()
        ->and($group->fresh()->done_at)->toBeNull()
        ->and($phase->fresh()->done_at)->toBeNull()
        ->and($phase->fresh()->isFullyDone())->toBeTrue();
});

it('desmarca todos los descendientes cuando se desmarca un padre', function () {
    $phase = fmbItem($this->roadmap, 'Fase');
    $leafA = fmbItem($this->roadmap, 'Hoja A', $phase, 0, now());
    $leafB = fmbItem($this->roadmap, 'Hoja B', $phase, 1, now());

    $this->service->toggle($phase->fresh());

    expect($leafA->fresh()->done_at)->toBeNull()
        ->and($leafB->fresh()->done_at)->toBeNull()
        ->and($phase->fresh()->isFullyDone())->toBeFalse();
});

it('deriva el estado parcial y completo del padre sin guardarlo', function () {
    $phase = fmbItem($this->roadmap, 'Fase');
    $leafA = fmbItem($this->roadmap, 'Hoja A', $phase, 0);
    $leafB = fmbItem($this->roadmap, 'Hoja B', $phase, 1);

    $this->service->setDone($leafA, true);

    expect($phase->fresh()->isPartiallyDone())->toBeTrue()
        ->and($phase->fresh()->isFullyDone())->toBeFalse()
        ->and($phase->fresh()->done_at)->toBeNull();

    $this->service->setDone($leafB, true);

    expect($phase->fresh()->isFullyDone())->toBeTrue()
        ->and($phase->fresh()->isPartiallyDone())->toBeFalse()
        ->and($phase->fresh()->done_at)->toBeNull();
});

it('calcula el porcentaje solo con hojas, por fase y total', function () {
    $phaseOne = fmbItem($this->roadmap, 'Fase 1');
    $group = fmbItem($this->roadmap, 'Grupo', $phaseOne, 0);
    fmbItem($this->roadmap, 'Hoja 1', $group, 0, now());
    fmbItem($this->roadmap, 'Hoja 2', $group, 1);
    fmbItem($this->roadmap, 'Hoja 3', $phaseOne, 1);

    $phaseTwo = fmbItem($this->roadmap, 'Fase 2');
    fmbItem($this->roadmap, 'Hoja 4', $phaseTwo, 0);

    $phaseProgress = $phaseOne->fresh()->progress();

    expect($phaseProgress->done)->toBe(1)
        ->and($phaseProgress->total)->toBe(3)
        ->and($phaseProgress->percent())->toBe(33)
        ->and($this->service->progress($this->roadmap)->percent())->toBe(25);
});

it('encuentra el primer paso incompleto en orden DFS por sort', function () {
    $phaseTwo = fmbItem($this->roadmap, 'Fase 2', sort: 1);
    $phaseOne = fmbItem($this->roadmap, 'Fase 1', sort: 0);

    fmbItem($this->roadmap, 'Fase 1 completa', $phaseOne, 0, now());

    $first = fmbItem($this->roadmap, 'Grupo', $phaseTwo, 0);
    fmbItem($this->roadmap, 'A', $first, 0, now());
    $expected = fmbItem($this->roadmap, 'B', $first, 1);
    fmbItem($this->roadmap, 'Después', $phaseTwo, 1);

    expect($this->service->currentStep($this->roadmap)?->id)->toBe($expected->id)
        ->and($this->service->nextStep($this->roadmap)?->title)->toBe('Después');
});

it('ignora las fases completas al buscar el paso actual', function () {
    $donePhase = fmbItem($this->roadmap, 'Hecha', sort: 0);
    fmbItem($this->roadmap, 'Hecha 1', $donePhase, 0, now());
    fmbItem($this->roadmap, 'Hecha 2', $donePhase, 1, now());

    $pendingPhase = fmbItem($this->roadmap, 'Pendiente', sort: 1);
    $expected = fmbItem($this->roadmap, 'Primera pendiente', $pendingPhase, 0);

    expect($this->service->currentStep($this->roadmap)?->id)->toBe($expected->id);
});

it('divide una hoja, limpia done_at y devuelve el nuevo hijo', function () {
    $leaf = fmbItem($this->roadmap, 'Paso grande', doneAt: now());

    $child = $this->service->split($leaf, 'Primera parte');

    expect($leaf->fresh()->done_at)->toBeNull()
        ->and($leaf->fresh()->isLeaf())->toBeFalse()
        ->and($child->parent_id)->toBe($leaf->id)
        ->and($child->roadmap_id)->toBe($this->roadmap->id)
        ->and($child->title)->toBe('Primera parte')
        ->and($this->service->currentStep($this->roadmap)?->id)->toBe($child->id);
});

it('rechaza dividir un ítem que ya es padre', function () {
    $parent = fmbItem($this->roadmap, 'Padre');
    fmbItem($this->roadmap, 'Hijo', $parent);

    expect(fn () => $this->service->split($parent))
        ->toThrow(InvalidArgumentException::class);
});

it('mueve un ítem de padre y reordena hermanos sin perder el orden', function () {
    $phaseOne = fmbItem($this->roadmap, 'Fase 1', sort: 0);
    $phaseTwo = fmbItem($this->roadmap, 'Fase 2', sort: 1);
    $child = fmbItem($this->roadmap, 'Mover', $phaseOne, 0);
    $other = fmbItem($this->roadmap, 'Queda', $phaseOne, 1, now());

    $this->service->move($child, $phaseTwo, 0);

    expect($child->fresh()->parent_id)->toBe($phaseTwo->id)
        ->and($child->fresh()->sort)->toBe(0)
        ->and($other->fresh()->sort)->toBe(0)
        ->and($this->service->currentStep($this->roadmap)?->id)->toBe($child->id);
});

it('impide mover un ítem dentro de su propio subárbol', function () {
    $parent = fmbItem($this->roadmap, 'Padre');
    $child = fmbItem($this->roadmap, 'Hijo', $parent);

    expect(fn () => $this->service->move($parent, $child))
        ->toThrow(InvalidArgumentException::class);
});

it('solo permite un roadmap activo y lo cambia de forma transaccional', function () {
    $first = Roadmap::factory()->active()->create(['title' => 'Activo']);
    $second = Roadmap::factory()->create(['title' => 'Nuevo']);

    $this->roadmapService->activate($second);

    expect($first->fresh()->is_active)->toBeFalse()
        ->and($second->fresh()->is_active)->toBeTrue()
        ->and(Roadmap::query()->where('is_active', true)->count())->toBe(1);
});

it('impone un único roadmap activo a nivel de SQLite', function () {
    $first = Roadmap::factory()->active()->create();
    $second = Roadmap::factory()->create();

    expect(fn () => DB::table('roadmaps')->where('id', $second->id)->update(['is_active' => 1]))
        ->toThrow(QueryException::class);
});

it('duplica un roadmap con todo su árbol', function () {
    $phase = fmbItem($this->roadmap, 'Fase');
    $group = fmbItem($this->roadmap, 'Grupo', $phase, 0);
    fmbItem($this->roadmap, 'Hoja', $group, 0, now());

    $copy = $this->roadmapService->duplicate($this->roadmap);

    $copyPhase = $copy->rootItems()->first();
    $copyGroup = $copyPhase->children()->first();

    expect($copy->title)->toBe('Ruta de prueba (copia)')
        ->and($copy->is_active)->toBeFalse()
        ->and($copy->items()->count())->toBe(3)
        ->and($copyPhase->title)->toBe('Fase')
        ->and($copyGroup->parent_id)->toBe($copyPhase->id)
        ->and($copyGroup->children()->first()->done_at)->not->toBeNull();
});
