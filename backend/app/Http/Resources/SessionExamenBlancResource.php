<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\SessionExamenBlanc
 */
class SessionExamenBlancResource extends JsonResource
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
            'annee_scolaire_id' => $this->annee_scolaire_id,
            'nom' => $this->nom,
            'date_debut' => $this->date_debut?->format('Y-m-d'),
            'date_fin' => $this->date_fin?->format('Y-m-d'),
            'annee_scolaire' => $this->whenLoaded('anneeScolaire', fn () => [
                'id' => $this->anneeScolaire->id,
                'annee_debut' => $this->anneeScolaire->annee_debut,
                'annee_fin' => $this->anneeScolaire->annee_fin,
                'est_courante' => $this->anneeScolaire->est_courante,
            ]),
            'evaluations_count' => $this->whenCounted('evaluations'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
