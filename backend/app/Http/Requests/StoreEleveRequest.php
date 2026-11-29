<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Enums\Sexe;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEleveRequest extends FormRequest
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
            'matricule' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('eleves', 'matricule')
                    ->where(fn ($query) => $query->where('etablissement_id', $etablissementId)),
            ],
            'nom' => ['required', 'string', 'max:100'],
            'prenoms' => ['required', 'string', 'max:150'],
            'sexe' => ['required', 'string', Rule::enum(Sexe::class)],
            'date_naissance' => ['required', 'date'],
            'lieu_naissance' => ['required', 'string', 'max:120'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'photo_path' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'etablissement_id.required' => 'L\'identifiant de l\'établissement est obligatoire.',
            'etablissement_id.exists' => 'L\'établissement sélectionné est introuvable.',
            'matricule.max' => 'Le matricule ne doit pas dépasser 50 caractères.',
            'matricule.unique' => 'Ce matricule est déjà attribué à un élève de cet établissement.',
            'nom.required' => 'Le nom de l\'élève est obligatoire.',
            'nom.max' => 'Le nom de l\'élève ne doit pas dépasser 100 caractères.',
            'prenoms.required' => 'Les prénoms de l\'élève sont obligatoires.',
            'prenoms.max' => 'Les prénoms de l\'élève ne doivent pas dépasser 150 caractères.',
            'sexe.required' => 'Le sexe de l\'élève est obligatoire.',
            'sexe.enum' => 'Le sexe doit être « M » ou « F ».',
            'date_naissance.required' => 'La date de naissance est obligatoire.',
            'date_naissance.date' => 'La date de naissance doit être une date valide.',
            'lieu_naissance.required' => 'Le lieu de naissance est obligatoire.',
            'lieu_naissance.max' => 'Le lieu de naissance ne doit pas dépasser 120 caractères.',
            'adresse.max' => 'L\'adresse ne doit pas dépasser 255 caractères.',
            'photo_path.max' => 'Le chemin de la photo ne doit pas dépasser 255 caractères.',
        ];
    }
}
