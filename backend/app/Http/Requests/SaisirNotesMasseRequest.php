<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaisirNotesMasseRequest extends FormRequest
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
            'motif' => ['nullable', 'string', 'max:255'],
            'notes' => ['required', 'array', 'min:1'],
            'notes.*.eleve_id' => ['required', 'integer', 'distinct'],
            'notes.*.valeur' => ['present', 'nullable', 'numeric'],
            'notes.*.absent' => ['sometimes', 'boolean'],
            'notes.*.observation' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motif.max' => 'Le motif ne doit pas dépasser 255 caractères.',
            'notes.required' => 'Le tableau des notes est obligatoire.',
            'notes.array' => 'Le champ notes doit être un tableau.',
            'notes.min' => 'Au moins une note doit être fournie.',
            'notes.*.eleve_id.required' => 'L\'identifiant de l\'élève est obligatoire pour chaque ligne.',
            'notes.*.eleve_id.integer' => 'L\'identifiant de l\'élève doit être un entier.',
            'notes.*.eleve_id.distinct' => 'Un même élève ne peut pas apparaître plusieurs fois dans la saisie.',
            'notes.*.valeur.present' => 'Le champ valeur doit être présent (même si null en cas d\'absence).',
            'notes.*.valeur.numeric' => 'La note doit être un nombre.',
            'notes.*.absent.boolean' => 'Le champ absent doit être un booléen.',
            'notes.*.observation.max' => 'L\'observation ne doit pas dépasser 255 caractères.',
        ];
    }
}
