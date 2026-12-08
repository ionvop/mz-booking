<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(ReferenceDataSeeder::class);

        $staff = config('seeding.staff');
        $admin = config('seeding.admin');

        $this->seedRoleAccount(
            role: UserRole::Staff,
            username: is_string($staff['username'] ?? null) ? $staff['username'] : 'staff',
            fullName: is_string($staff['full_name'] ?? null) ? $staff['full_name'] : 'Seeded Staff',
            email: is_string($staff['email'] ?? null) && trim($staff['email']) !== '' ? trim($staff['email']) : null,
            password: is_string($staff['password'] ?? null) && $staff['password'] !== '' ? $staff['password'] : null,
        );

        $this->seedRoleAccount(
            role: UserRole::Admin,
            username: is_string($admin['username'] ?? null) ? $admin['username'] : 'admin',
            fullName: is_string($admin['full_name'] ?? null) ? $admin['full_name'] : 'Seeded Admin',
            email: is_string($admin['email'] ?? null) && trim($admin['email']) !== '' ? trim($admin['email']) : null,
            password: is_string($admin['password'] ?? null) && $admin['password'] !== '' ? $admin['password'] : null,
        );
    }

    /**
     * Seed one privileged account, generating a temporary password when none is configured.
     */
    private function seedRoleAccount(UserRole $role, string $username, string $fullName, ?string $email, ?string $password): void
    {
        $generatedPassword = $password ?? Str::password(16);
        $normalizedUsername = Str::lower(trim($username));
        $resolvedEmail = $email ?? $normalizedUsername.'@example.test';

        $user = User::factory()->create([
            'username' => $normalizedUsername,
            'full_name' => $fullName,
            'email' => $resolvedEmail,
            'role' => $role,
            'password' => $generatedPassword,
        ]);

        if ($password === null) {
            $this->command?->info(sprintf(
                'Seeded %s account "%s" with generated password: %s',
                $role->value,
                $user->username,
                $generatedPassword,
            ));
        }
    }
}
