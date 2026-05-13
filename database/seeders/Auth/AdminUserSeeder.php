<?php

namespace Database\Seeders\Auth;

use App\Models\Auth\Role;
use App\Models\Auth\UserAddress;
use App\Models\Auth\UserContact;
use App\Models\Auth\UserEmployment;
use App\Models\Auth\UserProfile;
use App\Models\Auth\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public const DEFAULT_PASSWORD = 'password';

    public function run(): void
    {
        $password = $this->demoPassword();

        $admin = $this->seedUser([
            'name' => 'ISO TIK Admin',
            'email' => 'admin@iso-tik.test',
            'username' => 'admin',
            'role' => 'admin',
            'employee_id' => 'ADM-001',
            'position' => 'Administrator Sistem',
            'password' => $password,
        ]);

        $this->seedUser([
            'name' => 'ISO TIK Product Owner',
            'email' => 'product.owner@iso-tik.test',
            'username' => 'product_owner',
            'role' => 'product_owner',
            'employee_id' => 'PO-001',
            'position' => 'Product Owner',
            'assigned_by' => $admin->id,
            'password' => $password,
        ]);
    }

    private function seedUser(array $data): User
    {
        $user = User::updateOrCreate(
            ['email' => $data['email']],
            [
                'name' => $data['name'],
                'username' => $data['username'],
                'password_hash' => Hash::make($data['password']),
                'status' => 'active',
                'failed_login_attempts' => 0,
                'deleted_at' => null,
            ],
        );

        UserProfile::updateOrCreate(
            ['user_id' => $user->id],
            ['full_name' => $data['name'], 'deleted_at' => null],
        );

        UserContact::updateOrCreate(
            ['user_id' => $user->id],
            [
                'email_institutional' => $data['email'],
                'email_personal' => $data['email'],
                'deleted_at' => null,
            ],
        );

        UserAddress::updateOrCreate(
            ['user_id' => $user->id],
            [
                'city' => 'Bandar Lampung',
                'province' => 'Lampung',
                'country' => 'Indonesia',
                'deleted_at' => null,
            ],
        );

        UserEmployment::updateOrCreate(
            ['user_id' => $user->id],
            [
                'employee_id' => $data['employee_id'],
                'unit' => 'UPA TIK',
                'department' => 'Teknologi Informasi',
                'functional_position' => $data['position'],
                'employment_status' => 'active',
                'deleted_at' => null,
            ],
        );

        $role = Role::where('name', $data['role'])->firstOrFail();

        UserRole::updateOrCreate(
            ['user_id' => $user->id, 'role_id' => $role->id],
            [
                'assigned_by' => $data['assigned_by'] ?? $user->id,
                'assigned_at' => now(),
                'revoked_at' => null,
                'deleted_at' => null,
            ],
        );

        return $user;
    }

    private function demoPassword(): string
    {
        if (config('app.env') === 'production') {
            return (string) $this->envValue('DEMO_USER_PASSWORD', self::DEFAULT_PASSWORD);
        }

        return self::DEFAULT_PASSWORD;
    }

    private function envValue(string $key, mixed $default = null): mixed
    {
        $value = getenv($key);

        return $value === false ? env($key, $default) : $value;
    }
}
