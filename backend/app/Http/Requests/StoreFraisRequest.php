<?php

namespace App\Http\Requests;

use App\Enums\TypeFrais;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFraisRequest extends FormRequest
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
        return [
            'annee_scolaire_id' => ['sometimes', 'nullable', 'integer'],
            'niveau_id' => ['nullable', 'integer'],
            'libelle' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', Rule::enum(TypeFrais::class)],
            'montant' => ['required', 'integer', 'min:1'],
            'obligatoire' => ['sometimes', 'boolean'],
            'echeances' => ['sometimes', 'array'],
            'echeances.*.libelle' => ['required_with:echeances', 'string', 'max:100'],
            'echeances.*.montant' => ['required_with:echeances', 'integer', 'min:1'],
            'echeances.*.date_limite' => ['required_with:echeances', 'date'],
            'echeances.*.ordre' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'libelle.required' => 'Le libellé du frais est obligatoire.',
            'libelle.max' => 'Le libellé ne doit pas dépasser 150 caractères.',
            'type.required' => 'Le type de frais est obligatoire.',
            'type.enum' => 'Le type de frais doit être « inscription », « scolarite » ou « autre ».',
            'montant.required' => 'Le montant est obligatoire.',
            'montant.integer' => 'Le montant doit être un entier en FCFA.',
            'montant.min' => 'Le montant doit être strictement supérieur à 0.',
            'obligatoire.boolean' => 'Le champ obligatoire doit être un booléen.',
            'echeances.array' => 'Les échéances doivent être fournies sous forme de tableau.',
            'echeances.*.libelle.required_with' => 'Le libellé de chaque échéance est obligatoire.',
            'echeances.*.montant.required_with' => 'Le montant de chaque échéance est obligatoire.',
            'echeances.*.montant.integer' => 'Le montant de l\'échéance doit être un entier en FCFA.',
            'echeances.*.montant.min' => 'Le montant de l\'échéance doit être supérieur à 0.',
            'echeances.*.date_limite.required_with' => 'La date limite de l\'échéance est obligatoire.',
            'echeances.*.date_limite.date' => 'La date limite doit être une date valide.',
        ];
    }
}
