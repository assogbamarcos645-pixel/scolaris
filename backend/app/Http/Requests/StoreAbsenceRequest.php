<?php

namespace App\Http\Requests;

use App\Enums\TypeAbsence;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAbsenceRequest extends FormRequest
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
            'date' => ['required', 'date'],
            'type' => ['required', 'string', Rule::enum(TypeAbsence::class)],
            'duree_minutes' => ['nullable', 'integer', 'min:1', 'max:480'],
            'matiere_id' => ['nullable', 'integer'],
            'motif' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'eleve_id.required' => 'L\'identifiant de l\'élève est obligatoire.',
            'eleve_id.integer' => 'L\'identifiant de l\'élève doit être un entier.',
            'classe_id.required' => 'L\'identifiant de la classe est obligatoire.',
            'classe_id.integer' => 'L\'identifiant de la classe doit être un entier.',
            'date.required' => 'La date est obligatoire.',
            'date.date' => 'La date fournie est invalide.',
            'type.required' => 'Le type d\'absence ou de retard est obligatoire.',
            'type.enum' => 'Le type doit être « absence » ou « retard ».',
            'duree_minutes.integer' => 'La durée en minutes doit être un entier.',
            'duree_minutes.min' => 'La durée en minutes doit être supérieure ou égale à 1.',
            'duree_minutes.max' => 'La durée en minutes ne peut pas dépasser 480 minutes (8 heures).',
            'motif.max' => 'Le motif ne peut pas dépasser 255 caractères.',
        ];
    }
}
