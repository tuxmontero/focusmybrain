<?php

use App\Models\Roadmap;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->roadmap = Roadmap::factory()->active()->create(['title' => 'Ruta']);
});

it('carga el dashboard y todas las páginas del panel', function () {
    $urls = [
        '/admin',
        '/admin/roadmaps',
        '/admin/roadmaps/create',
        '/admin/quotes',
        '/admin/quotes/create',
        '/admin/parked-ideas',
        '/admin/parked-ideas/create',
        '/admin/focus-settings',
        '/admin/roadmap-transfer',
        '/admin/item-tree?roadmap='.$this->roadmap->id,
    ];

    foreach ($urls as $url) {
        $this->get($url)->assertOk();
    }

});
