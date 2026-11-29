<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AffectationResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $estProfesseurPrincipal = false;
        if ($this->relationLoaded('classe') && $this->classe) {
            $estProfesseurPrincipal = (int) $this->classe->professeur_principal_id === (int) $this->enseignant_id;
        }

        $data = [
            'id' => $this->id,
            'etablissement_id' => $this->etablissement_id,
            'annee_scolaire_id' => $this->annee_scolaire_id,
            'enseignant_id' => $this->enseignant_id,
            'classe_id' => $this->classe_id,
            'matiere_id' => $this->matiere_id,
            'est_professeur_principal' => $estProfesseurPrincipal,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];

        if ($this->relationLoaded('enseignant') && $this->enseignant) {
            $data['enseignant'] = [
                'id' => $this->enseignant->id,
                'nom' => $this->enseignant->nom,
                'prenoms' => $this->enseignant->prenoms,
                'specialite' => $this->enseignant->specialite,
            ];
        }

        if ($this->relationLoaded('classe') && $this->classe) {
            $data['classe'] = [
                'id' => $this->classe->id,
                'libelle' => $this->classe->libelle,
                'niveau_id' => $this->classe->niveau_id,
                'professeur_principal_id' => $this->classe->professeur_principal_id,
            ];
        }

        if ($this->relationLoaded('matiere') && $this->matiere) {
            $data['matiere'] = [
                'id' => $this->matiere->id,
                'libelle' => $this->matiere->libelle,
                'code' => $this->matiere->code,
            ];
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
