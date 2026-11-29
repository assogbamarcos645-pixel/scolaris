<?php

namespace App\Http\Requests;

use App\Enums\RegimePeriode;
use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnneeScolaireRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $isAdmin = $user && $user->hasRole(Role::ADMIN);
        $etablissementId = $isAdmin
            ? $this->input('etablissement_id', $user?->etablissement_id)
            : $user?->etablissement_id;

        return [
            'etablissement_id' => [
                $isAdmin && ! $user?->etablissement_id ? 'required' : 'sometimes',
                'integer',
                'exists:etablissements,id',
            ],
            'libelle' => [
                'required',
                'string',
                'max:50',
                Rule::unique('annees_scolaires', 'libelle')
                    ->where(fn ($query) => $query->where('etablissement_id', $etablissementId)),
            ],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after:date_debut'],
            'regime' => ['required', 'string', Rule::enum(RegimePeriode::class)],
            'est_courante' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Messages d'erreur personnalisés en français.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'etablissement_id.required' => 'L\'identifiant de l\'établissement est obligatoire.',
            'etablissement_id.exists' => 'L\'établissement sélectionné est introuvable.',
            'libelle.required' => 'Le libellé de l\'année scolaire est obligatoire.',
            'libelle.max' => 'Le libellé ne doit pas dépasser 50 caractères.',
            'libelle.unique' => 'Une année scolaire avec ce libellé existe déjà dans cet établissement.',
            'date_debut.required' => 'La date de début est obligatoire.',
            'date_debut.date' => 'La date de début doit être une date valide.',
            'date_fin.required' => 'La date de fin est obligatoire.',
            'date_fin.date' => 'La date de fin doit être une date valide.',
            'date_fin.after' => 'La date de fin doit être postérieure à la date de début.',
            'regime.required' => 'Le régime de l\'année scolaire est obligatoire.',
            'regime.enum' => 'Le régime doit être « semestriel » ou « trimestriel ».',
            'est_courante.boolean' => 'Le champ est_courante doit être un booléen.',
        ];
    }
}
