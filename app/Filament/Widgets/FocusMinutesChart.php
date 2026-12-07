<?php

namespace App\Filament\Widgets;

use App\Focus\FocusMetrics;
use Filament\Widgets\ChartWidget;

class FocusMinutesChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Minutos de enfoque por día';

    protected ?string $description = 'Últimos 14 días';

    protected function getData(): array
    {
        $series = app(FocusMetrics::class)->focusMinutesByDay(14);

        return [
            'datasets' => [
                [
                    'label' => 'Minutos de enfoque',
                    'data' => $series['minutes'],
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $series['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                ],
            ],
        ];
    }
}
