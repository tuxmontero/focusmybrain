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

    protected function getHeading(): ?string
    {
        return __('admin.widgets.progress_heading');
    }

    protected function getStats(): array
    {
        $roadmap = Roadmap::current();

        if ($roadmap === null) {
            return [
                Stat::make(__('admin.widgets.no_roadmap'), '—')
                    ->description(__('admin.widgets.activate_hint'))
                    ->color('warning'),
            ];
        }

        $progress = app(RoadmapTreeService::class)->progress($roadmap);
        $metrics = app(FocusMetrics::class);
        $days7 = $metrics->daysWithProgress($roadmap, 7);
        $days30 = $metrics->daysWithProgress($roadmap, 30);

        return [
            Stat::make(__('admin.widgets.total'), "{$progress->percent()} %")
                ->description(__('admin.widgets.steps', ['done' => $progress->done, 'total' => $progress->total]))
                ->color('success'),
            Stat::make(__('admin.widgets.days7'), __('admin.widgets.of7', ['days' => $days7]))
                ->description(__('admin.widgets.no_streaks'))
                ->color('info'),
            Stat::make(__('admin.widgets.days30'), __('admin.widgets.of30', ['days' => $days30]))
                ->description(__('admin.widgets.count_days'))
                ->color('info'),
            Stat::make(__('admin.widgets.phases'), (string) $roadmap->rootItems()->count())
                ->description($roadmap->title)
                ->color('gray'),
        ];
    }
}
