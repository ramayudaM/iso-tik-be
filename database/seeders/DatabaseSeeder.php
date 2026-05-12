<?php

namespace Database\Seeders;

use Database\Seeders\Auth\AdminUserSeeder;
use Database\Seeders\Auth\DevelopmentUserSeeder;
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
            AdminUserSeeder::class,
            DevelopmentUserSeeder::class,
            SystemSettingSeeder::class,
            ClauseSeeder::class,
            TopicDocumentMasterSeeder::class,
            DevelopmentForumSeeder::class,
            DevelopmentTopicSeeder::class,
        ]);
    }
}
