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
use InvalidArgumentException;

class ProductionUserSeeder extends Seeder
{
    private const MIN_PRODUCTION_PASSWORD_LENGTH = 12;

    public function run(): void
    {
        $admin = null;

        if ($this->shouldSeed('SEED_PRODUCTION_ADMIN')) {
            $admin = $this->seedProductionUser([
                'name' => (string) $this->envValue('PRODUCTION_ADMIN_NAME', 'System Administrator'),
                'email' => (string) $this->requiredEnv('PRODUCTION_ADMIN_EMAIL', 'Production admin email is required when SEED_PRODUCTION_ADMIN=true.'),
                'password' => (string) $this->requiredEnv('PRODUCTION_ADMIN_PASSWORD', 'Production admin password is required when SEED_PRODUCTION_ADMIN=true.'),
                'username' => 'production_admin',
                'role' => 'admin',
                'employee_id' => 'PROD-ADM-001',
                'position' => 'Production Administrator',
            ]);

            $this->command?->info('Production admin seeded from env.');
        } else {
            $this->command?->warn('Production admin skipped: SEED_PRODUCTION_ADMIN=false.');
        }

        if ($this->shouldSeed('SEED_PRODUCTION_PRODUCT_OWNER')) {
            $productOwner = $this->seedProductionUser([
                'name' => (string) $this->envValue('PRODUCTION_PRODUCT_OWNER_NAME', 'Product Owner'),
                'email' => (string) $this->requiredEnv('PRODUCTION_PRODUCT_OWNER_EMAIL', 'Production product owner email is required when SEED_PRODUCTION_PRODUCT_OWNER=true.'),
                'password' => (string) $this->requiredEnv('PRODUCTION_PRODUCT_OWNER_PASSWORD', 'Production product owner password is required when SEED_PRODUCTION_PRODUCT_OWNER=true.'),
                'username' => 'production_product_owner',
                'role' => 'product_owner',
                'employee_id' => 'PROD-PO-001',
                'position' => 'Production Product Owner',
                'assigned_by' => $admin?->id,
            ]);

            $this->command?->info('Production product owner seeded from env.');
        } else {
            $this->command?->warn('Production product owner skipped: SEED_PRODUCTION_PRODUCT_OWNER=false.');
        }
    }

    private function seedProductionUser(array $data): User
    {
        $this->ensureProductionPasswordIsSafe($data['password']);

        $user = User::updateOrCreate(
            ['email' => $data['email']],
            [
                'name' => $data['name'],
                'username' => $data['username'],
                'password_hash' => Hash::make($data['password']),
                'status' => 'active',
                'failed_login_attempts' => 0,
                'account_locked_at' => null,
                'lock_reason' => null,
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

    private function shouldSeed(string $key): bool
    {
        return filter_var($this->envValue($key, false), FILTER_VALIDATE_BOOLEAN);
    }

    private function requiredEnv(string $key, string $message): string
    {
        $value = (string) $this->envValue($key, '');

        if ($value === '') {
            throw new InvalidArgumentException($message);
        }

        return $value;
    }

    private function ensureProductionPasswordIsSafe(string $password): void
    {
        if ($password === AdminUserSeeder::DEFAULT_PASSWORD || strlen($password) < self::MIN_PRODUCTION_PASSWORD_LENGTH) {
            throw new InvalidArgumentException('Production user password must be at least 12 characters and must not use the development default password.');
        }
    }

    private function envValue(string $key, mixed $default = null): mixed
    {
        $value = getenv($key);

        return $value === false ? env($key, $default) : $value;
    }
}
