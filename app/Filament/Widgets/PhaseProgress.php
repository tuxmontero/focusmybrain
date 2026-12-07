<?php

namespace App\Filament\Widgets;

use App\Focus\RoadmapTreeService;
use App\Models\Roadmap;
use Filament\Widgets\Widget;

class PhaseProgress extends Widget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 1;

    protected string $view = 'filament.widgets.phase-progress';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $roadmap = Roadmap::current();
        $phases = collect();
        $currentStep = null;

        if ($roadmap !== null) {
            $service = app(RoadmapTreeService::class);
            $phases = $service->tree($roadmap);
            $currentStep = $service->currentStep($roadmap);
        }

        return [
            'roadmap' => $roadmap,
            'phases' => $phases,
            'currentStep' => $currentStep,
        ];
    }
}
