<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@scolaris.test'],
            [
                'name' => 'Administrateur Scolaris',
                'password' => 'AdminScolaris2026!',
                'role' => Role::ADMIN,
                'actif' => true,
            ]
        );
    }
}
