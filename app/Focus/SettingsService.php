<?php

namespace App\Focus;

use App\Models\Setting;

final class SettingsService
{
    /**
     * @var array<string, mixed>
     */
    public const DEFAULTS = [
        'app.locale' => 'es',
        'quotes.interval_minutes' => 20,
        'timer.blocks' => [10, 25, 45],
        'timer.sound' => true,
        'timer.short_break_minutes' => 5,
        'timer.long_break_minutes' => 15,
        'timer.rounds_before_long_break' => 4,
        'timer.auto_start_focus' => false,
        'focus.theme' => 'dark',
    ];

    public function get(string $key, mixed $default = null): mixed
    {
        $fallback = $default ?? self::DEFAULTS[$key] ?? null;
        $raw = Setting::getValue($key);

        if ($raw === null) {
            return $fallback;
        }

        if (is_array($fallback)) {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : $fallback;
        }

        if (is_bool($fallback)) {
            return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
        }

        if (is_int($fallback)) {
            return (int) $raw;
        }

        return $raw;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $values = [];

        foreach (array_keys(self::DEFAULTS) as $key) {
            $values[$key] = $this->get($key);
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function put(array $values): void
    {
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $value = json_encode(array_values($value), JSON_UNESCAPED_UNICODE);
            } elseif (is_bool($value)) {
                $value = $value ? '1' : '0';
            } elseif ($value !== null) {
                $value = (string) $value;
            }

            Setting::setValue($key, $value);
        }
    }
}
