<?php

namespace App\Http\Requests;

use App\Enums\TypeFrais;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFraisRequest extends FormRequest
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
            'niveau_id' => ['nullable', 'integer'],
            'libelle' => ['sometimes', 'required', 'string', 'max:150'],
            'type' => ['sometimes', 'required', 'string', Rule::enum(TypeFrais::class)],
            'montant' => ['sometimes', 'required', 'integer', 'min:1'],
            'obligatoire' => ['sometimes', 'boolean'],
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
        ];
    }
}
