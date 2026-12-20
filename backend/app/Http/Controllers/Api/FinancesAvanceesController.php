<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatutInscription;
use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinancesAvanceesController extends Controller
{
    /**
     * GET /api/finances/previsions-tresorerie
     * Projette les encaissements attendus à 30, 60 et 90 jours en pondérant par le taux de recouvrement historique.
     */
    public function previsionsTresorerie(Request $request): JsonResponse
    {
        $etabId = (int) $request->user()->etablissement_id;
        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('est_courante', true)
            ->first();

        $totalEncaisse = (float) DB::table('paiements')
            ->where('etablissement_id', $etabId)
            ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->whereNull('annule_le')
            ->whereNull('deleted_at')
            ->sum('montant');

        // Montant théorique total attendu selon les frais & inscriptions actives
        $inscriptionsParNiveau = DB::table('inscriptions as i')
            ->join('classes as c', 'c.id', '=', 'i.classe_id')
            ->where('i.etablissement_id', $etabId)
            ->when($annee, fn ($q) => $q->where('i.annee_scolaire_id', $annee->id))
            ->where('i.statut', StatutInscription::ACTIVE->value)
            ->whereNull('i.deleted_at')
            ->select('c.niveau_id', DB::raw('COUNT(*) as nb'))
            ->groupBy('c.niveau_id')
            ->pluck('nb', 'niveau_id');

        $fraisList = DB::table('frais')
            ->where('etablissement_id', $etabId)
            ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->whereNull('deleted_at')
            ->get();

        $totalAttendu = 0.0;
        foreach ($fraisList as $f) {
            $nbEleves = $f->niveau_id
                ? (int) ($inscriptionsParNiveau[$f->niveau_id] ?? 0)
                : (int) $inscriptionsParNiveau->sum();
            $totalAttendu += (float) $f->montant * $nbEleves;
        }

        $resteARecouvrer = max(0.0, $totalAttendu - $totalEncaisse);
        $tauxRecouvrement = $totalAttendu > 0
            ? min(1.0, max(0.35, round($totalEncaisse / $totalAttendu, 2)))
            : 0.75;

        // Échéances à venir dans 30 / 60 / 90 jours
        $today = now()->toDateString();
        $horizons = [
            ['label' => '30 jours', 'jours' => 30, 'fin' => now()->addDays(30)->toDateString()],
            ['label' => '60 jours', 'jours' => 60, 'fin' => now()->addDays(60)->toDateString()],
            ['label' => '90 jours', 'jours' => 90, 'fin' => now()->addDays(90)->toDateString()],
        ];

        $projections = [];
        foreach ($horizons as $h) {
            $echeancesBrutes = (float) DB::table('echeances as ec')
                ->join('frais as f', 'f.id', '=', 'ec.frais_id')
                ->where('f.etablissement_id', $etabId)
                ->whereBetween('ec.date_limite', [$today, $h['fin']])
                ->sum('ec.montant');

            $elevesTotal = max(1, (int) $inscriptionsParNiveau->sum());
            $attenduHorizon = $echeancesBrutes > 0
                ? $echeancesBrutes * $elevesTotal
                : round($resteARecouvrer * ($h['jours'] / 90), 0);

            $projections[] = [
                'horizon' => $h['label'],
                'montant_theorique_fcfa' => (int) round($attenduHorizon),
                'montant_probable_fcfa' => (int) round($attenduHorizon * $tauxRecouvrement),
            ];
        }

        return response()->json([
            'total_attendu_fcfa' => (int) round($totalAttendu),
            'total_encaisse_fcfa' => (int) round($totalEncaisse),
            'reste_a_recouvrer_fcfa' => (int) round($resteARecouvrer),
            'taux_recouvrement_pct' => (int) round($tauxRecouvrement * 100),
            'projections' => $projections,
        ]);
    }
}
