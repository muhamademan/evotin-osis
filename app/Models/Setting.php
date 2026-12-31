<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'title' => 'E-Voting Ketua OSIS',
        'school' => 'SMA Nusantara',
        'period' => '2026/2027',
        'is_open' => '0',
        'show_stats' => '1',
    ];

    public static function allValues(): array
    {
        return Cache::rememberForever('settings', fn () => array_merge(
            self::DEFAULTS,
            self::query()->pluck('value', 'key')->all(),
        ));
    }

    public static function get(string $key): ?string
    {
        return self::allValues()[$key] ?? null;
    }

    public static function bool(string $key): bool
    {
        return self::get($key) === '1';
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFAULTS)) {
                continue; // hanya kunci yang dikenal
            }
            self::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }
        Cache::forget('settings');
    }
}
