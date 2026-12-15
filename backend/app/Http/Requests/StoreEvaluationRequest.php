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
        $type = $this->input('type');

        return [
            'type' => [
                'required',
                'string',
                Rule::enum(TypeEvaluation::class),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === TypeEvaluation::COMPOSITION->value && $this->filled('classe_id')) {
                        $classe = \App\Models\Classe::withoutGlobalScopes()
                            ->with(['niveau' => fn ($q) => $q->withoutGlobalScopes()])
                            ->find((int) $this->input('classe_id'));
                        $libelleNiveau = strtoupper(trim((string) ($classe?->niveau?->libelle ?? '')));
                        if (! in_array($libelleNiveau, ['CI', 'CP', 'CE1', 'CE2', 'CM1', 'CM2'], true)) {
                            $fail('Le type composition est réservé aux classes du cycle primaire (CI à CM2).');
                        }
                    }
                },
            ],
            'periode_id' => [
                Rule::requiredIf(fn () => in_array($type, [
                    TypeEvaluation::INTERROGATION->value,
                    TypeEvaluation::DEVOIR->value,
                    TypeEvaluation::COMPOSITION->value,
                ])),
                'nullable',
                'integer',
                Rule::prohibitedIf(fn () => $type === TypeEvaluation::EXAMEN_BLANC->value),
            ],
            'session_examen_blanc_id' => [
                Rule::requiredIf(fn () => $type === TypeEvaluation::EXAMEN_BLANC->value),
                'nullable',
                'integer',
                Rule::prohibitedIf(fn () => in_array($type, [
                    TypeEvaluation::INTERROGATION->value,
                    TypeEvaluation::DEVOIR->value,
                    TypeEvaluation::COMPOSITION->value,
                ])),
            ],
            'classe_id' => ['required', 'integer'],
            'matiere_id' => ['required', 'integer'],
            'enseignant_id' => [
                $isEnseignant ? 'sometimes' : 'sometimes',
                'nullable',
                'integer',
            ],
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
            'periode_id.required' => 'La période est obligatoire pour les interrogations et devoirs.',
            'periode_id.integer' => 'L\'identifiant de la période doit être un entier.',
            'periode_id.prohibited' => 'La période ne doit pas être renseignée pour un examen blanc.',
            'session_examen_blanc_id.required' => 'La session d\'examen blanc est obligatoire pour un examen blanc.',
            'session_examen_blanc_id.integer' => 'L\'identifiant de la session d\'examen blanc doit être un entier.',
            'session_examen_blanc_id.prohibited' => 'La session d\'examen blanc ne doit pas être renseignée pour une interrogation ou un devoir.',
            'classe_id.required' => 'La classe est obligatoire.',
            'classe_id.integer' => 'L\'identifiant de la classe doit être un entier.',
            'matiere_id.required' => 'La matière est obligatoire.',
            'matiere_id.integer' => 'L\'identifiant de la matière doit être un entier.',
            'enseignant_id.integer' => 'L\'identifiant de l\'enseignant doit être un entier.',
            'type.required' => 'Le type d\'évaluation est obligatoire.',
            'type.enum' => 'Le type d\'évaluation doit être : interrogation, devoir ou examen_blanc.',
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
