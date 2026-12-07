<?php

use App\Focus\DashboardLayoutService;
use App\Models\DashboardLayout;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('ofrece layouts por defecto para ambas orientaciones', function () {
    $layouts = app(DashboardLayoutService::class)->layouts();

    expect($layouts)->toHaveKeys(['landscape', 'portrait'])
        ->and($layouts['landscape']['items'])->toHaveCount(7)
        ->and($layouts['portrait']['items'])->toHaveCount(7)
        ->and($layouts['landscape']['hidden'])->toBe([])
        ->and($layouts['portrait']['hidden'])->toBe([]);
});

it('guarda el layout de una orientación con widgets ocultos', function () {
    $service = app(DashboardLayoutService::class);
    $service->save('portrait', [
        ['id' => 'now', 'x' => 0, 'y' => 0, 'w' => 99, 'h' => 4],
        ['id' => 'progress', 'x' => 8, 'y' => 2, 'w' => 4, 'h' => 3],
        ['id' => 'inventado', 'x' => 0, 'y' => 0, 'w' => 1, 'h' => 1],
    ], ['week', 'clock', 'inventado']);

    $layout = DashboardLayout::query()->where('orientation', 'portrait')->first();
    $layouts = $service->layouts();

    expect($layout)->not->toBeNull()
        ->and($layouts['portrait']['items'])->toHaveCount(2)
        ->and($layouts['portrait']['items'][0]['w'])->toBe(12)
        ->and($layouts['portrait']['items'][0]['x'])->toBe(0)
        ->and($layouts['portrait']['hidden'])->toBe(['week', 'clock'])
        ->and($layouts['landscape']['items'])->toHaveCount(7);
});
