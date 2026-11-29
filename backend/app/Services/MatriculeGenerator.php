<?php

namespace App\Services;

use App\Models\AnneeScolaire;
use App\Models\Eleve;
use App\Models\SequenceMatricule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class MatriculeGenerator
{
    /**
     * Génère et attribue un matricule unique au format {ANNEE}-{SEQUENCE sur 5 chiffres} (ex: 2026-00001)
     * pour la première inscription d'un élève.
     * Si l'élève possède déjà un matricule, le conserve tel quel.
     */
    public function genererPourEleve(Eleve $eleve, AnneeScolaire $anneeScolaire): string
    {
        if (! empty($eleve->matricule)) {
            return (string) $eleve->matricule;
        }

        return DB::transaction(function () use ($eleve, $anneeScolaire): string {
            $eleveVerrouille = Eleve::withoutGlobalScopes()
                ->where('id', $eleve->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! empty($eleveVerrouille->matricule)) {
                $eleve->matricule = $eleveVerrouille->matricule;

                return (string) $eleveVerrouille->matricule;
            }

            $anneeDebut = (int) CarbonImmutable::parse($anneeScolaire->date_debut)->year;
            $etablissementId = (int) $eleveVerrouille->etablissement_id;

            $sequence = SequenceMatricule::where('etablissement_id', $etablissementId)
                ->where('annee', $anneeDebut)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = SequenceMatricule::create([
                    'etablissement_id' => $etablissementId,
                    'annee' => $anneeDebut,
                    'dernier_numero' => 0,
                ]);

                $sequence = SequenceMatricule::where('id', $sequence->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $prochainNumero = ((int) $sequence->dernier_numero) + 1;
            $sequence->update([
                'dernier_numero' => $prochainNumero,
            ]);

            $matricule = sprintf('%04d-%05d', $anneeDebut, $prochainNumero);

            $eleveVerrouille->update([
                'matricule' => $matricule,
            ]);

            $eleve->matricule = $matricule;

            return $matricule;
        });
    }
}
