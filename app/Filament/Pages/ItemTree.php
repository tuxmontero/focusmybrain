<?php

namespace App\Filament\Pages;

use App\Focus\Palette;
use App\Focus\RoadmapTreeService;
use App\Models\Item;
use App\Models\Roadmap;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;
use Livewire\Attributes\Url;

class ItemTree extends Page
{
    protected string $view = 'filament.pages.item-tree';

    protected static ?string $title = null;

    protected static ?string $navigationLabel = null;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?int $navigationSort = 2;

    #[Url(as: 'roadmap')]
    public ?int $roadmapId = null;

    public function mount(): void
    {
        if ($this->roadmapId !== null) {
            $this->roadmapId = Roadmap::query()->whereKey($this->roadmapId)->value('id');
        }

        $this->roadmapId ??= Roadmap::query()->where('is_active', true)->value('id')
            ?? Roadmap::query()->orderBy('id')->value('id');
    }

    public function getTitle(): string
    {
        return __('admin.tree.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.tree.nav');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.groups.roadmap');
    }

    public function updatedRoadmapId(mixed $value): void
    {
        $this->roadmapId = $value === null || $value === ''
            ? null
            : (int) $value;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openFocus')
                ->label(__('admin.tree.open_focus'))
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->url(url('/focus'))
                ->openUrlInNewTab(),
            Action::make('addPhase')
                ->label(__('admin.tree.add_phase'))
                ->icon(Heroicon::OutlinedPlus)
                ->action(function (): void {
                    $this->addRoot();
                }),
        ];
    }

    public function toggle(int $itemId): void
    {
        $item = $this->findItem($itemId);

        if ($item === null) {
            return;
        }

        $this->run(fn () => app(RoadmapTreeService::class)->toggle($item));

        if ($item->fresh()?->isFullyDone()) {
            Notification::make()
                ->title(__('admin.tree.completed'))
                ->success()
                ->send();
        }
    }

    public function updateTitle(int $itemId, string $title): void
    {
        $item = $this->findItem($itemId);

        if ($item === null) {
            return;
        }

        $this->run(fn () => app(RoadmapTreeService::class)->update($item, ['title' => trim($title)]));
    }

    public function setDueDate(int $itemId, ?string $value): void
    {
        $item = $this->findItem($itemId);

        if ($item === null) {
            return;
        }

        $value = $value === null || trim($value) === '' ? null : trim($value);

        if ($value !== null && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            Notification::make()->title(__('admin.tree.invalid_date'))->warning()->send();

            return;
        }

        $this->run(fn () => app(RoadmapTreeService::class)->update($item, ['due_date' => $value]));
    }

    public function setColor(int $itemId, ?string $value): void
    {
        $item = $this->findItem($itemId);

        if ($item === null) {
            return;
        }

        $this->run(fn () => app(RoadmapTreeService::class)->update($item, [
            'color' => Palette::normalize($value),
        ]));
    }

    public function addSibling(int $itemId, string $title = ''): void
    {
        $item = $this->findItem($itemId);

        if ($item === null) {
            return;
        }

        $sibling = null;

        $this->run(function () use ($item, $title, &$sibling): void {
            $service = app(RoadmapTreeService::class);
            $service->update($item, ['title' => trim($title)]);
            $sibling = $service->addSibling($item);
        });

        if ($sibling !== null) {
            $this->focus($sibling->id);
        }
    }

    public function addChild(int $itemId): void
    {
        $item = $this->findItem($itemId);

        if ($item === null) {
            return;
        }

        $child = null;

        $this->run(function () use ($item, &$child): void {
            $child = app(RoadmapTreeService::class)->addChild($item);
        });

        if ($child !== null) {
            $this->focus($child->id);
        }
    }

    public function addRoot(): void
    {
        $roadmap = $this->roadmap();

        if ($roadmap === null) {
            return;
        }

        $item = null;

        $this->run(function () use ($roadmap, &$item): void {
            $item = app(RoadmapTreeService::class)->addRoot($roadmap, ['color' => '1']);
        });

        if ($item !== null) {
            $this->focus($item->id);
        }
    }

    public function indent(int $itemId, string $title = ''): void
    {
        $item = $this->findItem($itemId);

        if ($item === null) {
            return;
        }

        $this->run(function () use ($item, $title): void {
            $service = app(RoadmapTreeService::class);
            $service->update($item, ['title' => trim($title)]);
            $service->indent($item);
        });

        $this->focus($item->id);
    }

    public function outdent(int $itemId, string $title = ''): void
    {
        $item = $this->findItem($itemId);

        if ($item === null) {
            return;
        }

        $this->run(function () use ($item, $title): void {
            $service = app(RoadmapTreeService::class);
            $service->update($item, ['title' => trim($title)]);
            $service->outdent($item);
        });

        $this->focus($item->id);
    }

    public function moveItem(int $itemId, ?int $parentId, int $position): void
    {
        $item = $this->findItem($itemId);

        if ($item === null) {
            return;
        }

        $parent = $parentId === null ? null : $this->findItem($parentId);

        if ($parentId !== null && $parent === null) {
            return;
        }

        $this->run(fn () => app(RoadmapTreeService::class)->move($item, $parent, $position));
    }

    public function deleteEmpty(int $itemId): void
    {
        $item = $this->findItem($itemId);

        if ($item === null || ! $item->isLeaf() || trim($item->title) !== '') {
            return;
        }

        $this->removeItem($item);
    }

    public function deleteItem(int $itemId): void
    {
        $item = $this->findItem($itemId);

        if ($item === null) {
            return;
        }

        $this->removeItem($item);
    }

    public function selectRoadmap(int $roadmapId): void
    {
        $this->roadmapId = Roadmap::query()->whereKey($roadmapId)->value('id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $roadmaps = Roadmap::query()->orderBy('title')->get();
        $roadmap = $this->roadmap();
        $tree = collect();
        $progress = null;
        $currentStep = null;
        $currentStepId = null;

        if ($roadmap !== null) {
            $service = app(RoadmapTreeService::class);
            $tree = $service->tree($roadmap);
            $progress = $service->progress($roadmap);
            $currentStep = $service->currentStep($roadmap);
            $currentStepId = $currentStep?->id;
        }

        return [
            'roadmaps' => $roadmaps,
            'roadmap' => $roadmap,
            'tree' => $tree,
            'progress' => $progress,
            'currentStepId' => $currentStepId,
            'currentStep' => $currentStep,
        ];
    }

    private function roadmap(): ?Roadmap
    {
        if ($this->roadmapId !== null) {
            return Roadmap::query()->find($this->roadmapId);
        }

        return Roadmap::query()->where('is_active', true)->first();
    }

    private function findItem(int $itemId): ?Item
    {
        $roadmap = $this->roadmap();

        if ($roadmap === null) {
            return null;
        }

        return Item::query()
            ->where('roadmap_id', $roadmap->id)
            ->whereKey($itemId)
            ->first();
    }

    private function focus(int $itemId): void
    {
        $this->dispatch('fmb-focus', id: $itemId);
        $this->dispatch('fmb-tree-updated');
    }

    private function run(callable $callback): void
    {
        try {
            $callback();
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title(__('admin.tree.action_not_allowed'))
                ->body($exception->getMessage())
                ->warning()
                ->send();
        }

        $this->dispatch('fmb-tree-updated');
    }

    private function removeItem(Item $item): void
    {
        $previous = Item::query()
            ->where('roadmap_id', $item->roadmap_id)
            ->where('parent_id', $item->parent_id)
            ->where('sort', '<', $item->sort)
            ->orderByDesc('sort')
            ->first();

        $focusId = $previous?->id ?? $item->parent_id;

        $this->run(fn () => app(RoadmapTreeService::class)->delete($item));

        if ($focusId !== null) {
            $this->focus($focusId);
        }
    }
}
