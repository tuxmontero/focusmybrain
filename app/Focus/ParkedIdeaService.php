<?php

namespace App\Focus;

use App\Models\Item;
use App\Models\ParkedIdea;
use App\Models\Roadmap;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class ParkedIdeaService
{
    public function __construct(
        private readonly RoadmapTreeService $tree,
    ) {
        //
    }

    public function moveToRoadmap(ParkedIdea $idea): Item
    {
        return DB::transaction(function () use ($idea): Item {
            $roadmap = Roadmap::current();

            if ($roadmap === null) {
                throw new RuntimeException('No hay un roadmap activo. Activa uno en Roadmap.');
            }

            $current = $this->tree->currentStep($roadmap);

            if ($current !== null) {
                $phase = $current->path()->first() ?? $current;
                $item = $this->tree->addChild($phase, ['title' => $idea->text]);
            } else {
                $lastPhase = $this->tree->tree($roadmap)->last();
                $item = $lastPhase !== null
                    ? $this->tree->addChild($lastPhase, ['title' => $idea->text])
                    : $this->tree->addRoot($roadmap, ['title' => $idea->text]);
            }

            $idea->update(['resolved_at' => now()]);

            return $item;
        });
    }

    public function discard(ParkedIdea $idea): void
    {
        DB::transaction(function () use ($idea): void {
            $idea->update(['resolved_at' => now()]);
        });
    }
}
