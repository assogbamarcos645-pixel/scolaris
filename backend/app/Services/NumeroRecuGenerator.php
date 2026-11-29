<?php

namespace App\Services;

use App\Models\AnneeScolaire;
use App\Models\SequenceRecu;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class NumeroRecuGenerator
{
    /**
     * Génère de manière atomique un numéro séquentiel de reçu au format REC-ANNEE-00001
     * unique par établissement et par année scolaire.
     * Le numéro n'est jamais réutilisé, même après annulation.
     */
    public function generer(int $etablissementId, AnneeScolaire $anneeScolaire): string
    {
        return DB::transaction(function () use ($etablissementId, $anneeScolaire): string {
            $anneeDebut = (int) CarbonImmutable::parse($anneeScolaire->date_debut)->year;

            $sequence = SequenceRecu::where('etablissement_id', $etablissementId)
                ->where('annee_scolaire_id', $anneeScolaire->id)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = SequenceRecu::create([
                    'etablissement_id' => $etablissementId,
                    'annee_scolaire_id' => $anneeScolaire->id,
                    'annee' => $anneeDebut,
                    'dernier_numero' => 0,
                ]);

                $sequence = SequenceRecu::where('id', $sequence->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $prochainNumero = ((int) $sequence->dernier_numero) + 1;
            $sequence->update([
                'dernier_numero' => $prochainNumero,
            ]);

            return sprintf('REC-%04d-%05d', $anneeDebut, $prochainNumero);
        });
    }
}
