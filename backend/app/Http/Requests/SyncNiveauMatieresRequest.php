<?php

namespace App\Http\Requests;

use App\Models\Niveau;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncNiveauMatieresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $niveau = $this->route('niveau');
        $etablissementId = $niveau instanceof Niveau
            ? $niveau->etablissement_id
            : $this->user()?->etablissement_id;

        return [
            'matieres' => ['required', 'array'],
            'matieres.*.matiere_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('matieres', 'id')
                    ->where(fn ($query) => $query->where('etablissement_id', $etablissementId)),
            ],
            'matieres.*.coefficient' => ['required', 'numeric', 'gt:0', 'max:99.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'matieres.required' => 'La liste des matières est obligatoire.',
            'matieres.array' => 'Le champ matières doit être un tableau.',
            'matieres.*.matiere_id.required' => 'L\'identifiant de la matière est obligatoire.',
            'matieres.*.matiere_id.integer' => 'L\'identifiant de la matière doit être un entier.',
            'matieres.*.matiere_id.distinct' => 'Chaque matière ne peut être associée qu\'une seule fois au même niveau.',
            'matieres.*.matiere_id.exists' => 'L\'une des matières sélectionnées est introuvable dans cet établissement.',
            'matieres.*.coefficient.required' => 'Le coefficient est obligatoire pour chaque matière.',
            'matieres.*.coefficient.numeric' => 'Le coefficient doit être un nombre.',
            'matieres.*.coefficient.gt' => 'Le coefficient doit être strictement supérieur à 0.',
            'matieres.*.coefficient.max' => 'Le coefficient ne peut pas dépasser 99,99.',
        ];
    }
}
