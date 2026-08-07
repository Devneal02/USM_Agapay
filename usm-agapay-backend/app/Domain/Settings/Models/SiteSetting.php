<?php

namespace App\Domain\Settings\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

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

    public const DEFAULT_TAGLINE = 'University Ticketing System';

    public const DEFAULT_FOOTER_TEXT = '© 2026 University of Southern Mindanao';

    public static function getInstance(): self
    {
        $settings = static::query()->first();

        if (! $settings) {
            $settings = static::query()->create([
                'site_name' => 'USM Agapay',
                'tagline' => self::DEFAULT_TAGLINE,
                'footer_text' => self::DEFAULT_FOOTER_TEXT,
            ]);
        }

        if (blank($settings->site_name)) {
            $settings->site_name = 'USM Agapay';
        }
        if (blank($settings->tagline)) {
            $settings->tagline = self::DEFAULT_TAGLINE;
        }
        if (blank($settings->footer_text)) {
            $settings->footer_text = self::DEFAULT_FOOTER_TEXT;
        }

        foreach (['logo_light', 'logo_dark', 'favicon'] as $field) {
            if (blank($settings->{$field . '_path'}) && Storage::disk('public')->exists('site/' . $field . '.png')) {
                $settings->{$field . '_path'} = 'site/' . $field . '.png';
            }
        }

        if ($settings->isDirty()) {
            $settings->save();
        }

        return $settings;
    }
}
