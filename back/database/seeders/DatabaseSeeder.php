<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // order matters: projects point at kinds. Both are safe to run again (existing rows are not overwritten).
        $this->call([AdminUserSeeder::class, KindSeeder::class, ProjectSeeder::class]);
    }
}
