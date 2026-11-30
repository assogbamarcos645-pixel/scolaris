<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Periode;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardDirecteurController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    /**
     * GET /api/dashboard/directeur
     * Synthèse globale du tableau de bord directeur.
     */
    public function index(Request $request): JsonResponse
    {
        $this->verifierAutorisation($request);

        $etablissementId = $this->resoudreEtablissementId($request);
        $annee = $this->resoudreAnnee($request, $etablissementId);
        $periode = $this->resoudrePeriode($request, $etablissementId, $annee);

        $data = $this->dashboardService->synthese($etablissementId, $annee, $periode);

        return response()->json([
            'message' => 'Tableau de bord directeur récupéré avec succès.',
            'data' => $data,
        ]);
    }

    /**
     * GET /api/dashboard/directeur/effectifs
     * KPIs des effectifs scolaires.
     */
    public function effectifs(Request $request): JsonResponse
    {
        $this->verifierAutorisation($request);

        $etablissementId = $this->resoudreEtablissementId($request);
        $annee = $this->resoudreAnnee($request, $etablissementId);

        $data = $this->dashboardService->effectifs($etablissementId, $annee);

        return response()->json([
            'data' => $data,
        ]);
    }

    /**
     * GET /api/dashboard/directeur/academique
     * KPIs académiques (moyennes et taux de réussite).
     */
    public function academique(Request $request): JsonResponse
    {
        $this->verifierAutorisation($request);

        $etablissementId = $this->resoudreEtablissementId($request);
        $annee = $this->resoudreAnnee($request, $etablissementId);
        $periode = $this->resoudrePeriode($request, $etablissementId, $annee);

        $data = $this->dashboardService->academique($etablissementId, $annee, $periode);

        return response()->json([
            'data' => $data,
        ]);
    }

    /**
     * GET /api/dashboard/directeur/assiduite
     * KPIs d'assiduité et absentéisme.
     */
    public function assiduite(Request $request): JsonResponse
    {
        $this->verifierAutorisation($request);

        $etablissementId = $this->resoudreEtablissementId($request);
        $annee = $this->resoudreAnnee($request, $etablissementId);
        $periode = $this->resoudrePeriode($request, $etablissementId, $annee);

        $data = $this->dashboardService->assiduite($etablissementId, $annee, $periode);

        return response()->json([
            'data' => $data,
        ]);
    }

    /**
     * GET /api/dashboard/directeur/finances
     * KPIs financiers et recouvrement.
     */
    public function finances(Request $request): JsonResponse
    {
        $this->verifierAutorisation($request);

        $etablissementId = $this->resoudreEtablissementId($request);
        $annee = $this->resoudreAnnee($request, $etablissementId);

        $data = $this->dashboardService->finances($etablissementId, $annee);

        return response()->json([
            'data' => $data,
        ]);
    }

    /**
     * GET /api/dashboard/directeur/bulletins
     * Suivi de la publication des bulletins scolaires.
     */
    public function bulletins(Request $request): JsonResponse
    {
        $this->verifierAutorisation($request);

        $etablissementId = $this->resoudreEtablissementId($request);
        $annee = $this->resoudreAnnee($request, $etablissementId);
        $periode = $this->resoudrePeriode($request, $etablissementId, $annee);

        $data = $this->dashboardService->bulletins($etablissementId, $annee, $periode);

        return response()->json([
            'data' => $data,
        ]);
    }

    /**
     * Vérifie que l'utilisateur est directeur ou administrateur.
     */
    protected function verifierAutorisation(Request $request): void
    {
        $user = $request->user();

        if (! $user) {
            abort(401, 'Non authentifié.');
        }

        if (! $user->hasRole(Role::ADMIN) && ! $user->hasRole(Role::DIRECTEUR)) {
            abort(403, 'Accès réservé au directeur et à l\'administrateur.');
        }
    }

    /**
     * Résout l'identifiant de l'établissement ciblée.
     */
    protected function resoudreEtablissementId(Request $request): int
    {
        $user = $request->user();

        if ($user->etablissement_id) {
            return (int) $user->etablissement_id;
        }

        if ($request->filled('etablissement_id')) {
            return (int) $request->input('etablissement_id');
        }

        abort(422, 'Le paramètre etablissement_id est obligatoire pour un administrateur non rattaché.');
    }

    /**
     * Résout l'année scolaire ciblée.
     */
    protected function resoudreAnnee(Request $request, int $etablissementId): ?AnneeScolaire
    {
        if ($request->filled('annee_scolaire_id')) {
            return AnneeScolaire::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->find((int) $request->input('annee_scolaire_id'));
        }

        return AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('est_courante', true)
            ->first();
    }

    /**
     * Résout la période ciblée.
     */
    protected function resoudrePeriode(Request $request, int $etablissementId, ?AnneeScolaire $annee): ?Periode
    {
        if ($request->filled('periode_id')) {
            return Periode::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->find((int) $request->input('periode_id'));
        }

        return $annee?->periodes()->orderBy('numero')->first();
    }
}
