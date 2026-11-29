<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Document
 */
class DocumentResource extends JsonResource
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
            'type' => $this->type?->value ?? (string) $this->type,
            'type_libelle' => $this->type?->libelle(),
            'numero' => $this->numero,
            'token_verification' => $this->token_verification,
            'statut' => $this->statut?->value ?? (string) $this->statut,
            'emis_par' => $this->emis_par,
            'emis_le' => $this->emis_le?->toIso8601String(),
            'revoque_le' => $this->revoque_le?->toIso8601String(),
            'eleve' => new EleveResource($this->whenLoaded('eleve')),
            'annee_scolaire' => $this->whenLoaded('anneeScolaire', fn () => [
                'id' => $this->anneeScolaire->id,
                'libelle' => $this->anneeScolaire->libelle,
                'date_debut' => $this->anneeScolaire->date_debut?->format('Y-m-d'),
                'date_fin' => $this->anneeScolaire->date_fin?->format('Y-m-d'),
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
