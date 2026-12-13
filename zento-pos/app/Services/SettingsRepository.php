<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingsRepository
{
    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function all(): array
    {
        return Cache::remember('zento.settings', 300, function () {
            return Setting::query()->pluck('value', 'key')
                ->map(fn ($value) => $this->cast((string) $value))
                ->all();
        });
    }

    public function set(string $key, mixed $value): void
    {
        $stored = is_array($value) ? json_encode($value) : (string) $value;

        Setting::query()->updateOrCreate(['key' => $key], ['value' => $stored]);
        Cache::forget('zento.settings');
    }

    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $stored = is_array($value) ? json_encode($value) : (string) $value;
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $stored]);
        }

        Cache::forget('zento.settings');
    }

    private function cast(string $value): mixed
    {
        $trim = ltrim($value);

        if ($trim !== '' && ($trim[0] === '[' || $trim[0] === '{')) {
            $decoded = json_decode($value, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        return $value;
    }
}
