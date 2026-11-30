<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AppearanceController extends Controller
{
    public function update(Request $request)
    {
        $validated = $request->validate([
            'theme_color' => [
                'required',
                'string',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],
            'logo' => [
                'nullable',
                'image',
                'mimes:png,jpg,jpeg',
                'max:2048',
            ],
        ]);

        $newLogoPath = null;
        $oldLogoPath = null;

        try {
            DB::beginTransaction();

            $setting = AdminSetting::whereKey(1)
                ->lockForUpdate()
                ->firstOrFail();

            $oldLogoPath = $setting->logo_path;

            if ($request->hasFile('logo')) {
                $newLogoPath = $request->file('logo')
                    ->store('settings', 'public');

                if (!$newLogoPath) {
                    throw new \RuntimeException('Logo upload failed.');
                }

                $setting->logo_path = $newLogoPath;
            }

            $setting->theme_color = $validated['theme_color'];
            $setting->save();

            DB::commit();

        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            if ($newLogoPath) {
                try {
                    Storage::disk('public')->delete($newLogoPath);
                } catch (\Throwable $cleanupError) {
                    Log::error('New logo cleanup failed: ' . $cleanupError->getMessage());
                }
            }

            Log::error('Appearance update failed: ' . $e->getMessage());

            return response()->json([
                'message' => 'Failed to save appearance settings.',
            ], 500);
        }

        // Remove old logo only after the database update succeeds.
        if ($newLogoPath && $oldLogoPath && $oldLogoPath !== $newLogoPath) {
            try {
                $latestSetting = AdminSetting::find(1);

                if ($latestSetting && $latestSetting->logo_path === $newLogoPath) {
                    Storage::disk('public')->delete($oldLogoPath);
                }
            } catch (\Throwable $e) {
                Log::error('Old logo cleanup failed: ' . $e->getMessage());
            }
        }

        return response()->json([
            'message' => 'Appearance settings saved successfully!',
            'theme_color' => $setting->theme_color,
            'logo_url' => $setting->logo_path
                ? asset('storage/' . $setting->logo_path)
                : asset('storage/images/adaptive-icon.png'),
        ]);
    }

    public function reset()
    {
        $oldLogoPath = null;

        try {
            DB::beginTransaction();

            $setting = AdminSetting::whereKey(1)
                ->lockForUpdate()
                ->firstOrFail();

            $oldLogoPath = $setting->logo_path;

            $setting->update([
                'theme_color' => '#0f4c2a',
                'logo_path' => null,
            ]);

            DB::commit();

        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Appearance reset failed: ' . $e->getMessage());

            return response()->json([
                'message' => 'Failed to reset appearance settings.',
            ], 500);
        }

        if ($oldLogoPath) {
            try {
                $latestSetting = AdminSetting::find(1);

                if ($latestSetting && $latestSetting->logo_path === null) {
                    Storage::disk('public')->delete($oldLogoPath);
                }
            } catch (\Throwable $e) {
                Log::error('Reset logo cleanup failed: ' . $e->getMessage());
            }
        }

        return response()->json([
            'message' => 'Appearance settings restored to default.',
            'theme_color' => '#0f4c2a',
            'logo_url' => asset('storage/images/adaptive-icon.png'),
        ]);
    }
}
