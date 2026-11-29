<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMatiereRequest extends FormRequest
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
                'max:100',
                Rule::unique('matieres', 'libelle')
                    ->where(fn ($query) => $query->where('etablissement_id', $etablissementId)),
            ],
            'code' => ['nullable', 'string', 'max:20'],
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
            'libelle.required' => 'Le libellé de la matière est obligatoire.',
            'libelle.max' => 'Le libellé de la matière ne doit pas dépasser 100 caractères.',
            'libelle.unique' => 'Cette matière existe déjà dans cet établissement.',
            'code.max' => 'Le code de la matière ne doit pas dépasser 20 caractères.',
        ];
    }
}
