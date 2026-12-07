<?php

use App\Focus\RoadmapTreeService;
use App\Focus\SettingsService;
use App\Livewire\FocusDashboard;
use App\Models\DashboardLayout;
use App\Models\FocusSession;
use App\Models\Item;
use App\Models\ParkedIdea;
use App\Models\Roadmap;
use App\Models\User;
use Database\Seeders\DemoRoadmapSeeder;
use Database\Seeders\QuoteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->seed(DemoRoadmapSeeder::class);
    $this->seed(QuoteSeeder::class);
    $this->roadmap = Roadmap::query()->first();
    $this->current = app(RoadmapTreeService::class)->currentStep($this->roadmap);
});

it('muestra el paso actual y permite completarlo', function () {
    Livewire::test(FocusDashboard::class)
        ->assertSee('Ahora toca')
        ->assertSee($this->current->title)
        ->call('completeCurrent')
        ->assertHasNoErrors();

    expect($this->current->fresh()->done_at)->not->toBeNull();
});

it('estaciona ideas y divide el paso actual', function () {
    $component = Livewire::test(FocusDashboard::class)
        ->set('parkedIdeaText', 'Mirar una cosa')
        ->call('parkIdea')
        ->call('splitCurrent');

    expect(ParkedIdea::query()->where('text', 'Mirar una cosa')->exists())->toBeTrue()
        ->and($component->get('parkedMessage'))->toBe('Estacionada. Vuelve a lo tuyo.')
        ->and($component->get('splitItemId'))->not->toBeNull()
        ->and($this->current->fresh()->isLeaf())->toBeFalse();

    $component->set('splitTitle', 'Primera parte')->call('saveSplit');

    expect(Item::query()->find($component->get('splitItemId')))->toBeNull()
        ->and(Item::query()->where('title', 'Primera parte')->exists())->toBeTrue();
});

it('arranca el timer del paso actual y lo mantiene en servidor', function () {
    $component = Livewire::test(FocusDashboard::class)
        ->call('startTimer', 25)
        ->assertDispatched('fmb-timer-started');

    $session = FocusSession::query()->first();

    expect($session)->not->toBeNull()
        ->and($session->item_id)->toBe($this->current->id)
        ->and($session->minutes_planned)->toBe(25)
        ->and($component->get('quoteId'))->not->toBeNull();
});

it('alterna la vista completa del árbol', function () {
    Livewire::test(FocusDashboard::class)
        ->assertSet('showFullTree', false)
        ->call('toggleTree')
        ->assertSet('showFullTree', true);
});

it('guarda el layout desde el componente', function () {
    Livewire::test(FocusDashboard::class)
        ->call('startLayoutEdit')
        ->assertSet('editingLayout', true)
        ->call('saveLayout', [
            'orientation' => 'landscape',
            'items' => [
                ['id' => 'now', 'x' => 0, 'y' => 0, 'w' => 8, 'h' => 4],
                ['id' => 'quotes', 'x' => 8, 'y' => 4, 'w' => 4, 'h' => 3],
            ],
            'hidden' => ['week'],
        ])
        ->assertSet('editingLayout', false);

    $layout = DashboardLayout::query()->where('orientation', 'landscape')->first();

    expect($layout)->not->toBeNull()
        ->and($layout->layout['hidden'])->toBe(['week']);
});

it('marca el paso actual al confirmar tiempo cumplido', function () {
    $component = Livewire::test(FocusDashboard::class)
        ->call('startTimer', 10)
        ->call('timerDone');

    $session = FocusSession::query()->latest('id')->first();

    expect($session->completed)->toBeTrue()
        ->and($this->current->fresh()->done_at)->not->toBeNull()
        ->and($component->get('splitItemId'))->toBeNull();
});

it('rota la frase cada intervalo configurado durante un bloque activo', function () {
    Carbon\Carbon::setTestNow('2026-12-07 10:00:00');
    app(SettingsService::class)->put(['quotes.interval_minutes' => 20]);

    $component = Livewire::test(FocusDashboard::class)
        ->call('startTimer', 40);

    $firstQuote = $component->get('quoteId');

    Carbon\Carbon::setTestNow('2026-12-07 10:21:00');
    $component->call('refreshState');

    expect($component->get('quoteId'))->not->toBe($firstQuote);

    Carbon\Carbon::setTestNow();
});

it('marca y desmarca un paso desde el árbol de focus', function () {
    Livewire::test(FocusDashboard::class)
        ->call('toggleItem', $this->current->id)
        ->assertHasNoErrors();

    expect($this->current->fresh()->done_at)->not->toBeNull();

    Livewire::test(FocusDashboard::class)
        ->call('toggleItem', $this->current->id);

    expect($this->current->fresh()->done_at)->toBeNull();
});
