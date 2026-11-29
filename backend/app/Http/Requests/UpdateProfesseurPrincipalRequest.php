<?php

namespace App\Http\Requests;

use App\Models\Affectation;
use App\Models\Classe;
use App\Models\Enseignant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateProfesseurPrincipalRequest extends FormRequest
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
            'professeur_principal_id' => ['present', 'nullable', 'integer'],
        ];
    }

    /**
     * Vérifie que l'enseignant appartient au même établissement, est actif,
     * et possède au moins une affectation dans cette classe.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $profId = $this->input('professeur_principal_id');
            if ($profId === null) {
                return;
            }

            $classe = $this->route('classe');
            if (! $classe instanceof Classe) {
                return;
            }

            $enseignant = Enseignant::withoutGlobalScopes()
                ->where('id', (int) $profId)
                ->where('etablissement_id', $classe->etablissement_id)
                ->first();

            if (! $enseignant) {
                $validator->errors()->add(
                    'professeur_principal_id',
                    'L\'enseignant sélectionné est introuvable dans cet établissement.'
                );

                return;
            }

            if (! $enseignant->actif) {
                $validator->errors()->add(
                    'professeur_principal_id',
                    'Un enseignant inactif ne peut pas être désigné professeur principal.'
                );

                return;
            }

            $intervientDansLaClasse = Affectation::withoutGlobalScopes()
                ->where('classe_id', $classe->id)
                ->where('enseignant_id', $enseignant->id)
                ->exists();

            if (! $intervientDansLaClasse) {
                $validator->errors()->add(
                    'professeur_principal_id',
                    'L\'enseignant doit avoir au moins une affectation dans cette classe pour en être le professeur principal.'
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'professeur_principal_id.present' => 'Le champ professeur_principal_id doit être présent (même si null).',
            'professeur_principal_id.integer' => 'L\'identifiant du professeur principal doit être un entier.',
        ];
    }
}
