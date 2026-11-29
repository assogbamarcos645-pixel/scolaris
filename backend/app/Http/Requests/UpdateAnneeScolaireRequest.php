<?php

namespace App\Http\Requests;

use App\Enums\RegimePeriode;
use App\Models\AnneeScolaire;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAnneeScolaireRequest extends FormRequest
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
        $annee = $this->route('annee_scolaire');
        $anneeId = $annee instanceof AnneeScolaire ? $annee->id : $annee;
        $etablissementId = $annee instanceof AnneeScolaire
            ? $annee->etablissement_id
            : $this->user()?->etablissement_id;

        return [
            'libelle' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('annees_scolaires', 'libelle')
                    ->where(fn ($query) => $query->where('etablissement_id', $etablissementId))
                    ->ignore($anneeId),
            ],
            'date_debut' => ['sometimes', 'required', 'date'],
            'date_fin' => ['sometimes', 'required', 'date'],
            'regime' => ['sometimes', 'required', 'string', Rule::enum(RegimePeriode::class)],
            'est_courante' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Vérifie que date_fin est toujours postérieure à date_debut, même en mise à jour partielle.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $annee = $this->route('annee_scolaire');
            if (! $annee instanceof AnneeScolaire) {
                return;
            }

            $debutRaw = $this->input('date_debut', $annee->date_debut?->format('Y-m-d'));
            $finRaw = $this->input('date_fin', $annee->date_fin?->format('Y-m-d'));

            if ($debutRaw && $finRaw) {
                $debut = CarbonImmutable::parse($debutRaw)->startOfDay();
                $fin = CarbonImmutable::parse($finRaw)->startOfDay();

                if ($fin->lte($debut)) {
                    $validator->errors()->add(
                        'date_fin',
                        'La date de fin doit être postérieure à la date de début.'
                    );
                }
            }
        });
    }

    /**
     * Messages d'erreur personnalisés en français.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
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
