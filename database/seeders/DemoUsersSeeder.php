<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Authorization\Permissions;
use App\Enums\CoachLevel;
use App\Models\Coach;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun contoh untuk development (TIDAK dijalankan di production).
 * Login: <peran>@eloasis.test / password
 */
class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Permissions::SYSTEM_ROLES as $slug => [$label]) {
            $user = User::query()->updateOrCreate(
                ['email' => "{$slug}@eloasis.test"],
                [
                    'name' => "{$label} Demo",
                    'password' => Hash::make('password'),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            $user->syncRoles([$slug]);
        }

        // Profil coach contoh yang terhubung ke akun coach@eloasis.test (F2-03).
        $coachUser = User::query()->where('email', 'coach@eloasis.test')->first();
        Coach::query()->firstOrCreate(['user_id' => $coachUser?->id], [
            'name' => 'Coach Rafa',
            'specialization' => 'Teknik dasar & footwork',
            'level' => CoachLevel::Beginner,
            'rate_per_hour' => 300000,
            'fee_per_hour' => 200000,
            'available_days' => 'Senin–Jumat',
            'available_hours' => '16:00–21:00',
            'is_active' => true,
        ]);
    }
}
