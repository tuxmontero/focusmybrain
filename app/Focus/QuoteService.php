<?php

namespace App\Focus;

use App\Models\Quote;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

final class QuoteService
{
    private const USED_KEY = 'quotes.used_ids';

    public function next(): ?Quote
    {
        return DB::transaction(function (): ?Quote {
            $quotes = Quote::query()
                ->active()
                ->get(['id', 'weight']);

            if ($quotes->isEmpty()) {
                return null;
            }

            $used = $this->usedIds();
            $remaining = $quotes->reject(
                fn (Quote $quote): bool => in_array($quote->id, $used, true)
            )->values();

            if ($remaining->isEmpty()) {
                $used = [];
                $remaining = $quotes->values();
            }

            $totalWeight = max(1, $remaining->sum(fn (Quote $quote): int => max(1, $quote->weight)));
            $roll = random_int(1, $totalWeight);
            $selected = $remaining->last();

            foreach ($remaining as $quote) {
                $roll -= max(1, $quote->weight);

                if ($roll <= 0) {
                    $selected = $quote;
                    break;
                }
            }

            if ($selected === null) {
                return null;
            }

            $used[] = $selected->id;
            Setting::setValue(self::USED_KEY, json_encode(array_values(array_unique($used))));

            return Quote::query()->find($selected->id);
        });
    }

    /**
     * @return array<int, int>
     */
    private function usedIds(): array
    {
        $used = json_decode((string) Setting::getValue(self::USED_KEY, '[]'), true);

        return is_array($used)
            ? array_values(array_map('intval', $used))
            : [];
    }
}
