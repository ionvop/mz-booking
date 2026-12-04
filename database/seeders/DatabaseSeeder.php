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
            email: is_string($staff['email'] ?? null) ? $staff['email'] : null,
            password: is_string($staff['password'] ?? null) && $staff['password'] !== '' ? $staff['password'] : null,
        );

        $this->seedRoleAccount(
            role: UserRole::Admin,
            username: is_string($admin['username'] ?? null) ? $admin['username'] : 'admin',
            fullName: is_string($admin['full_name'] ?? null) ? $admin['full_name'] : 'Seeded Admin',
            email: is_string($admin['email'] ?? null) ? $admin['email'] : null,
            password: is_string($admin['password'] ?? null) && $admin['password'] !== '' ? $admin['password'] : null,
        );

        $this->call(BookingSeeder::class);
        $this->call(PosSaleSeeder::class);
    }

    /**
     * Seed one privileged account, generating a temporary password when none is configured.
     */
    private function seedRoleAccount(UserRole $role, string $username, string $fullName, ?string $email, ?string $password): void
    {
        $generatedPassword = $password ?? Str::password(16);

        $user = User::factory()->create([
            'username' => Str::lower(trim($username)),
            'full_name' => $fullName,
            'email' => $email,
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
