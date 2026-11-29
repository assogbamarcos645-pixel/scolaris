<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdatePeriodesRequest extends FormRequest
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
        return [
            'periodes' => ['required', 'array', 'min:2', 'max:3'],
            'periodes.*.numero' => ['required', 'integer', 'between:1,3', 'distinct'],
            'periodes.*.libelle' => ['required', 'string', 'max:50'],
            'periodes.*.date_debut' => ['required', 'date'],
            'periodes.*.date_fin' => ['required', 'date'],
            'periodes.*.coefficient' => ['required', 'numeric', 'gt:0'],
        ];
    }

    /**
     * Vérifie que chaque période a date_fin > date_debut et qu'aucune période ne chevauche une autre.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $periodes = $this->input('periodes', []);
            if (! is_array($periodes)) {
                return;
            }

            $parsed = [];

            foreach ($periodes as $index => $periode) {
                $debut = CarbonImmutable::parse($periode['date_debut'])->startOfDay();
                $fin = CarbonImmutable::parse($periode['date_fin'])->startOfDay();

                if ($fin->lte($debut)) {
                    $validator->errors()->add(
                        "periodes.{$index}.date_fin",
                        'La date de fin de chaque période doit être postérieure à sa date de début.'
                    );
                }

                $parsed[] = [
                    'index' => $index,
                    'numero' => (int) $periode['numero'],
                    'debut' => $debut,
                    'fin' => $fin,
                ];
            }

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            usort($parsed, static fn (array $a, array $b): int => $a['debut'] <=> $b['debut']);

            for ($i = 1, $count = count($parsed); $i < $count; $i++) {
                $precedente = $parsed[$i - 1];
                $courante = $parsed[$i];

                if ($courante['debut']->lte($precedente['fin'])) {
                    $validator->errors()->add(
                        "periodes.{$courante['index']}.date_debut",
                        'Les périodes d\'une même année scolaire ne doivent pas se chevaucher.'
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
            'periodes.required' => 'La liste des périodes est obligatoire.',
            'periodes.array' => 'Le champ périodes doit être un tableau.',
            'periodes.min' => 'Une année scolaire doit comporter au moins 2 périodes.',
            'periodes.max' => 'Une année scolaire ne peut pas comporter plus de 3 périodes.',
            'periodes.*.numero.required' => 'Le numéro de période est obligatoire.',
            'periodes.*.numero.integer' => 'Le numéro de période doit être un entier.',
            'periodes.*.numero.between' => 'Le numéro de période doit être compris entre 1 et 3.',
            'periodes.*.numero.distinct' => 'Chaque période doit avoir un numéro unique.',
            'periodes.*.libelle.required' => 'Le libellé de la période est obligatoire.',
            'periodes.*.libelle.max' => 'Le libellé de la période ne doit pas dépasser 50 caractères.',
            'periodes.*.date_debut.required' => 'La date de début de la période est obligatoire.',
            'periodes.*.date_debut.date' => 'La date de début de la période doit être une date valide.',
            'periodes.*.date_fin.required' => 'La date de fin de la période est obligatoire.',
            'periodes.*.date_fin.date' => 'La date de fin de la période doit être une date valide.',
            'periodes.*.coefficient.required' => 'Le coefficient de la période est obligatoire.',
            'periodes.*.coefficient.numeric' => 'Le coefficient de la période doit être un nombre.',
            'periodes.*.coefficient.gt' => 'Le coefficient de la période doit être strictement positif.',
        ];
    }
}
