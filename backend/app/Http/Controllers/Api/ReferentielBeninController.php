<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GrilleCoefficientsBeninService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferentielBeninController extends Controller
{
    public function __construct(
        private readonly GrilleCoefficientsBeninService $grilleService
    ) {}

    /**
     * GET /api/referentiel/coefficients-benin
     * Retourne la grille officielle des coefficients du secondaire général au Bénin (Arrêté MESTFP 2024).
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'reference' => 'Arrêté n°029/089/MESTFP du 6 mai 2024 — Enseignement Secondaire Général (République du Bénin)',
            'formule' => 'Moyenne générale = Σ(moyenne de la matière × coefficient) ÷ Σ(coefficients)',
            'series' => GrilleCoefficientsBeninService::SERIES_SECOND_CYCLE,
            'matieres' => $this->grilleService->catalogueMatieres(),
            'niveaux' => $this->grilleService->catalogueNiveaux(),
            'grille' => $this->grilleService->grilleOfficielle(),
        ]);
    }

    /**
     * POST /api/referentiel/coefficients-benin/appliquer
     * Initialise ou met à jour les niveaux, matières et coefficients officiels 2024 pour l'établissement.
     */
    public function appliquer(Request $request): JsonResponse
    {
        $user = $request->user();
        $etablissementId = (int) ($request->input('etablissement_id') ?: $user?->etablissement_id);

        if ($etablissementId <= 0) {
            return response()->json([
                'message' => 'Veuillez préciser un établissement cible.',
            ], 422);
        }

        $stats = $this->grilleService->appliquerPourEtablissement($etablissementId);

        return response()->json([
            'message' => 'Grille officielle des coefficients du Bénin (Arrêté 2024) appliquée avec succès.',
            'data' => $stats,
        ]);
    }
}
