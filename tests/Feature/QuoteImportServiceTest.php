<?php

use App\Focus\QuoteImportService;
use App\Models\Quote;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('parsea frase y autor con guion largo, guion corto y sin autor', function () {
    $service = app(QuoteImportService::class);

    expect($service->parseLine('Frase — Autor'))->toBe(['Frase', 'Autor'])
        ->and($service->parseLine('Frase - Autor'))->toBe(['Frase', 'Autor'])
        ->and($service->parseLine('Frase sin autor'))->toBe(['Frase sin autor', null]);
});

it('importa frases y evita duplicados', function () {
    $service = app(QuoteImportService::class);

    $result = $service->import("Frase uno — Autora\nFrase dos\n\nFrase uno — Autora");

    expect($result)->toBe(['created' => 2, 'skipped' => 1])
        ->and(Quote::query()->count())->toBe(2)
        ->and(Quote::query()->where('text', 'Frase uno')->first()->author)->toBe('Autora');
});
