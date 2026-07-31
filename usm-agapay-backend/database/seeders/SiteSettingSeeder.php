<?php

namespace Database\Seeders;

use App\Domain\Settings\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = SiteSetting::getInstance();

        $updates = [
            'site_name' => 'USM Agapay',
            'tagline' => SiteSetting::DEFAULT_TAGLINE,
            'footer_text' => SiteSetting::DEFAULT_FOOTER_TEXT,
        ];

        foreach (['logo_light', 'logo_dark', 'favicon'] as $field) {
            if ($settings->{$field . '_path'}) {
                continue;
            }

            $source = base_path('../usm-agapay-frontend/public/logo.png');
            if (! File::exists($source)) {
                continue;
            }

            Storage::disk('public')->makeDirectory('site');
            Storage::disk('public')->put('site/' . $field . '.png', File::get($source));
            $updates[$field . '_path'] = 'site/' . $field . '.png';
        }

        $settings->update($updates);
    }
}
