<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ParentResource extends JsonResource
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
            'etablissement_id' => $this->etablissement_id,
            'user_id' => $this->user_id,
            'nom' => $this->nom,
            'prenoms' => $this->prenoms,
            'telephone' => $this->telephone,
            'email' => $this->email,
            'profession' => $this->profession,
            'adresse' => $this->adresse,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];

        if ($this->pivot) {
            $data['pivot'] = [
                'lien' => $this->pivot->lien,
                'est_contact_principal' => (bool) $this->pivot->est_contact_principal,
            ];
            $data['lien'] = $this->pivot->lien;
            $data['est_contact_principal'] = (bool) $this->pivot->est_contact_principal;
        }

        if ($this->relationLoaded('eleves')) {
            $data['eleves'] = EleveResource::collection($this->eleves)->resolve($request);
        }

        return $data;
    }
}
