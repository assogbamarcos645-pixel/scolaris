<?php

namespace App\Http\Requests;

use App\Enums\Sexe;
use App\Models\Eleve;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEleveRequest extends FormRequest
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
        $eleve = $this->route('eleve');
        $eleveId = $eleve instanceof Eleve ? $eleve->id : $eleve;
        $etablissementId = $eleve instanceof Eleve
            ? $eleve->etablissement_id
            : $this->user()?->etablissement_id;

        return [
            'matricule' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('eleves', 'matricule')
                    ->where(fn ($query) => $query->where('etablissement_id', $etablissementId))
                    ->ignore($eleveId),
            ],
            'nom' => ['sometimes', 'required', 'string', 'max:100'],
            'prenoms' => ['sometimes', 'required', 'string', 'max:150'],
            'sexe' => ['sometimes', 'required', 'string', Rule::enum(Sexe::class)],
            'date_naissance' => ['sometimes', 'required', 'date'],
            'lieu_naissance' => ['sometimes', 'required', 'string', 'max:120'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'photo_path' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'matricule.max' => 'Le matricule ne doit pas dépasser 50 caractères.',
            'matricule.unique' => 'Ce matricule est déjà attribué à un élève de cet établissement.',
            'nom.required' => 'Le nom de l\'élève est obligatoire.',
            'nom.max' => 'Le nom de l\'élève ne doit pas dépasser 100 caractères.',
            'prenoms.required' => 'Les prénoms de l\'élève sont obligatoires.',
            'prenoms.max' => 'Les prénoms de l\'élève ne doivent pas dépasser 150 caractères.',
            'sexe.required' => 'Le sexe de l\'élève est obligatoire.',
            'sexe.enum' => 'Le sexe doit être « M » ou « F ».',
            'date_naissance.required' => 'La date de naissance est obligatoire.',
            'date_naissance.date' => 'La date de naissance doit être une date valide.',
            'lieu_naissance.required' => 'Le lieu de naissance est obligatoire.',
            'lieu_naissance.max' => 'Le lieu de naissance ne doit pas dépasser 120 caractères.',
            'adresse.max' => 'L\'adresse ne doit pas dépasser 255 caractères.',
            'photo_path.max' => 'Le chemin de la photo ne doit pas dépasser 255 caractères.',
        ];
    }
}
