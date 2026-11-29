<?php

namespace App\Http\Requests;

use App\Models\ParentEleve;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateParentRequest extends FormRequest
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
        $parent = $this->route('parent');
        $etablissementId = $parent instanceof ParentEleve
            ? $parent->etablissement_id
            : $this->user()?->etablissement_id;

        return [
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where(fn ($query) => $query->where('etablissement_id', $etablissementId)),
            ],
            'nom' => ['sometimes', 'required', 'string', 'max:100'],
            'prenoms' => ['sometimes', 'required', 'string', 'max:150'],
            'telephone' => ['sometimes', 'required', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'profession' => ['nullable', 'string', 'max:120'],
            'adresse' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.exists' => 'Le compte utilisateur sélectionné est introuvable dans cet établissement.',
            'nom.required' => 'Le nom du parent est obligatoire.',
            'nom.max' => 'Le nom du parent ne doit pas dépasser 100 caractères.',
            'prenoms.required' => 'Les prénoms du parent sont obligatoires.',
            'prenoms.max' => 'Les prénoms du parent ne doivent pas dépasser 150 caractères.',
            'telephone.required' => 'Le numéro de téléphone du parent est obligatoire.',
            'telephone.max' => 'Le numéro de téléphone ne doit pas dépasser 30 caractères.',
            'email.email' => 'L\'adresse e-mail du parent doit être valide.',
            'email.max' => 'L\'adresse e-mail ne doit pas dépasser 255 caractères.',
            'profession.max' => 'La profession ne doit pas dépasser 120 caractères.',
            'adresse.max' => 'L\'adresse ne doit pas dépasser 255 caractères.',
        ];
    }
}
