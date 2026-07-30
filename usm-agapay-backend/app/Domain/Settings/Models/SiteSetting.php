<?php

namespace App\Domain\Settings\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = [
        'site_name',
        'tagline',
        'footer_text',
        'logo_light_path',
        'logo_dark_path',
        'favicon_path',
    ];

    public static function getInstance(): self
    {
        return static::firstOrCreate(['id' => 1], [
            'site_name' => 'USM Agapay',
        ]);
    }
}
