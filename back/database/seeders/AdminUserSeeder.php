<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Creates (or refreshes) the single owner account from .env:
 *   ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD
 * With no ADMIN_PASSWORD a random one is generated and shown ONCE in the console.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@example.com');
        $password = env('ADMIN_PASSWORD');

        if (! $password) {
            $password = Str::password(20);
            $this->command?->warn("Generated admin password (shown once): {$password}");
        }

        User::updateOrCreate(
            ['email' => $email],
            ['name' => env('ADMIN_NAME', 'Owner'), 'password' => $password],
        );

        $this->command?->info("Admin account ready: {$email}");
    }
}
