<?php

namespace App\Http\Requests;

use App\Enums\ModePaiement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaiementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'eleve_id' => ['required', 'integer', 'exists:eleves,id'],
            'frais_id' => ['required', 'integer', 'exists:frais,id'],
            'echeance_id' => ['nullable', 'integer', 'exists:echeances,id'],
            'montant' => ['required', 'integer', 'min:1'],
            'mode' => ['required', 'string', Rule::enum(ModePaiement::class)],
            'reference' => ['nullable', 'string', 'max:255'],
            'date_paiement' => ['nullable', 'date'],
        ];
    }

    /**
     * Custom messages for validation errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'eleve_id.required' => "L'identifiant de l'élève est obligatoire.",
            'frais_id.required' => 'Le frais scolaire est obligatoire.',
            'montant.required' => 'Le montant du paiement est obligatoire.',
            'montant.min' => 'Le montant du paiement doit être supérieur à 0 FCFA.',
            'mode.required' => 'Le mode de paiement est obligatoire.',
        ];
    }
}
