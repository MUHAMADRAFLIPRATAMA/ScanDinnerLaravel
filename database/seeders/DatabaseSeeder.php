<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@scandine.local'], [
            'name' => 'Admin ScanDine',
            'password' => bcrypt('Admin12345!'),
            'role' => 'admin',
            'cafe_id' => null,
        ]);

        User::updateOrCreate(['email' => 'owner@scandine.local'], [
            'name' => 'Owner Cafe Demo',
            'password' => bcrypt('Owner12345!'),
            'role' => 'owner',
            'cafe_id' => null,
        ]);
    }
}
