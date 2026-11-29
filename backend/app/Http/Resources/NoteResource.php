<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NoteResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'evaluation_id' => $this->evaluation_id,
            'eleve_id' => $this->eleve_id,
            'valeur' => $this->valeur !== null ? (float) $this->valeur : null,
            'absent' => (bool) $this->absent,
            'observation' => $this->observation,
            'saisi_par' => $this->saisi_par,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];

        if ($this->relationLoaded('eleve') && $this->eleve) {
            $data['eleve'] = [
                'id' => $this->eleve->id,
                'matricule' => $this->eleve->matricule,
                'nom' => $this->eleve->nom,
                'prenoms' => $this->eleve->prenoms,
            ];
        }

        if ($this->relationLoaded('evaluation') && $this->evaluation) {
            $data['evaluation'] = (new EvaluationResource($this->evaluation))->resolve($request);
        }

        return $data;
    }
}
