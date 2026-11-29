<?php

namespace App\Http\Requests;

use App\Enums\TypeInscription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReinscriptionMasseRequest extends FormRequest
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
            'classe_source_id' => ['required', 'integer'],
            'classe_cible_id' => ['required', 'integer', 'different:classe_source_id'],
            'eleve_ids' => ['sometimes', 'nullable', 'array'],
            'eleve_ids.*' => ['integer', 'distinct'],
            'type' => [
                'sometimes',
                'required',
                'string',
                Rule::in([TypeInscription::REINSCRIPTION->value, TypeInscription::REDOUBLEMENT->value]),
            ],
            'date_inscription' => ['sometimes', 'nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'classe_source_id.required' => 'La classe source est obligatoire.',
            'classe_source_id.integer' => 'L\'identifiant de la classe source doit être un entier.',
            'classe_cible_id.required' => 'La classe cible est obligatoire.',
            'classe_cible_id.integer' => 'L\'identifiant de la classe cible doit être un entier.',
            'classe_cible_id.different' => 'La classe cible doit être différente de la classe source.',
            'eleve_ids.array' => 'Le champ eleve_ids doit être un tableau d\'identifiants.',
            'eleve_ids.*.integer' => 'Chaque identifiant d\'élève doit être un entier.',
            'eleve_ids.*.distinct' => 'Les identifiants d\'élèves ne doivent pas contenir de doublons.',
            'type.in' => 'Le type de réinscription en masse doit être « reinscription » ou « redoublement ».',
            'date_inscription.date' => 'La date d\'inscription doit être une date valide.',
        ];
    }
}
