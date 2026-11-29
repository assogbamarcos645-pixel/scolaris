<?php

namespace App\Http\Requests;

use App\Enums\TypeAbsence;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AppelAbsenceRequest extends FormRequest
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
            'date' => ['required', 'date'],
            'matiere_id' => ['nullable', 'integer'],
            'absences' => ['required', 'array', 'min:1'],
            'absences.*.eleve_id' => ['required', 'integer'],
            'absences.*.type' => ['required', 'string', Rule::enum(TypeAbsence::class)],
            'absences.*.duree_minutes' => ['nullable', 'integer', 'min:1', 'max:480'],
            'absences.*.motif' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.required' => 'La date de l\'appel est obligatoire.',
            'date.date' => 'La date de l\'appel doit être une date valide.',
            'absences.required' => 'La liste des élèves absents ou en retard est obligatoire.',
            'absences.array' => 'Les absences doivent être fournies sous forme de tableau.',
            'absences.min' => 'Au moins une absence ou un retard doit être renseigné pour l\'appel.',
            'absences.*.eleve_id.required' => 'L\'identifiant de l\'élève est obligatoire pour chaque ligne.',
            'absences.*.eleve_id.integer' => 'L\'identifiant de l\'élève doit être un entier.',
            'absences.*.type.required' => 'Le type d\'absence est obligatoire.',
            'absences.*.type.enum' => 'Le type doit être « absence » ou « retard ».',
            'absences.*.duree_minutes.integer' => 'La durée en minutes doit être un entier.',
            'absences.*.duree_minutes.min' => 'La durée en minutes doit être supérieure ou égale à 1.',
            'absences.*.duree_minutes.max' => 'La durée en minutes ne peut pas dépasser 480 minutes.',
            'absences.*.motif.max' => 'Le motif ne peut pas dépasser 255 caractères.',
        ];
    }
}
