<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Etablissement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AbonnementSaasController extends Controller
{
    public const PLANS = [
        'essai' => ['label' => 'Essai gratuit (30 jours)', 'montant' => 0, 'limite_eleves' => 150],
        'standard' => ['label' => 'Standard', 'montant' => 25000, 'limite_eleves' => 500],
        'professionnel' => ['label' => 'Professionnel', 'montant' => 50000, 'limite_eleves' => 1500],
        'etablissement' => ['label' => 'Établissement / Groupe', 'montant' => 95000, 'limite_eleves' => 10000],
    ];

    /**
     * GET /api/saas/mon-abonnement
     * Vue Directeur : plan actif, quota d'élèves et factures SaaS de son établissement.
     */
    public function monAbonnement(Request $request): JsonResponse
    {
        $etabId = (int) $request->user()->etablissement_id;
        $abo = $this->ensureAbonnement($etabId);

        $nbEleves = DB::table('eleves')->where('etablissement_id', $etabId)->whereNull('deleted_at')->count();
        $factures = DB::table('factures_saas')
            ->where('etablissement_id', $etabId)
            ->orderByDesc('created_at')
            ->limit(24)
            ->get();

        return response()->json([
            'abonnement' => $abo,
            'plan_info' => self::PLANS[$abo->plan] ?? self::PLANS['essai'],
            'nb_eleves_actuels' => $nbEleves,
            'factures' => $factures,
            'catalogue_plans' => self::PLANS,
        ]);
    }

    /**
     * GET /api/admin/abonnements
     * Vue Admin plateforme : liste tous les établissements avec leur plan SaaS & MRR.
     */
    public function indexAdmin(): JsonResponse
    {
        $etabs = Etablissement::withoutGlobalScopes()->orderBy('nom')->get();
        $items = [];
        $mrrTotal = 0;

        foreach ($etabs as $etab) {
            $abo = $this->ensureAbonnement($etab->id);
            $nbEleves = DB::table('eleves')->where('etablissement_id', $etab->id)->whereNull('deleted_at')->count();
            if ($abo->statut === 'actif') {
                $mrrTotal += (int) $abo->montant_mensuel_fcfa;
            }
            $factures = DB::table('factures_saas')
                ->where('etablissement_id', $etab->id)
                ->orderByDesc('created_at')
                ->limit(10)
                ->get();

            $items[] = [
                'etablissement_id' => $etab->id,
                'etablissement_nom' => $etab->nom,
                'etablissement_code' => $etab->code,
                'abonnement' => $abo,
                'nb_eleves' => $nbEleves,
                'factures' => $factures,
            ];
        }

        return response()->json([
            'data' => $items,
            'mrr_fcfa' => $mrrTotal,
            'catalogue_plans' => self::PLANS,
        ]);
    }

    /**
     * PUT /api/admin/etablissements/{etablissement}/abonnement
     */
    public function updatePlan(Request $request, Etablissement $etablissement): JsonResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', Rule::in(array_keys(self::PLANS))],
            'statut' => ['required', 'string', Rule::in(['essai', 'actif', 'suspendu', 'expire'])],
            'limite_eleves' => ['nullable', 'integer', 'min:10', 'max:50000'],
            'montant_mensuel_fcfa' => ['nullable', 'integer', 'min:0'],
            'date_fin' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $defaults = self::PLANS[$validated['plan']];
        $abo = $this->ensureAbonnement($etablissement->id);

        DB::table('abonnements_saas')->where('id', $abo->id)->update([
            'plan' => $validated['plan'],
            'statut' => $validated['statut'],
            'limite_eleves' => $validated['limite_eleves'] ?? $defaults['limite_eleves'],
            'montant_mensuel_fcfa' => $validated['montant_mensuel_fcfa'] ?? $defaults['montant'],
            'date_fin' => $validated['date_fin'] ?? $abo->date_fin,
            'notes' => $validated['notes'] ?? null,
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Abonnement SaaS mis à jour.',
            'data' => DB::table('abonnements_saas')->find($abo->id),
        ]);
    }

    /**
     * POST /api/admin/abonnements/{abonnementId}/factures
     */
    public function creerFacture(Request $request, int $abonnementId): JsonResponse
    {
        $abo = DB::table('abonnements_saas')->find($abonnementId);
        if (! $abo) {
            return response()->json(['message' => 'Abonnement introuvable.'], 404);
        }

        $validated = $request->validate([
            'periode_libelle' => ['required', 'string', 'max:100'],
            'montant_fcfa' => ['required', 'integer', 'min:0'],
            'date_echeance' => ['required', 'date'],
        ]);

        $numero = sprintf('FAC-%d-%s-%03d', $abo->etablissement_id, now()->format('Ym'), random_int(100, 999));

        $id = DB::table('factures_saas')->insertGetId([
            'etablissement_id' => $abo->etablissement_id,
            'abonnement_saas_id' => $abo->id,
            'numero' => $numero,
            'periode_libelle' => trim($validated['periode_libelle']),
            'montant_fcfa' => (int) $validated['montant_fcfa'],
            'statut' => 'en_attente',
            'date_echeance' => $validated['date_echeance'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => "Facture {$numero} émise.",
            'data' => DB::table('factures_saas')->find($id),
        ], 201);
    }

    /**
     * POST /api/admin/factures-saas/{factureId}/marquer-payee
     */
    public function marquerFacturePayee(int $factureId): JsonResponse
    {
        $facture = DB::table('factures_saas')->find($factureId);
        if (! $facture) {
            return response()->json(['message' => 'Facture introuvable.'], 404);
        }

        DB::table('factures_saas')->where('id', $factureId)->update([
            'statut' => 'payee',
            'payee_le' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Facture marquée comme payée.']);
    }

    private function ensureAbonnement(int $etabId): object
    {
        $abo = DB::table('abonnements_saas')->where('etablissement_id', $etabId)->first();
        if ($abo) {
            return $abo;
        }

        $id = DB::table('abonnements_saas')->insertGetId([
            'etablissement_id' => $etabId,
            'plan' => 'essai',
            'statut' => 'essai',
            'limite_eleves' => self::PLANS['essai']['limite_eleves'],
            'montant_mensuel_fcfa' => 0,
            'date_debut' => now()->toDateString(),
            'date_fin' => now()->addDays(30)->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('abonnements_saas')->find($id);
    }
}
