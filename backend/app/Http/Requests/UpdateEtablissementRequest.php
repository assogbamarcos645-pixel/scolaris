<?php

namespace App\Http\Requests;

use App\Enums\TypeEtablissement;
use App\Models\Etablissement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEtablissementRequest extends FormRequest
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
        $etablissement = $this->route('etablissement');
        $etablissementId = $etablissement instanceof Etablissement ? $etablissement->id : $etablissement;

        return [
            'nom' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', 'string', Rule::enum(TypeEtablissement::class)],
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('etablissements', 'code')->ignore($etablissementId),
            ],
            'adresse' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'actif' => ['sometimes', 'boolean'],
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
            'nom.required' => 'Le nom de l\'établissement est obligatoire.',
            'nom.max' => 'Le nom de l\'établissement ne doit pas dépasser 255 caractères.',
            'type.required' => 'Le type d\'établissement est obligatoire.',
            'type.enum' => 'Le type d\'établissement doit être l\'une des valeurs suivantes : ceg, cpeg, lycee, autre.',
            'code.required' => 'Le code de l\'établissement est obligatoire.',
            'code.max' => 'Le code de l\'établissement ne doit pas dépasser 50 caractères.',
            'code.unique' => 'Ce code d\'établissement est déjà utilisé.',
            'adresse.max' => 'L\'adresse ne doit pas dépasser 255 caractères.',
            'telephone.max' => 'Le numéro de téléphone ne doit pas dépasser 30 caractères.',
            'email.email' => 'L\'adresse e-mail de l\'établissement doit être valide.',
            'email.max' => 'L\'adresse e-mail ne doit pas dépasser 255 caractères.',
            'actif.boolean' => 'Le champ actif doit être un booléen.',
        ];
    }
}
