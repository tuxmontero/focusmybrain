<?php

namespace App\Filament\Pages;

use App\Focus\RoadmapJsonService;
use App\Models\Roadmap;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use InvalidArgumentException;
use JsonException;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RoadmapTransfer extends Page
{
    protected string $view = 'filament.pages.roadmap-transfer';

    protected static ?string $title = 'Exportar / Importar';

    protected static ?string $navigationLabel = 'Exportar / Importar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 3;

    #[Url(as: 'roadmap')]
    public ?int $roadmapId = null;

    public string $exportJson = '';

    public string $importJson = '';

    public static function getNavigationGroup(): ?string
    {
        return 'Roadmap';
    }

    public function mount(): void
    {
        $this->roadmapId ??= Roadmap::query()->where('is_active', true)->value('id')
            ?? Roadmap::query()->orderBy('id')->value('id');

        $this->loadExport();
    }

    public function updatedRoadmapId(mixed $value): void
    {
        $this->roadmapId = $value === null || $value === '' ? null : (int) $value;
        $this->loadExport();
    }

    public function download(): ?StreamedResponse
    {
        $roadmap = $this->roadmap();

        if ($roadmap === null) {
            Notification::make()->title('Selecciona un roadmap')->warning()->send();

            return null;
        }

        $json = app(RoadmapJsonService::class)->exportJson($roadmap);
        $filename = 'focusmybrain-'.Str::slug($roadmap->title).'.json';

        return response()->streamDownload(
            function () use ($json): void {
                echo $json;
            },
            $filename,
            ['Content-Type' => 'application/json; charset=UTF-8'],
        );
    }

    public function import(): void
    {
        $this->validate([
            'importJson' => ['required', 'string'],
        ]);

        try {
            $payload = json_decode($this->importJson, true, 512, JSON_THROW_ON_ERROR);

            if (! is_array($payload)) {
                throw new InvalidArgumentException('El JSON debe ser un objeto.');
            }

            $roadmap = app(RoadmapJsonService::class)->import($payload);

            Notification::make()
                ->title('Roadmap importado')
                ->body("Se ha creado «{$roadmap->title}» como roadmap nuevo.")
                ->success()
                ->send();

            $this->redirect(ItemTree::getUrl(['roadmap' => $roadmap->id]));
        } catch (JsonException) {
            Notification::make()
                ->title('JSON no válido')
                ->body('Revisa la sintaxis y vuelve a intentarlo.')
                ->danger()
                ->send();
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title('No se pudo importar')
                ->body($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'roadmaps' => Roadmap::query()->orderBy('title')->get(),
            'roadmap' => $this->roadmap(),
        ];
    }

    private function roadmap(): ?Roadmap
    {
        return $this->roadmapId === null
            ? null
            : Roadmap::query()->find($this->roadmapId);
    }

    private function loadExport(): void
    {
        $roadmap = $this->roadmap();

        $this->exportJson = $roadmap === null
            ? ''
            : app(RoadmapJsonService::class)->exportJson($roadmap);
    }
}
