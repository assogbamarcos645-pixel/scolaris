<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNiveauRequest extends FormRequest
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
            'libelle' => [
                'required',
                'string',
                'max:50',
                Rule::unique('niveaux', 'libelle')
                    ->where(fn ($query) => $query->where('etablissement_id', $etablissementId)),
            ],
            'ordre' => ['required', 'integer', 'min:1'],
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
            'libelle.required' => 'Le libellé du niveau est obligatoire.',
            'libelle.max' => 'Le libellé du niveau ne doit pas dépasser 50 caractères.',
            'libelle.unique' => 'Ce niveau existe déjà dans cet établissement.',
            'ordre.required' => 'L\'ordre du niveau est obligatoire.',
            'ordre.integer' => 'L\'ordre du niveau doit être un entier.',
            'ordre.min' => 'L\'ordre du niveau doit être supérieur ou égal à 1.',
        ];
    }
}
