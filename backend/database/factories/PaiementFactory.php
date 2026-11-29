<?php

namespace Database\Factories;

use App\Enums\ModePaiement;
use App\Enums\StatutPaiement;
use App\Models\AnneeScolaire;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Frais;
use App\Models\Paiement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Paiement>
 */
class PaiementFactory extends Factory
{
    protected $model = Paiement::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'etablissement_id' => Etablissement::factory(),
            'annee_scolaire_id' => AnneeScolaire::factory(),
            'eleve_id' => Eleve::factory(),
            'frais_id' => Frais::factory(),
            'echeance_id' => null,
            'montant' => fake()->randomElement([15000, 25000, 50000, 75000]),
            'mode' => fake()->randomElement(ModePaiement::cases()),
            'reference' => 'TXN-' . fake()->numerify('######'),
            'date_paiement' => now()->toDateString(),
            'numero_recu' => 'REC-2026-' . fake()->unique()->numerify('#####'),
            'statut' => StatutPaiement::VALIDE,
            'recu_par_user_id' => User::factory(),
        ];
    }
}
