<?php

use App\Filament\Pages\ItemTree;
use App\Models\Item;
use App\Models\Roadmap;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->roadmap = Roadmap::factory()->active()->create(['title' => 'Ruta']);
    $this->phase = Item::factory()->create([
        'roadmap_id' => $this->roadmap->id,
        'title' => 'Fase',
        'sort' => 0,
    ]);
    $this->step = Item::factory()->create([
        'roadmap_id' => $this->roadmap->id,
        'parent_id' => $this->phase->id,
        'title' => 'Paso',
        'sort' => 0,
    ]);
});

it('edita títulos, fechas y colores desde el editor', function () {
    Livewire::test(ItemTree::class)
        ->call('updateTitle', $this->step->id, 'Paso editado')
        ->call('updateTitle', $this->phase->id, 'Fase editada')
        ->call('setDueDate', $this->phase->id, '2027-01-15')
        ->call('setColor', $this->phase->id, '3');

    expect($this->step->fresh()->title)->toBe('Paso editado')
        ->and($this->phase->fresh()->title)->toBe('Fase editada')
        ->and($this->phase->fresh()->due_date->toDateString())->toBe('2027-01-15')
        ->and($this->phase->fresh()->color)->toBe('3');
});

it('marca en cascada desde el editor', function () {
    Livewire::test(ItemTree::class)->call('toggle', $this->phase->id);

    expect($this->step->fresh()->done_at)->not->toBeNull()
        ->and($this->phase->fresh()->isFullyDone())->toBeTrue();
});

it('añade hermanos, hijos y raíces desde el editor', function () {
    $component = Livewire::test(ItemTree::class)
        ->call('addSibling', $this->step->id, 'Hermano')
        ->call('addChild', $this->step->id)
        ->call('addRoot');

    expect(Item::query()->where('parent_id', $this->phase->id)->count())->toBe(2)
        ->and(Item::query()->whereNull('parent_id')->count())->toBe(2)
        ->and($this->step->fresh()->isLeaf())->toBeFalse();
});

it('mueve, anida y desanida desde el editor', function () {
    $other = Item::factory()->create([
        'roadmap_id' => $this->roadmap->id,
        'parent_id' => $this->phase->id,
        'title' => 'Otro',
        'sort' => 1,
    ]);

    Livewire::test(ItemTree::class)
        ->call('moveItem', $this->step->id, $this->phase->id, 1)
        ->call('outdent', $this->step->id)
        ->call('outdent', $this->step->id);

    expect($this->step->fresh()->parent_id)->toBeNull()
        ->and($other->fresh()->parent_id)->toBe($this->phase->id);
});

it('borra un ítem vacío con Backspace lógico', function () {
    $this->step->update(['title' => '']);

    Livewire::test(ItemTree::class)->call('deleteEmpty', $this->step->id);

    expect(Item::query()->find($this->step->id))->toBeNull();
});
