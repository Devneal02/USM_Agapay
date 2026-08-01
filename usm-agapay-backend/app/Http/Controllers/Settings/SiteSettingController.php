<?php

namespace App\Http\Controllers\Settings;

use App\Domain\Settings\Models\SiteSetting;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SiteSettingController extends Controller
{
    public function show(): JsonResponse
    {
        $settings = SiteSetting::getInstance();

        return response()->json([
            'data' => $this->format($settings),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $settings = SiteSetting::getInstance();

        $validated = $request->validate([
            'site_name' => ['nullable', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:1000'],
            'logo_light' => ['nullable', 'image', 'mimes:png,svg,jpg,jpeg', 'max:2048'],
            'logo_dark' => ['nullable', 'image', 'mimes:png,svg,jpg,jpeg', 'max:2048'],
            'favicon' => ['nullable', 'image', 'mimes:ico,png,svg', 'max:1024'],
        ]);

        $updates = [];

        if ($request->filled('site_name')) {
            $updates['site_name'] = $request->input('site_name');
        }
        if ($request->has('tagline')) {
            $updates['tagline'] = $request->input('tagline');
        }
        if ($request->has('footer_text')) {
            $updates['footer_text'] = $request->input('footer_text');
        }

        foreach (['logo_light', 'logo_dark', 'favicon'] as $field) {
            if ($request->hasFile($field)) {
                // Delete old file
                $oldPath = $settings->{$field . '_path'};
                if ($oldPath) {
                    Storage::disk('public')->delete($oldPath);
                }

                $path = $request->file($field)->store('site', 'public');
                $updates[$field . '_path'] = $path;
            } elseif ($request->input('remove_' . $field)) {
                $oldPath = $settings->{$field . '_path'};
                if ($oldPath) {
                    Storage::disk('public')->delete($oldPath);
                }
                $updates[$field . '_path'] = null;
            }
        }

        if ($updates !== []) {
            $settings->update($updates);
            $settings->refresh();
        }

        return response()->json([
            'data' => $this->format($settings),
            'message' => 'Site settings updated.',
        ]);
    }

    private function format(SiteSetting $settings): array
    {
        return [
            'id' => $settings->id,
            'site_name' => $settings->site_name,
            'tagline' => $settings->tagline,
            'footer_text' => $settings->footer_text,
            'logo_light_url' => $settings->logo_light_path ? Storage::disk('public')->url($settings->logo_light_path) : null,
            'logo_dark_url' => $settings->logo_dark_path ? Storage::disk('public')->url($settings->logo_dark_path) : null,
            'favicon_url' => $settings->favicon_path ? Storage::disk('public')->url($settings->favicon_path) : null,
        ];
    }
}
