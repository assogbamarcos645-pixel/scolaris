<?php

namespace App\Http\Resources;

use App\Enums\StatutBulletin;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Bulletin
 */
class BulletinResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statutValue = $this->statut instanceof StatutBulletin ? $this->statut->value : $this->statut;
        $snap = is_array($this->snapshot) ? $this->snapshot : [];
        $moyenne = $snap['moyenne_generale'] ?? $snap['moyenne_annuelle'] ?? null;

        return [
            'id' => $this->id,
            'etablissement_id' => $this->etablissement_id,
            'annee_scolaire_id' => $this->annee_scolaire_id,
            'eleve_id' => $this->eleve_id,
            'classe_id' => $this->classe_id,
            'periode_id' => $this->periode_id,
            'periode' => $this->whenLoaded('periode', fn () => $this->periode ? [
                'id' => $this->periode->id,
                'libelle' => $this->periode->libelle,
                'numero' => $this->periode->numero,
            ] : null),
            'est_annuel' => $this->estAnnuel(),
            'statut' => $statutValue,
            'moyenne_generale' => $moyenne !== null ? (float) $moyenne : null,
            'rang' => $snap['rang'] ?? $snap['rang_annuel'] ?? null,
            'appreciation_generale' => $this->appreciation_generale,
            'decision' => $this->decision,
            'snapshot' => $this->snapshot,
            'valide_par' => $this->valide_par,
            'publie_le' => $this->publie_le?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
