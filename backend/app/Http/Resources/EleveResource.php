<?php

namespace App\Http\Resources;

use App\Enums\Sexe;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class EleveResource extends JsonResource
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

        $data = [
            'id' => $this->id,
            'etablissement_id' => $this->etablissement_id,
            'user_id' => $this->user_id,
            'compte_email' => $this->whenLoaded('user', fn () => $this->user?->email),
            'matricule' => $this->matricule,
            'nom' => $this->nom,
            'prenoms' => $this->prenoms,
            'sexe' => $sexeValue,
            'date_naissance' => $this->date_naissance?->format('Y-m-d'),
            'lieu_naissance' => $this->lieu_naissance,
            'adresse' => $this->adresse,
            'photo_path' => $this->photo_path,
            'photo_url' => $this->photoDataUri()
                ?? ($this->photo_path ? Storage::disk(config('filesystems.default', 'public'))->url($this->photo_path) : null),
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

        if ($this->relationLoaded('parents')) {
            $data['parents'] = ParentResource::collection($this->parents)->resolve($request);
        }

        if ($this->relationLoaded('inscriptionCourante')) {
            $data['inscription_courante'] = $this->inscriptionCourante
                ? (new InscriptionResource($this->inscriptionCourante))->resolve($request)
                : null;
        }

        return $data;
    }
}
