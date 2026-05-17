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

class DevelopmentUserSeeder extends Seeder
{
    public const DEFAULT_PASSWORD = 'password';

    public function run(): void
    {
        $memberRole = Role::where('name', 'member')->firstOrFail();
        $admin = User::where('email', 'admin@iso-tik.test')->first();
        $password = $this->demoPassword();

        $users = [
            [
                'name' => 'ISO TIK Member',
                'email' => '2315061018@students.unila.ac.id',
                'username' => 'member',
                'employee_id' => 'MEM-001',
                'position' => 'Member Audit',
            ],
            [
                'name' => 'Auditor Development',
                'email' => 'auditor@iso-tik.test',
                'username' => 'auditor',
                'employee_id' => 'AUD-001',
                'position' => 'Auditor',
            ],
            [
                'name' => 'Auditee Development',
                'email' => 'auditee@iso-tik.test',
                'username' => 'auditee',
                'employee_id' => 'ADT-001',
                'position' => 'Auditee',
            ],
        ];

        foreach ($users as $data) {
            $user = User::withTrashed()
                ->where('email', $data['email'])
                ->orWhere('username', $data['username'])
                ->first();

            if (! $user) {
                $user = new User();
            }

            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'username' => $data['username'],
                'password_hash' => Hash::make($password),
                'status' => 'active',
                'failed_login_attempts' => 0,
                'deleted_at' => null,
            ])->save();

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

            UserRole::updateOrCreate(
                ['user_id' => $user->id, 'role_id' => $memberRole->id],
                [
                    'assigned_by' => $admin?->id ?? $user->id,
                    'assigned_at' => now(),
                    'revoked_at' => null,
                    'deleted_at' => null,
                ],
            );
        }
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
