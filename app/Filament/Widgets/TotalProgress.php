<?php

namespace App\Filament\Widgets;

use App\Focus\FocusMetrics;
use App\Focus\RoadmapTreeService;
use App\Models\Roadmap;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TotalProgress extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Tu progreso';

    protected function getStats(): array
    {
        $roadmap = Roadmap::current();

        if ($roadmap === null) {
            return [
                Stat::make('Sin roadmap activo', '—')
                    ->description('Activa uno en Roadmap para ver el progreso.')
                    ->color('warning'),
            ];
        }

        $progress = app(RoadmapTreeService::class)->progress($roadmap);
        $metrics = app(FocusMetrics::class);
        $days7 = $metrics->daysWithProgress($roadmap, 7);
        $days30 = $metrics->daysWithProgress($roadmap, 30);

        return [
            Stat::make('Progreso total', "{$progress->percent()} %")
                ->description("{$progress->done} de {$progress->total} pasos")
                ->color('success'),
            Stat::make('Días con avance · 7', "{$days7} de 7")
                ->description('Sin rachas que se rompan')
                ->color('info'),
            Stat::make('Días con avance · 30', "{$days30} de 30")
                ->description('Cuenta días, no perfección')
                ->color('info'),
            Stat::make('Fases', (string) $roadmap->rootItems()->count())
                ->description($roadmap->title)
                ->color('gray'),
        ];
    }
}
