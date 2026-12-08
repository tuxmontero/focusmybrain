<?php

namespace App\Filament\Widgets;

use App\Focus\FocusMetrics;
use Filament\Widgets\ChartWidget;

class FocusMinutesChart extends ChartWidget
{
    protected static ?int $sort = 2;

    public function getHeading(): ?string
    {
        return __('admin.widgets.chart_heading');
    }

    public function getDescription(): ?string
    {
        return __('admin.widgets.last14');
    }

    protected function getData(): array
    {
        $series = app(FocusMetrics::class)->focusMinutesByDay(14);

        return [
            'datasets' => [
                [
                    'label' => __('admin.widgets.chart_label'),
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
