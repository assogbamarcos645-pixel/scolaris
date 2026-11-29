<?php

namespace App\Http\Resources;

use App\Enums\StatutEvaluation;
use App\Enums\TypeEvaluation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvaluationResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $typeValue = $this->type instanceof TypeEvaluation ? $this->type->value : $this->type;
        $statutValue = $this->statut instanceof StatutEvaluation ? $this->statut->value : $this->statut;

        $data = [
            'id' => $this->id,
            'etablissement_id' => $this->etablissement_id,
            'annee_scolaire_id' => $this->annee_scolaire_id,
            'periode_id' => $this->periode_id,
            'session_examen_blanc_id' => $this->session_examen_blanc_id,
            'classe_id' => $this->classe_id,
            'matiere_id' => $this->matiere_id,
            'enseignant_id' => $this->enseignant_id,
            'type' => $typeValue,
            'titre' => $this->titre,
            'date_evaluation' => $this->date_evaluation?->format('Y-m-d'),
            'bareme' => (float) $this->bareme,
            'statut' => $statutValue,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];

        if ($this->relationLoaded('classe') && $this->classe) {
            $data['classe'] = [
                'id' => $this->classe->id,
                'libelle' => $this->classe->libelle,
                'niveau_id' => $this->classe->niveau_id,
            ];
        }

        if ($this->relationLoaded('matiere') && $this->matiere) {
            $data['matiere'] = [
                'id' => $this->matiere->id,
                'libelle' => $this->matiere->libelle,
                'code' => $this->matiere->code,
            ];
        }

        if ($this->relationLoaded('periode') && $this->periode) {
            $data['periode'] = [
                'id' => $this->periode->id,
                'numero' => $this->periode->numero,
                'libelle' => $this->periode->libelle,
                'coefficient' => (float) $this->periode->coefficient,
            ];
        }

        if ($this->relationLoaded('sessionExamenBlanc') && $this->sessionExamenBlanc) {
            $data['session_examen_blanc'] = [
                'id' => $this->sessionExamenBlanc->id,
                'nom' => $this->sessionExamenBlanc->nom,
                'date_debut' => $this->sessionExamenBlanc->date_debut?->format('Y-m-d'),
                'date_fin' => $this->sessionExamenBlanc->date_fin?->format('Y-m-d'),
            ];
        }

        if ($this->relationLoaded('enseignant') && $this->enseignant) {
            $data['enseignant'] = [
                'id' => $this->enseignant->id,
                'nom' => $this->enseignant->nom,
                'prenoms' => $this->enseignant->prenoms,
                'specialite' => $this->enseignant->specialite,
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
