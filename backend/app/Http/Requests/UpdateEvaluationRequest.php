<?php

namespace App\Http\Requests;

use App\Enums\StatutEvaluation;
use App\Enums\TypeEvaluation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEvaluationRequest extends FormRequest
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
            'type' => ['sometimes', 'required', 'string', Rule::enum(TypeEvaluation::class)],
            'titre' => ['nullable', 'string', 'max:150'],
            'date_evaluation' => ['sometimes', 'required', 'date'],
            'bareme' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:100'],
            'statut' => ['sometimes', 'required', 'string', Rule::enum(StatutEvaluation::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Le type d\'évaluation est obligatoire.',
            'type.enum' => 'Le type d\'évaluation doit être « interrogation » ou « devoir ».',
            'titre.max' => 'Le titre de l\'évaluation ne doit pas dépasser 150 caractères.',
            'date_evaluation.required' => 'La date de l\'évaluation est obligatoire.',
            'date_evaluation.date' => 'La date de l\'évaluation doit être une date valide.',
            'bareme.required' => 'Le barème est obligatoire.',
            'bareme.numeric' => 'Le barème doit être un nombre.',
            'bareme.gt' => 'Le barème doit être strictement supérieur à 0.',
            'bareme.max' => 'Le barème ne peut pas dépasser 100.',
            'statut.required' => 'Le statut de l\'évaluation est obligatoire.',
            'statut.enum' => 'Le statut de l\'évaluation doit être : brouillon, validee ou publiee.',
        ];
    }
}
