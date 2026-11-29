<?php

namespace App\Http\Requests;

use App\Models\Matiere;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMatiereRequest extends FormRequest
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
        $matiere = $this->route('matiere');
        $matiereId = $matiere instanceof Matiere ? $matiere->id : $matiere;
        $etablissementId = $matiere instanceof Matiere
            ? $matiere->etablissement_id
            : $this->user()?->etablissement_id;

        return [
            'libelle' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('matieres', 'libelle')
                    ->where(fn ($query) => $query->where('etablissement_id', $etablissementId))
                    ->ignore($matiereId),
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
            'libelle.required' => 'Le libellé de la matière est obligatoire.',
            'libelle.max' => 'Le libellé de la matière ne doit pas dépasser 100 caractères.',
            'libelle.unique' => 'Cette matière existe déjà dans cet établissement.',
            'code.max' => 'Le code de la matière ne doit pas dépasser 20 caractères.',
        ];
    }
}
