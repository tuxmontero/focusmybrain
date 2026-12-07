<?php

use App\Focus\QuoteService;
use App\Models\Quote;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('no repite frases hasta agotar el ciclo', function () {
    $quotes = Quote::factory()->count(3)->create();
    $service = app(QuoteService::class);

    $ids = [];

    for ($i = 0; $i < 3; $i++) {
        $ids[] = $service->next()?->id;
    }

    expect(array_values(array_unique($ids)))->toHaveCount(3)
        ->and(Setting::getValue('quotes.used_ids'))->not->toBeNull();

    $fourth = $service->next();

    expect($fourth)->not->toBeNull();
});

it('ignora frases inactivas y devuelve null si no hay ninguna', function () {
    Quote::factory()->create(['is_active' => false]);

    expect(app(QuoteService::class)->next())->toBeNull();
});
