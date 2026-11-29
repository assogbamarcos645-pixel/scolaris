<?php

namespace App\Http\Requests;

use App\Enums\TypeInscription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInscriptionRequest extends FormRequest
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
            'eleve_id' => ['required', 'integer'],
            'classe_id' => ['required', 'integer'],
            'annee_scolaire_id' => ['sometimes', 'nullable', 'integer'],
            'type' => ['sometimes', 'required', 'string', Rule::enum(TypeInscription::class)],
            'date_inscription' => ['sometimes', 'nullable', 'date'],
            'observations' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'eleve_id.required' => 'L\'élève est obligatoire.',
            'eleve_id.integer' => 'L\'identifiant de l\'élève doit être un entier.',
            'classe_id.required' => 'La classe est obligatoire.',
            'classe_id.integer' => 'L\'identifiant de la classe doit être un entier.',
            'annee_scolaire_id.integer' => 'L\'identifiant de l\'année scolaire doit être un entier.',
            'type.required' => 'Le type d\'inscription est obligatoire.',
            'type.enum' => 'Le type d\'inscription doit être : nouvelle, reinscription, redoublement ou transfert.',
            'date_inscription.date' => 'La date d\'inscription doit être une date valide.',
            'observations.max' => 'Les observations ne doivent pas dépasser 1000 caractères.',
        ];
    }
}
