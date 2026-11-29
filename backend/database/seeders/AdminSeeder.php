<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = env('ADMIN_PASSWORD');

        if (! is_string($password) || trim($password) === '') {
            throw new RuntimeException(
                'La variable d\'environnement ADMIN_PASSWORD est absente ou vide dans le fichier .env. Veuillez définir un mot de passe administrateur avant de lancer le seeder.'
            );
        }

        User::firstOrCreate(
            ['email' => 'admin@scolaris.test'],
            [
                'name' => 'Administrateur Scolaris',
                'password' => $password,
                'role' => Role::ADMIN,
                'actif' => true,
            ]
        );
    }
}
