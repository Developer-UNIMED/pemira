<?php

namespace App\Repositories\Eloquent;

use App\Models\AppSetting;
use App\Repositories\Contracts\SettingRepositoryInterface;

class EloquentSettingRepository implements SettingRepositoryInterface
{
    public function getMany(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        /** @var array<string, ?string> $rows */
        $rows = AppSetting::query()
            ->whereIn('key', $keys)
            ->pluck('value', 'key')
            ->all();

        $result = [];
        foreach ($keys as $key) {
            $result[$key] = array_key_exists($key, $rows) ? ($rows[$key] !== null ? (string) $rows[$key] : null) : null;
        }

        return $result;
    }

    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            AppSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }
    }
}
