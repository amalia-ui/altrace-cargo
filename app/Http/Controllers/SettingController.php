<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // System delay thresholds (default or session-configured)
        $thresholds = session('system_settings.thresholds', [
            'low_hours' => 6,
            'medium_hours' => 24,
            'critical_hours' => 48,
            'default_mode' => 'ALL',
            'refresh_interval_seconds' => 5,
            'enable_weather_monitoring' => true,
        ]);

        return view('settings.index', compact('user', 'thresholds'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'company_name' => ['nullable', 'string', 'max:150'],
            'current_password' => ['nullable', 'string'],
            'new_password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        if (!empty($validated['new_password'])) {
            if (empty($validated['current_password']) || !Hash::check($validated['current_password'], $user->password)) {
                return redirect()->back()->with('error', 'Kata sandi saat ini tidak cocok.');
            }
            $user->password = Hash::make($validated['new_password']);
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->company_name = $validated['company_name'];
        $user->save();

        AuditService::log(
            $user,
            'UPDATE_PROFILE',
            'User',
            $user->id,
            null,
            $user->toArray(),
            "User {$user->name} updated their profile settings"
        );

        return redirect()->route('settings.index')->with('success', 'Profil akun berhasil diperbarui.');
    }

    public function updateSystem(Request $request)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Hanya Administrator yang berwenang mengubah konfigurasi ambang batas sistem.');
        }

        $validated = $request->validate([
            'low_hours' => ['required', 'numeric', 'min:1'],
            'medium_hours' => ['required', 'numeric', 'gt:low_hours'],
            'critical_hours' => ['required', 'numeric', 'gt:medium_hours'],
            'default_mode' => ['required', 'in:ALL,SEA,AIR,LAND'],
            'refresh_interval_seconds' => ['required', 'integer', 'min:3', 'max:60'],
        ]);

        session([
            'system_settings.thresholds' => [
                'low_hours' => (int) $validated['low_hours'],
                'medium_hours' => (int) $validated['medium_hours'],
                'critical_hours' => (int) $validated['critical_hours'],
                'default_mode' => $validated['default_mode'],
                'refresh_interval_seconds' => (int) $validated['refresh_interval_seconds'],
                'enable_weather_monitoring' => $request->has('enable_weather_monitoring'),
            ]
        ]);

        AuditService::log(
            Auth::user(),
            'UPDATE_SYSTEM_SETTINGS',
            'SystemSetting',
            0,
            null,
            $validated,
            'Updated global control tower delay thresholds and refresh rates'
        );

        return redirect()->route('settings.index')->with('success', 'Konfigurasi ambang batas menara kontrol berhasil disimpan.');
    }
}
