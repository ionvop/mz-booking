<?php

namespace Database\Seeders;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AuditLogSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed representative admin and staff actions for the demo audit trail.
     */
    public function run(): void
    {
        $actors = User::query()
            ->whereIn('role', ['staff', 'admin'])
            ->get();

        if ($actors->isEmpty()) {
            return;
        }

        AuditLog::factory()
            ->count(20)
            ->sequence(...array_map(
                fn (AuditAction $action): array => ['action' => $action],
                AuditAction::cases(),
            ))
            ->recycle($actors)
            ->create();
    }
}
