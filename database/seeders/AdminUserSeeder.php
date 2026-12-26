<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = Str::lower((string) env('SALASHARE_ADMIN_EMAIL', 'admin@salashare.local'));
        $name = (string) env('SALASHARE_ADMIN_NAME', 'Administrator');
        $password = env('SALASHARE_ADMIN_PASSWORD');

        if ($password === null || $password === '') {
            if (app()->isProduction()) {
                $this->command?->warn('Skipped AdminUserSeeder: set SALASHARE_ADMIN_PASSWORD or use php artisan salashare:admin in production.');

                return;
            }

            $password = 'Admin@123456';
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'role' => User::ADMIN,
                'is_active' => true,
                'faculty_id' => null,
            ],
        );

        if ($user->wasRecentlyCreated) {
            $this->command?->info("Admin account created: {$user->email}");
        } else {
            $this->command?->info("Admin account already exists: {$user->email}");
        }
    }
}
