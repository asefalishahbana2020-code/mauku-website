<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['value' => 'array'];

    public const CACHE_KEY = 'site.settings';

    /** All settings as key => value, merged over defaults. */
    public static function all_(): array
    {
        // Hanya nilai tersimpan yang di-cache; bawaan dari config selalu ikut (pengaturan baru langsung muncul)
        $stored = Cache::rememberForever(self::CACHE_KEY.'.stored', fn () => static::query()->get()->pluck('value', 'key')->all());

        return array_replace(config('site.defaults'), $stored);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::all_()[$key] ?? $default;
    }

    public static function putMany(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget(self::CACHE_KEY.'.stored');
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY.'.stored'));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY.'.stored'));
    }
}
