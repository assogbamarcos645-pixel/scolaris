<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRemiseRequest extends FormRequest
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
            'frais_id' => ['nullable', 'integer'],
            'montant' => ['required', 'integer', 'min:1'],
            'motif' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'montant.required' => 'Le montant de la remise est obligatoire.',
            'montant.integer' => 'Le montant de la remise doit être un entier en FCFA.',
            'montant.min' => 'Le montant de la remise doit être supérieur à 0.',
            'motif.required' => 'Le motif de la remise est obligatoire.',
            'motif.min' => 'Le motif doit contenir au moins 3 caractères.',
            'motif.max' => 'Le motif ne peut pas dépasser 255 caractères.',
        ];
    }
}
