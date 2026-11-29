<?php

namespace App\Http\Requests;

use App\Enums\Sexe;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEnseignantRequest extends FormRequest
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
            'nom' => ['sometimes', 'required', 'string', 'max:100'],
            'prenoms' => ['sometimes', 'required', 'string', 'max:150'],
            'sexe' => ['sometimes', 'required', 'string', Rule::enum(Sexe::class)],
            'telephone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'specialite' => ['nullable', 'string', 'max:120'],
            'date_embauche' => ['nullable', 'date'],
            'actif' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom de l\'enseignant est obligatoire.',
            'nom.max' => 'Le nom de l\'enseignant ne doit pas dépasser 100 caractères.',
            'prenoms.required' => 'Les prénoms de l\'enseignant sont obligatoires.',
            'prenoms.max' => 'Les prénoms de l\'enseignant ne doivent pas dépasser 150 caractères.',
            'sexe.required' => 'Le sexe de l\'enseignant est obligatoire.',
            'sexe.enum' => 'Le sexe doit être « M » ou « F ».',
            'telephone.max' => 'Le numéro de téléphone ne doit pas dépasser 30 caractères.',
            'email.email' => 'L\'adresse e-mail doit être valide.',
            'email.max' => 'L\'adresse e-mail ne doit pas dépasser 255 caractères.',
            'specialite.max' => 'La spécialité ne doit pas dépasser 120 caractères.',
            'date_embauche.date' => 'La date d\'embauche doit être une date valide.',
            'actif.boolean' => 'Le champ actif doit être un booléen.',
        ];
    }
}
