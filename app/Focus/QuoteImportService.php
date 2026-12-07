<?php

namespace App\Focus;

use App\Models\Quote;
use Illuminate\Support\Facades\DB;

final class QuoteImportService
{
    /**
     * @return array{created: int, skipped: int}
     */
    public function import(string $payload): array
    {
        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($payload, &$created, &$skipped): void {
            foreach (preg_split('/\R/u', $payload) ?: [] as $line) {
                $line = trim($line);

                if ($line === '') {
                    continue;
                }

                [$text, $author] = $this->parseLine($line);

                if ($text === '') {
                    continue;
                }

                $quote = Quote::query()->firstOrCreate(
                    ['text' => $text],
                    ['author' => $author, 'is_active' => true, 'weight' => 1],
                );

                if ($quote->wasRecentlyCreated) {
                    $created++;
                } else {
                    $skipped++;
                }
            }
        });

        return ['created' => $created, 'skipped' => $skipped];
    }

    /**
     * @return array{0: string, 1: ?string}
     */
    public function parseLine(string $line): array
    {
        if (str_contains($line, '—') || str_contains($line, '–')) {
            $parts = preg_split('/\s*[—–]\s*/u', $line, 2) ?: [$line];

            return [trim($parts[0]), isset($parts[1]) && trim($parts[1]) !== '' ? trim($parts[1]) : null];
        }

        if (str_contains($line, ' - ')) {
            $parts = explode(' - ', $line, 2);

            return [trim($parts[0]), trim($parts[1]) !== '' ? trim($parts[1]) : null];
        }

        return [$line, null];
    }
}
