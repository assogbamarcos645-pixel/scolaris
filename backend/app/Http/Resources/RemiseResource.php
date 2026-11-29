<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Remise
 */
class RemiseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'etablissement_id' => $this->etablissement_id,
            'eleve_id' => $this->eleve_id,
            'annee_scolaire_id' => $this->annee_scolaire_id,
            'frais_id' => $this->frais_id,
            'montant' => (int) $this->montant,
            'motif' => $this->motif,
            'accordee_par_user_id' => $this->accordee_par_user_id,
            'frais' => $this->whenLoaded('frais', fn () => [
                'id' => $this->frais->id,
                'libelle' => $this->frais->libelle,
                'montant' => (int) $this->frais->montant,
            ]),
            'accordee_par' => $this->whenLoaded('accordeePar', fn () => [
                'id' => $this->accordeePar->id,
                'name' => $this->accordeePar->name,
                'email' => $this->accordeePar->email,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
