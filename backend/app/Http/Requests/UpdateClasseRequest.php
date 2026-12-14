<?php

namespace App\Http\Requests;

use App\Models\Classe;
use App\Services\GrilleCoefficientsBeninService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClasseRequest extends FormRequest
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
        $classe = $this->route('classe');
        $classeId = $classe instanceof Classe ? $classe->id : $classe;
        $etablissementId = $classe instanceof Classe
            ? $classe->etablissement_id
            : $this->user()?->etablissement_id;
        $anneeScolaireId = $this->input(
            'annee_scolaire_id',
            $classe instanceof Classe ? $classe->annee_scolaire_id : null
        );

        return [
            'annee_scolaire_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('annees_scolaires', 'id')
                    ->where(fn ($query) => $query->where('etablissement_id', $etablissementId)),
            ],
            'niveau_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('niveaux', 'id')
                    ->where(fn ($query) => $query->where('etablissement_id', $etablissementId)),
            ],
            'serie' => ['nullable', 'string', Rule::in(GrilleCoefficientsBeninService::SERIES_SECOND_CYCLE)],
            'libelle' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('classes', 'libelle')
                    ->where(fn ($query) => $query->where('annee_scolaire_id', $anneeScolaireId))
                    ->ignore($classeId),
            ],
            'effectif_max' => ['nullable', 'integer', 'min:1'],
            'est_classe_examen' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'annee_scolaire_id.required' => 'L\'année scolaire est obligatoire.',
            'annee_scolaire_id.exists' => 'L\'année scolaire sélectionnée est invalide pour cet établissement.',
            'niveau_id.required' => 'Le niveau est obligatoire.',
            'niveau_id.exists' => 'Le niveau sélectionné est invalide pour cet établissement.',
            'libelle.required' => 'Le libellé de la classe est obligatoire.',
            'libelle.max' => 'Le libellé de la classe ne doit pas dépasser 50 caractères.',
            'libelle.unique' => 'Une classe avec ce libellé existe déjà pour cette année scolaire.',
            'effectif_max.integer' => 'L\'effectif maximum doit être un entier.',
            'effectif_max.min' => 'L\'effectif maximum doit être supérieur ou égal à 1.',
            'est_classe_examen.boolean' => 'Le champ est_classe_examen doit être un booléen.',
        ];
    }
}
