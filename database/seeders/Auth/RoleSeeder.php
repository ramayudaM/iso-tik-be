<?php

namespace Database\Seeders\Auth;

use App\Models\Auth\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'member',
                'display_name' => 'Member',
                'description' => 'Role pengguna umum sesuai frontend README.',
            ],
            [
                'name' => 'admin',
                'display_name' => 'Administrator',
                'description' => 'Role administrator untuk modul administrasi aktif.',
            ],
            [
                'name' => 'product_owner',
                'display_name' => 'Product Owner',
                'description' => 'Role read-only lintas data sesuai frontend dan backend lama.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['name' => $role['name']],
                [
                    'guard_name' => 'web',
                    'display_name' => $role['display_name'],
                    'description' => $role['description'],
                    'is_system' => true,
                    'deleted_at' => null,
                ],
            );
        }
    }
}
