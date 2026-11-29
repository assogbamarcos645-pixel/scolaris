<?php

namespace Database\Factories;

use App\Enums\StatutDocument;
use App\Enums\TypeDocument;
use App\Models\AnneeScolaire;
use App\Models\Document;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(TypeDocument::cases());

        return [
            'etablissement_id' => Etablissement::factory(),
            'eleve_id' => Eleve::factory(),
            'annee_scolaire_id' => AnneeScolaire::factory(),
            'type' => $type,
            'numero' => $type->prefixe() . '-2026-' . fake()->unique()->numerify('#####'),
            'token_verification' => Str::random(64),
            'statut' => StatutDocument::VALIDE,
            'emis_par' => User::factory(),
            'emis_le' => now(),
            'revoque_le' => null,
        ];
    }
}
