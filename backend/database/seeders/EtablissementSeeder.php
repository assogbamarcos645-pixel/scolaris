<?php

namespace Database\Seeders;

use App\Enums\RegimePeriode;
use App\Enums\Role;
use App\Enums\TypeEtablissement;
use App\Models\AnneeScolaire;
use App\Models\Etablissement;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class EtablissementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = env('DIRECTEUR_PASSWORD');

        if (! is_string($password) || trim($password) === '') {
            throw new RuntimeException(
                'La variable d\'environnement DIRECTEUR_PASSWORD est absente ou vide dans le fichier .env. Veuillez définir un mot de passe directeur avant de lancer le seeder.'
            );
        }

        $etablissement = Etablissement::firstOrCreate(
            ['code' => 'CEG-DEMO'],
            [
                'nom' => 'CEG Démo',
                'type' => TypeEtablissement::CEG,
                'adresse' => 'Cotonou, Bénin',
                'telephone' => '+229 01 00 00 00 00',
                'email' => 'contact@ceg-demo.scolaris.test',
                'actif' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'directeur@ceg-demo.scolaris.test'],
            [
                'name' => 'Directeur CEG Démo',
                'password' => $password,
                'role' => Role::DIRECTEUR,
                'actif' => true,
                'etablissement_id' => $etablissement->id,
            ]
        );

        $annee = AnneeScolaire::withoutGlobalScopes()->firstOrCreate(
            [
                'etablissement_id' => $etablissement->id,
                'libelle' => '2026-2027',
            ],
            [
                'date_debut' => '2026-09-14',
                'date_fin' => '2027-06-30',
                'regime' => RegimePeriode::SEMESTRIEL,
                'est_courante' => true,
            ]
        );

        $annee->activer();
        $annee->genererPeriodesParDefaut();
    }
}
