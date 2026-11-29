<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Enums\StatutEvaluation;
use App\Enums\TypeEvaluation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEvaluationRequest extends FormRequest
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
        $user = $this->user();
        $isEnseignant = $user && $user->hasRole(Role::ENSEIGNANT);

        return [
            'periode_id' => ['required', 'integer'],
            'classe_id' => ['required', 'integer'],
            'matiere_id' => ['required', 'integer'],
            'enseignant_id' => [
                $isEnseignant ? 'sometimes' : 'sometimes',
                'nullable',
                'integer',
            ],
            'type' => ['required', 'string', Rule::enum(TypeEvaluation::class)],
            'titre' => ['nullable', 'string', 'max:150'],
            'date_evaluation' => ['required', 'date'],
            'bareme' => ['sometimes', 'numeric', 'gt:0', 'max:100'],
            'statut' => ['sometimes', 'string', Rule::enum(StatutEvaluation::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'periode_id.required' => 'La période est obligatoire.',
            'periode_id.integer' => 'L\'identifiant de la période doit être un entier.',
            'classe_id.required' => 'La classe est obligatoire.',
            'classe_id.integer' => 'L\'identifiant de la classe doit être un entier.',
            'matiere_id.required' => 'La matière est obligatoire.',
            'matiere_id.integer' => 'L\'identifiant de la matière doit être un entier.',
            'enseignant_id.integer' => 'L\'identifiant de l\'enseignant doit être un entier.',
            'type.required' => 'Le type d\'évaluation est obligatoire.',
            'type.enum' => 'Le type d\'évaluation doit être « interrogation » ou « devoir ».',
            'titre.max' => 'Le titre de l\'évaluation ne doit pas dépasser 150 caractères.',
            'date_evaluation.required' => 'La date de l\'évaluation est obligatoire.',
            'date_evaluation.date' => 'La date de l\'évaluation doit être une date valide.',
            'bareme.numeric' => 'Le barème doit être un nombre.',
            'bareme.gt' => 'Le barème doit être strictement supérieur à 0.',
            'bareme.max' => 'Le barème ne peut pas dépasser 100.',
            'statut.enum' => 'Le statut de l\'évaluation doit être : brouillon, validee ou publiee.',
        ];
    }
}
