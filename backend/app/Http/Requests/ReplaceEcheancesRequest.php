<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReplaceEcheancesRequest extends FormRequest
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
            'echeances' => ['required', 'array', 'min:1'],
            'echeances.*.libelle' => ['required', 'string', 'max:100'],
            'echeances.*.montant' => ['required', 'integer', 'min:1'],
            'echeances.*.date_limite' => ['required', 'date'],
            'echeances.*.ordre' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'echeances.required' => 'La liste des échéances est obligatoire.',
            'echeances.array' => 'Les échéances doivent être fournies sous forme de tableau.',
            'echeances.min' => 'Au moins une échéance doit être définie.',
            'echeances.*.libelle.required' => 'Le libellé de chaque échéance est obligatoire.',
            'echeances.*.montant.required' => 'Le montant de chaque échéance est obligatoire.',
            'echeances.*.montant.integer' => 'Le montant de l\'échéance doit être un entier en FCFA.',
            'echeances.*.montant.min' => 'Le montant de l\'échéance doit être supérieur à 0.',
            'echeances.*.date_limite.required' => 'La date limite de l\'échéance est obligatoire.',
            'echeances.*.date_limite.date' => 'La date limite doit être une date valide.',
        ];
    }
}
