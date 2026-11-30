<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'delay_threshold_low',
                'value' => '6',
                'group' => 'eta',
                'description' => 'Threshold in hours for LOW severity delay alert (default: 6 hours)',
            ],
            [
                'key' => 'delay_threshold_medium',
                'value' => '24',
                'group' => 'eta',
                'description' => 'Threshold in hours for MEDIUM severity delay alert (default: 24 hours)',
            ],
            [
                'key' => 'live_radar_sync',
                'value' => 'active',
                'group' => 'radar',
                'description' => 'Global Supply Chain Radar automated polling flag',
            ],
            [
                'key' => 'platform_name',
                'value' => 'CargoTrace Control Tower',
                'group' => 'general',
                'description' => 'Platform branding label',
            ],
        ];

        foreach ($settings as $s) {
            SystemSetting::updateOrCreate(['key' => $s['key']], $s);
        }
    }
}
