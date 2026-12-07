<?php

use App\Models\Quote;
use App\Models\Roadmap;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('siembra el roadmap del demo y las frases originales sin autor', function () {
    $this->seed(DatabaseSeeder::class);

    $roadmap = Roadmap::query()->where('title', 'Mi ruta SRE 2027')->first();

    expect($roadmap)->not->toBeNull()
        ->and($roadmap->is_active)->toBeTrue()
        ->and($roadmap->items()->count())->toBe(28)
        ->and(Quote::query()->count())->toBe(10)
        ->and(Quote::query()->whereNotNull('author')->count())->toBe(0);
});

it('es idempotente al ejecutar los seeders dos veces', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Roadmap::query()->count())->toBe(1)
        ->and(Quote::query()->count())->toBe(10);
});

it('siembra el demo una sola vez mediante el comando de consola', function () {
    $this->artisan('focus:seed-demo')->assertSuccessful();

    $items = Roadmap::query()->first()->items()->count();

    $this->artisan('focus:seed-demo')->assertSuccessful();

    expect(Roadmap::query()->count())->toBe(1)
        ->and(Roadmap::query()->first()->items()->count())->toBe($items)
        ->and(Quote::query()->count())->toBe(10);
});
