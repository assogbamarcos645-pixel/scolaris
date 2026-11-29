<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Eleve;
use App\Models\NotificationEnvoi;
use App\Services\RelanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RelanceController extends Controller
{
    public function __construct(
        protected RelanceService $relanceService
    ) {}

    /**
     * POST /api/finances/relances
     * Envoi ou simulation de relances en masse pour les impayés.
     * Rôles : admin, directeur.
     */
    public function relancesEnMasse(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'annee_scolaire_id' => ['nullable', 'integer'],
            'classe_id' => ['nullable', 'integer'],
            'niveau_id' => ['nullable', 'integer'],
            'date' => ['nullable', 'date'],
            'dry_run' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $etablissementId = (int) $user->etablissement_id;
        $anneeScolaire = $this->resoudreAnneeScolaire($request, $etablissementId);

        if (! $anneeScolaire) {
            return response()->json([
                'message' => 'Aucune année scolaire active trouvée pour cet établissement.',
            ], 422);
        }

        $dryRun = $request->boolean('dry_run', false);

        $filtres = array_filter([
            'classe_id' => $validated['classe_id'] ?? null,
            'niveau_id' => $validated['niveau_id'] ?? null,
            'date' => $validated['date'] ?? null,
        ]);

        $resultat = $this->relanceService->envoyerRelancesEnMasse(
            $anneeScolaire,
            $filtres,
            $dryRun,
            $etablissementId
        );

        return response()->json([
            'message' => $dryRun ? 'Simulation des relances terminée.' : 'Relances traitées avec succès.',
            'data' => $resultat,
        ]);
    }

    /**
     * POST /api/eleves/{eleve}/relance
     * Envoi ou simulation d'une relance pour un élève spécifique.
     * Rôles : admin, directeur.
     */
    public function relanceEleve(Request $request, Eleve $eleve): JsonResponse
    {
        $user = $request->user();
        if ($eleve->etablissement_id !== $user->etablissement_id) {
            abort(404, 'Élève introuvable.');
        }

        $anneeScolaire = $this->resoudreAnneeScolaire($request, (int) $user->etablissement_id);

        if (! $anneeScolaire) {
            return response()->json([
                'message' => 'Aucune année scolaire active trouvée pour cet établissement.',
            ], 422);
        }

        $dryRun = $request->boolean('dry_run', false);

        $resultat = $this->relanceService->envoyerRelanceEleve(
            $eleve,
            $anneeScolaire,
            $dryRun
        );

        return response()->json([
            'message' => $dryRun ? 'Simulation de relance terminée.' : 'Relance traitée avec succès.',
            'data' => $resultat,
        ]);
    }

    /**
     * GET /api/finances/relances/historique
     * Historique paginé des envois et tentatives de notification de l'établissement.
     * Rôles : admin, directeur.
     */
    public function historique(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = NotificationEnvoi::query()
            ->where('etablissement_id', $user->etablissement_id);

        if ($request->filled('canal')) {
            $query->where('canal', $request->query('canal'));
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->query('statut'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        if ($request->filled('date_debut')) {
            $query->where('created_at', '>=', $request->query('date_debut'));
        }

        if ($request->filled('date_fin')) {
            $query->where('created_at', '<=', $request->query('date_fin'));
        }

        $perPage = $request->integer('per_page', 20);
        $historique = $query->with('notifiable')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json($historique);
    }

    /**
     * Résout l'année scolaire ciblée (paramètre ou courante).
     */
    private function resoudreAnneeScolaire(Request $request, int $etablissementId): ?AnneeScolaire
    {
        $anneeId = $request->input('annee_scolaire_id');

        if ($anneeId) {
            return AnneeScolaire::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->where('id', (int) $anneeId)
                ->first();
        }

        return AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('est_courante', true)
            ->first();
    }
}
