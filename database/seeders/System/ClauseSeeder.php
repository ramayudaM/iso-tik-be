<?php

namespace Database\Seeders\System;

use App\Models\System\Clause;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClauseSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::where('email', 'admin@iso-tik.test')->value('id');

        $clauses = [
            ['code' => 'A.5', 'name' => 'ISO 27001 A.5 - Organizational Controls'],
            ['code' => 'A.7', 'name' => 'ISO 27001 A.7 - Physical Controls'],
            ['code' => 'A.8', 'name' => 'ISO 27001 A.8 - Technological Controls'],
            ['code' => 'A.12', 'name' => 'ISO 27001 A.12 - Operations Security'],
            ['code' => 'A.16', 'name' => 'ISO 27001 A.16 - Information Security Incident Management'],
        ];

        foreach ($clauses as $clause) {
            Clause::updateOrCreate(
                ['code' => $clause['code']],
                [
                    'name' => $clause['name'],
                    'description' => $clause['name'],
                    'is_active' => true,
                    'created_by_user_id' => $adminId,
                    'updated_by_user_id' => $adminId,
                    'deleted_at' => null,
                ],
            );
        }
    }
}
