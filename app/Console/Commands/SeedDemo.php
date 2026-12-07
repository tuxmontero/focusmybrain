<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Database\Seeders\DemoRoadmapSeeder;
use Database\Seeders\QuoteSeeder;
use Illuminate\Console\Command;

class SeedDemo extends Command
{
    protected $signature = 'focus:seed-demo
                            {--force : Siembra aunque el demo ya se haya cargado antes}';

    protected $description = 'Carga el roadmap de ejemplo y las frases originales una sola vez';

    public function handle(): int
    {
        if (! $this->option('force') && Setting::getValue('demo_seeded_at') !== null) {
            $this->components->info('El demo ya se sembró antes; no se vuelve a crear.');

            return self::SUCCESS;
        }

        (new DemoRoadmapSeeder)->run();
        (new QuoteSeeder)->run();

        Setting::setValue('demo_seeded_at', now()->toIso8601String());

        $this->components->info('Roadmap de ejemplo y frases originales sembrados.');

        return self::SUCCESS;
    }
}
