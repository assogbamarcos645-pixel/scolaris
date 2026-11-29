<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Enums\Sexe;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreEnseignantRequest extends FormRequest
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
        $creerCompte = (bool) $this->boolean('creer_compte');

        return [
            'etablissement_id' => [
                $isAdmin && ! $user?->etablissement_id ? 'required' : 'sometimes',
                'integer',
                'exists:etablissements,id',
            ],
            'nom' => ['required', 'string', 'max:100'],
            'prenoms' => ['required', 'string', 'max:150'],
            'sexe' => ['required', 'string', Rule::enum(Sexe::class)],
            'telephone' => ['nullable', 'string', 'max:30'],
            'email' => [
                $creerCompte ? 'required' : 'nullable',
                'string',
                'email',
                'max:255',
            ],
            'specialite' => ['nullable', 'string', 'max:120'],
            'date_embauche' => ['nullable', 'date'],
            'actif' => ['sometimes', 'boolean'],
            'creer_compte' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Vérifie que l'adresse e-mail n'est pas déjà utilisée dans users lorsque creer_compte est activé.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->boolean('creer_compte')) {
                $email = (string) $this->input('email', '');
                if ($email !== '' && User::where('email', $email)->exists()) {
                    $validator->errors()->add(
                        'email',
                        'Cette adresse e-mail est déjà utilisée par un compte utilisateur.'
                    );
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'etablissement_id.required' => 'L\'identifiant de l\'établissement est obligatoire.',
            'etablissement_id.exists' => 'L\'établissement sélectionné est introuvable.',
            'nom.required' => 'Le nom de l\'enseignant est obligatoire.',
            'nom.max' => 'Le nom de l\'enseignant ne doit pas dépasser 100 caractères.',
            'prenoms.required' => 'Les prénoms de l\'enseignant sont obligatoires.',
            'prenoms.max' => 'Les prénoms de l\'enseignant ne doivent pas dépasser 150 caractères.',
            'sexe.required' => 'Le sexe de l\'enseignant est obligatoire.',
            'sexe.enum' => 'Le sexe doit être « M » ou « F ».',
            'telephone.max' => 'Le numéro de téléphone ne doit pas dépasser 30 caractères.',
            'email.required' => 'L\'adresse e-mail est obligatoire pour créer un compte utilisateur.',
            'email.email' => 'L\'adresse e-mail doit être valide.',
            'email.max' => 'L\'adresse e-mail ne doit pas dépasser 255 caractères.',
            'specialite.max' => 'La spécialité ne doit pas dépasser 120 caractères.',
            'date_embauche.date' => 'La date d\'embauche doit être une date valide.',
            'actif.boolean' => 'Le champ actif doit être un booléen.',
            'creer_compte.boolean' => 'Le champ creer_compte doit être un booléen.',
        ];
    }
}
