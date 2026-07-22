<?php

namespace App\Domain\Settings\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();

        return $setting?->value ?? $default;
    }

    public static function set(string $key, mixed $value): static
    {
        return static::updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value],
        );
    }

    public static function getAsInt(string $key, int $default = 0): int
    {
        return (int) static::get($key, $default);
    }

    public static function getAsFloat(string $key, float $default = 0.0): float
    {
        return (float) static::get($key, $default);
    }
}
