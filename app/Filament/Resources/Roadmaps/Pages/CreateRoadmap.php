<?php

namespace App\Filament\Resources\Roadmaps\Pages;

use App\Filament\Resources\Roadmaps\RoadmapResource;
use App\Focus\RoadmapService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateRoadmap extends CreateRecord
{
    protected static string $resource = RoadmapResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(RoadmapService::class)->create($data);
    }
}
