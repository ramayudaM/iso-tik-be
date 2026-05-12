<?php

namespace Database\Seeders\System;

use App\Models\System\Setting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        Setting::updateOrCreate(
            ['key' => 'security.login_otp.enabled'],
            [
                'value' => false,
                'description' => 'Toggle OTP login. Default development dibuat false agar credential seed dapat langsung diuji.',
                'updated_at' => now(),
            ],
        );
    }
}
