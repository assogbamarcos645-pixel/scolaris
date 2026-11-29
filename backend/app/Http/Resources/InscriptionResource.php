<?php

namespace App\Http\Resources;

use App\Enums\StatutInscription;
use App\Enums\TypeInscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InscriptionResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $typeValue = $this->type instanceof TypeInscription ? $this->type->value : $this->type;
        $statutValue = $this->statut instanceof StatutInscription ? $this->statut->value : $this->statut;

        $data = [
            'id' => $this->id,
            'etablissement_id' => $this->etablissement_id,
            'eleve_id' => $this->eleve_id,
            'classe_id' => $this->classe_id,
            'annee_scolaire_id' => $this->annee_scolaire_id,
            'type' => $typeValue,
            'statut' => $statutValue,
            'date_inscription' => $this->date_inscription?->format('Y-m-d'),
            'observations' => $this->observations,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];

        if ($this->relationLoaded('eleve') && $this->eleve) {
            $data['eleve'] = [
                'id' => $this->eleve->id,
                'matricule' => $this->eleve->matricule,
                'nom' => $this->eleve->nom,
                'prenoms' => $this->eleve->prenoms,
                'sexe' => $this->eleve->sexe instanceof \App\Enums\Sexe ? $this->eleve->sexe->value : $this->eleve->sexe,
            ];
        }

        if ($this->relationLoaded('classe') && $this->classe) {
            $classeData = [
                'id' => $this->classe->id,
                'libelle' => $this->classe->libelle,
                'niveau_id' => $this->classe->niveau_id,
            ];

            if ($this->classe->relationLoaded('niveau') && $this->classe->niveau) {
                $classeData['niveau'] = [
                    'id' => $this->classe->niveau->id,
                    'libelle' => $this->classe->niveau->libelle,
                ];
            }

            $data['classe'] = $classeData;
        }

        if ($this->relationLoaded('anneeScolaire') && $this->anneeScolaire) {
            $data['annee_scolaire'] = [
                'id' => $this->anneeScolaire->id,
                'libelle' => $this->anneeScolaire->libelle,
                'est_courante' => (bool) $this->anneeScolaire->est_courante,
            ];
        }

        return $data;
    }
}
