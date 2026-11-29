<?php

namespace Database\Factories;

use App\Enums\TypeFrais;
use App\Models\AnneeScolaire;
use App\Models\Etablissement;
use App\Models\Frais;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Frais>
 */
class FraisFactory extends Factory
{
    protected $model = Frais::class;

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
            'niveau_id' => null,
            'libelle' => 'Scolarité annuelle',
            'type' => TypeFrais::SCOLARITE,
            'montant' => 150000,
            'obligatoire' => true,
        ];
    }
}
