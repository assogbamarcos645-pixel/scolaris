<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Paiement
 */
class PaiementResource extends JsonResource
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
            'eleve_id' => $this->eleve_id,
            'frais_id' => $this->frais_id,
            'echeance_id' => $this->echeance_id,
            'montant' => (int) $this->montant,
            'mode' => $this->mode?->value ?? (string) $this->mode,
            'reference' => $this->reference,
            'date_paiement' => $this->date_paiement?->format('Y-m-d'),
            'numero_recu' => $this->numero_recu,
            'statut' => $this->statut?->value ?? (string) $this->statut,
            'annule_par_user_id' => $this->annule_par_user_id,
            'motif_annulation' => $this->motif_annulation,
            'annule_le' => $this->annule_le?->toIso8601String(),
            'recu_par_user_id' => $this->recu_par_user_id,
            'eleve' => new EleveResource($this->whenLoaded('eleve')),
            'frais' => new FraisResource($this->whenLoaded('frais')),
            'echeance' => new EcheanceResource($this->whenLoaded('echeance')),
            'recu_par' => $this->whenLoaded('recuPar', fn () => [
                'id' => $this->recuPar->id,
                'name' => $this->recuPar->name,
                'email' => $this->recuPar->email,
            ]),
            'annule_par' => $this->whenLoaded('annulePar', fn () => [
                'id' => $this->annulePar->id,
                'name' => $this->annulePar->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
