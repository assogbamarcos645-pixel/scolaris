<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NoteHistoriqueResource extends JsonResource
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
            'note_id' => $this->note_id,
            'ancienne_valeur' => $this->ancienne_valeur !== null ? (float) $this->ancienne_valeur : null,
            'nouvelle_valeur' => $this->nouvelle_valeur !== null ? (float) $this->nouvelle_valeur : null,
            'ancien_absent' => (bool) $this->ancien_absent,
            'nouvel_absent' => (bool) $this->nouvel_absent,
            'modifie_par' => $this->modifie_par,
            'motif' => $this->motif,
            'created_at' => $this->created_at,
        ];

        if ($this->relationLoaded('auteurModification') && $this->auteurModification) {
            $data['auteur_modification'] = [
                'id' => $this->auteurModification->id,
                'name' => $this->auteurModification->name,
                'email' => $this->auteurModification->email,
            ];
        }

        return $data;
    }
}
