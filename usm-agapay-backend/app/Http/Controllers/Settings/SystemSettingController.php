<?php

namespace App\Http\Controllers\Settings;

use App\Domain\Settings\Models\SystemSetting;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SystemSettingController extends Controller
{
    public function index(): JsonResponse
    {
        $settings = SystemSetting::pluck('value', 'key')->toArray();

        return response()->json(['data' => $settings]);
    }

    public function update(Request $request): JsonResponse
    {
        if (! $request->user()->hasRole('system_admin')) {
            abort(403, 'Only system administrators can modify system settings.');
        }

        $validated = $request->validate([
            'cancellation_flag_rate_threshold' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'cancellation_flag_window_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        foreach ($validated as $key => $value) {
            SystemSetting::set($key, $value);
        }

        return response()->json(['message' => 'Settings updated.']);
    }
}
