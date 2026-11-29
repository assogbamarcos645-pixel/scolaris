<?php

namespace App\Http\Requests;

use App\Models\SessionExamenBlanc;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSessionExamenBlancRequest extends FormRequest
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
        $session = $this->route('sessions_examens_blanc') ?? $this->route('session_examen_blanc') ?? $this->route('session');
        $etablissementId = $session instanceof SessionExamenBlanc
            ? $session->etablissement_id
            : $this->user()?->etablissement_id;

        $dateDebut = $this->input('date_debut', $session instanceof SessionExamenBlanc ? $session->date_debut?->format('Y-m-d') : null);

        return [
            'annee_scolaire_id' => [
                'sometimes',
                'integer',
                Rule::exists('annees_scolaires', 'id')
                    ->where(fn ($query) => $query->where('etablissement_id', $etablissementId)),
            ],
            'nom' => ['sometimes', 'required', 'string', 'max:150'],
            'date_debut' => ['sometimes', 'required', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:'.($dateDebut ?? 'date_debut')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'annee_scolaire_id.exists' => 'L\'année scolaire sélectionnée est invalide pour cet établissement.',
            'nom.required' => 'Le nom de la session d\'examen blanc est obligatoire.',
            'nom.max' => 'Le nom ne doit pas dépasser 150 caractères.',
            'date_debut.required' => 'La date de début est obligatoire.',
            'date_debut.date' => 'La date de début doit être une date valide.',
            'date_fin.date' => 'La date de fin doit être une date valide.',
            'date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
        ];
    }
}
