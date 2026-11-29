<?php

namespace App\Http\Resources;

use App\Enums\TypeAbsence;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Absence
 */
class AbsenceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $typeValue = $this->type instanceof TypeAbsence ? $this->type->value : $this->type;

        return [
            'id' => $this->id,
            'etablissement_id' => $this->etablissement_id,
            'eleve_id' => $this->eleve_id,
            'classe_id' => $this->classe_id,
            'periode_id' => $this->periode_id,
            'date' => $this->date?->format('Y-m-d'),
            'type' => $typeValue,
            'duree_minutes' => $this->duree_minutes,
            'matiere_id' => $this->matiere_id,
            'justifiee' => (bool) $this->justifiee,
            'motif' => $this->motif,
            'saisi_par_user_id' => $this->saisi_par_user_id,
            'eleve' => $this->whenLoaded('eleve', fn () => [
                'id' => $this->eleve->id,
                'matricule' => $this->eleve->matricule,
                'nom' => $this->eleve->nom,
                'prenoms' => $this->eleve->prenoms,
            ]),
            'classe' => $this->whenLoaded('classe', fn () => [
                'id' => $this->classe->id,
                'libelle' => $this->classe->libelle,
            ]),
            'periode' => $this->whenLoaded('periode', fn () => [
                'id' => $this->periode->id,
                'numero' => $this->periode->numero,
                'libelle' => $this->periode->libelle,
            ]),
            'matiere' => $this->whenLoaded('matiere', fn () => [
                'id' => $this->matiere->id,
                'libelle' => $this->matiere->libelle,
                'code' => $this->matiere->code,
            ]),
            'saisi_par' => $this->whenLoaded('saisiPar', fn () => [
                'id' => $this->saisiPar->id,
                'name' => $this->saisiPar->name,
                'email' => $this->saisiPar->email,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
