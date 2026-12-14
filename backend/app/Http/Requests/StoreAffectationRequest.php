<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Matiere;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

class StoreAffectationRequest extends FormRequest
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

        return [
            'etablissement_id' => [
                $isAdmin && ! $user?->etablissement_id ? 'required' : 'sometimes',
                'integer',
                'exists:etablissements,id',
            ],
            'annee_scolaire_id' => ['required', 'integer'],
            'enseignant_id' => ['required', 'integer'],
            'classe_id' => ['required', 'integer'],
            'matiere_id' => ['required', 'integer'],
            'ajouter_au_programme' => ['sometimes', 'boolean'],
            'coefficient' => ['sometimes', 'numeric', 'min:0.5', 'max:20'],
        ];
    }

    /**
     * Applique les règles métier d'affectation :
     * a) enseignant, classe, matière et année doivent appartenir à l'établissement courant ;
     * b) la matière doit être au programme du niveau de la classe (matiere_niveau) ;
     * c) unicité (année, classe, matière) ;
     * d) l'enseignant doit être actif.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $user = $this->user();
            $isAdmin = $user && $user->hasRole(Role::ADMIN);
            $etablissementId = $isAdmin
                ? (int) $this->input('etablissement_id', $user?->etablissement_id)
                : (int) $user?->etablissement_id;

            $anneeId = (int) $this->input('annee_scolaire_id');
            $enseignantId = (int) $this->input('enseignant_id');
            $classeId = (int) $this->input('classe_id');
            $matiereId = (int) $this->input('matiere_id');

            $annee = AnneeScolaire::withoutGlobalScopes()
                ->where('id', $anneeId)
                ->where('etablissement_id', $etablissementId)
                ->first();

            if (! $annee) {
                $validator->errors()->add(
                    'annee_scolaire_id',
                    'L\'année scolaire sélectionnée n\'appartient pas à cet établissement.'
                );
            }

            $enseignant = Enseignant::withoutGlobalScopes()
                ->where('id', $enseignantId)
                ->where('etablissement_id', $etablissementId)
                ->first();

            if (! $enseignant) {
                $validator->errors()->add(
                    'enseignant_id',
                    'L\'enseignant sélectionné n\'appartient pas à cet établissement.'
                );
            } elseif (! $enseignant->actif) {
                $validator->errors()->add(
                    'enseignant_id',
                    'Impossible d\'affecter un enseignant inactif.'
                );
            }

            $classe = Classe::withoutGlobalScopes()
                ->where('id', $classeId)
                ->where('etablissement_id', $etablissementId)
                ->first();

            if (! $classe) {
                $validator->errors()->add(
                    'classe_id',
                    'La classe sélectionnée n\'appartient pas à cet établissement.'
                );
            } elseif ($annee && (int) $classe->annee_scolaire_id !== (int) $annee->id) {
                $validator->errors()->add(
                    'classe_id',
                    'La classe sélectionnée n\'appartient pas à l\'année scolaire indiquée.'
                );
            }

            $matiere = Matiere::withoutGlobalScopes()
                ->where('id', $matiereId)
                ->where('etablissement_id', $etablissementId)
                ->first();

            if (! $matiere) {
                $validator->errors()->add(
                    'matiere_id',
                    'La matière sélectionnée n\'appartient pas à cet établissement.'
                );
            }

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            // b) Matière au programme du niveau (et série) de la classe, sauf si ajout explicite au programme
            if (! $this->boolean('ajouter_au_programme')) {
                $auProgramme = DB::table('matiere_niveau')
                    ->where('niveau_id', $classe->niveau_id)
                    ->where('matiere_id', $matiere->id)
                    ->when(! empty($classe->serie), function ($q) use ($classe) {
                        $hasSerieRows = DB::table('matiere_niveau')
                            ->where('niveau_id', $classe->niveau_id)
                            ->where('serie', $classe->serie)
                            ->exists();
                        if ($hasSerieRows) {
                            $q->where('serie', $classe->serie);
                        } else {
                            $q->whereNull('serie');
                        }
                    })
                    ->exists();

                if (! $auProgramme) {
                    $validator->errors()->add(
                        'matiere_id',
                        'Cette matière n\'est pas au programme du niveau de la classe sélectionnée.'
                    );

                    return;
                }
            }

            // c) Unicité (année, classe, matière)
            $dejaAffectee = Affectation::withoutGlobalScopes()
                ->where('annee_scolaire_id', $annee->id)
                ->where('classe_id', $classe->id)
                ->where('matiere_id', $matiere->id)
                ->exists();

            if ($dejaAffectee) {
                $validator->errors()->add(
                    'matiere_id',
                    'Un enseignant est déjà affecté à cette matière dans cette classe pour cette année scolaire.'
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
            'etablissement_id.required' => 'L\'identifiant de l\'établissement est obligatoire.',
            'etablissement_id.exists' => 'L\'établissement sélectionné est introuvable.',
            'annee_scolaire_id.required' => 'L\'année scolaire est obligatoire.',
            'annee_scolaire_id.integer' => 'L\'identifiant de l\'année scolaire doit être un entier.',
            'enseignant_id.required' => 'L\'enseignant est obligatoire.',
            'enseignant_id.integer' => 'L\'identifiant de l\'enseignant doit être un entier.',
            'classe_id.required' => 'La classe est obligatoire.',
            'classe_id.integer' => 'L\'identifiant de la classe doit être un entier.',
            'matiere_id.required' => 'La matière est obligatoire.',
            'matiere_id.integer' => 'L\'identifiant de la matière doit être un entier.',
        ];
    }
}
