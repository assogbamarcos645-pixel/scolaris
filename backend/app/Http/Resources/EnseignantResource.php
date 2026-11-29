<?php

namespace App\Http\Resources;

use App\Enums\Sexe;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnseignantResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $sexeValue = $this->sexe instanceof Sexe ? $this->sexe->value : $this->sexe;

        $affectationsCount = $this->affectations_count
            ?? ($this->relationLoaded('affectations') ? $this->affectations->count() : $this->affectations()->count());

        $data = [
            'id' => $this->id,
            'etablissement_id' => $this->etablissement_id,
            'user_id' => $this->user_id,
            'nom' => $this->nom,
            'prenoms' => $this->prenoms,
            'sexe' => $sexeValue,
            'telephone' => $this->telephone,
            'email' => $this->email,
            'specialite' => $this->specialite,
            'date_embauche' => $this->date_embauche?->format('Y-m-d'),
            'actif' => (bool) $this->actif,
            'affectations_count' => (int) $affectationsCount,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];

        if ($this->relationLoaded('affectations')) {
            $data['affectations'] = AffectationResource::collection($this->affectations)->resolve($request);
        }

        return $data;
    }
}
