<?php

namespace App\Services;

use App\Enums\TypeDocument;
use App\Models\AnneeScolaire;
use App\Models\SequenceDocument;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class NumeroDocumentGenerator
{
    /**
     * Génère de manière atomique un numéro séquentiel de document officiel
     * (CS-2026-00001, AI-2026-00001, CT-2026-00001)
     * unique par établissement, type de document et année scolaire.
     */
    public function generer(int $etablissementId, AnneeScolaire $anneeScolaire, TypeDocument $type): string
    {
        return DB::transaction(function () use ($etablissementId, $anneeScolaire, $type): string {
            $anneeDebut = (int) CarbonImmutable::parse($anneeScolaire->date_debut)->year;

            $sequence = SequenceDocument::where('etablissement_id', $etablissementId)
                ->where('annee_scolaire_id', $anneeScolaire->id)
                ->where('type', $type->value)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = SequenceDocument::create([
                    'etablissement_id' => $etablissementId,
                    'annee_scolaire_id' => $anneeScolaire->id,
                    'type' => $type->value,
                    'annee' => $anneeDebut,
                    'dernier_numero' => 0,
                ]);

                $sequence = SequenceDocument::where('id', $sequence->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $prochainNumero = ((int) $sequence->dernier_numero) + 1;
            $sequence->update([
                'dernier_numero' => $prochainNumero,
            ]);

            return sprintf('%s-%04d-%05d', $type->prefixe(), $anneeDebut, $prochainNumero);
        });
    }
}
