<?php

namespace Database\Seeders;

use Database\Seeders\Auth\AdminUserSeeder;
use Database\Seeders\Auth\DevelopmentUserSeeder;
use Database\Seeders\Auth\ProductionUserSeeder;
use Database\Seeders\Auth\RoleSeeder;
use Database\Seeders\Collaboration\DevelopmentForumSeeder;
use Database\Seeders\Content\DevelopmentTopicSeeder;
use Database\Seeders\Content\TopicDocumentMasterSeeder;
use Database\Seeders\System\ClauseSeeder;
use Database\Seeders\System\SystemSettingSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SystemSettingSeeder::class,
            ClauseSeeder::class,
            TopicDocumentMasterSeeder::class,
            ProductionUserSeeder::class,
        ]);

        if (! $this->shouldSeedDemoData()) {
            $this->command?->warn('Demo data skipped: SEED_DEMO_DATA=false.');

            return;
        }

        if ($this->isProduction() && ! $this->hasStrongDemoPassword()) {
            $this->command?->warn('Demo data skipped: DEMO_USER_PASSWORD must be at least 12 characters in production.');

            return;
        }

        $this->call([
            AdminUserSeeder::class,
            DevelopmentUserSeeder::class,
            DevelopmentForumSeeder::class,
            DevelopmentTopicSeeder::class,
        ]);
    }

    private function shouldSeedDemoData(): bool
    {
        return filter_var($this->envValue('SEED_DEMO_DATA', true), FILTER_VALIDATE_BOOLEAN);
    }

    private function hasStrongDemoPassword(): bool
    {
        return strlen((string) $this->envValue('DEMO_USER_PASSWORD', '')) >= 12;
    }

    private function isProduction(): bool
    {
        return config('app.env') === 'production';
    }

    private function envValue(string $key, mixed $default = null): mixed
    {
        $value = getenv($key);

        return $value === false ? env($key, $default) : $value;
    }
}
