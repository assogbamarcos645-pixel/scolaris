<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAnneeScolaireRequest;
use App\Http\Requests\UpdateAnneeScolaireRequest;
use App\Http\Requests\UpdatePeriodesRequest;
use App\Models\AnneeScolaire;
use App\Models\Periode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnneeScolaireController extends Controller
{
    /**
     * Liste paginée des années scolaires de l'établissement (ou toutes pour un admin).
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $annees = AnneeScolaire::query()
            ->with('periodes')
            ->orderByDesc('date_debut')
            ->paginate($perPage);

        return response()->json($annees);
    }

    /**
     * Crée une année scolaire, génère automatiquement ses périodes (2 ou 3 selon le régime)
     * et garantit l'unicité de l'année courante par établissement.
     */
    public function store(StoreAnneeScolaireRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $annee = DB::transaction(function () use ($validated, $request): AnneeScolaire {
            $etablissementId = $validated['etablissement_id'] ?? $request->user()?->etablissement_id;
            $estCourante = (bool) ($validated['est_courante'] ?? false);

            if ($estCourante) {
                AnneeScolaire::withoutGlobalScopes()
                    ->where('etablissement_id', $etablissementId)
                    ->where('est_courante', true)
                    ->update(['est_courante' => false]);
            }

            $annee = AnneeScolaire::create([
                'etablissement_id' => $etablissementId,
                'libelle' => $validated['libelle'],
                'date_debut' => $validated['date_debut'],
                'date_fin' => $validated['date_fin'],
                'regime' => $validated['regime'],
                'est_courante' => $estCourante,
            ]);

            $annee->genererPeriodesParDefaut();

            return $annee;
        });

        return response()->json($annee->fresh(['periodes']), 201);
    }

    /**
     * Affiche le détail d'une année scolaire avec ses périodes.
     */
    public function show(AnneeScolaire $annee_scolaire): JsonResponse
    {
        return response()->json($annee_scolaire->load('periodes'));
    }

    /**
     * Met à jour une année scolaire.
     */
    public function update(UpdateAnneeScolaireRequest $request, AnneeScolaire $annee_scolaire): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $annee_scolaire): void {
            if (! empty($validated['est_courante'])) {
                AnneeScolaire::withoutGlobalScopes()
                    ->where('etablissement_id', $annee_scolaire->etablissement_id)
                    ->where('id', '!=', $annee_scolaire->id)
                    ->where('est_courante', true)
                    ->update(['est_courante' => false]);
            }

            $annee_scolaire->update($validated);
        });

        return response()->json($annee_scolaire->fresh(['periodes']));
    }

    /**
     * Supprime une année scolaire si elle ne contient pas encore de classes.
     */
    public function destroy(AnneeScolaire $annee_scolaire): JsonResponse
    {
        if ($annee_scolaire->contientDesClasses()) {
            return response()->json([
                'message' => 'Impossible de supprimer cette année scolaire car elle contient déjà des classes.',
            ], 422);
        }

        $annee_scolaire->delete();

        return response()->json([
            'message' => 'Année scolaire supprimée avec succès.',
        ]);
    }

    /**
     * Active une année scolaire comme année courante de son établissement.
     */
    public function activer(AnneeScolaire $annee_scolaire): JsonResponse
    {
        $annee_scolaire->activer();

        return response()->json($annee_scolaire->fresh(['periodes']));
    }

    /**
     * Retourne les périodes d'une année scolaire.
     */
    public function periodes(AnneeScolaire $annee_scolaire): JsonResponse
    {
        return response()->json($annee_scolaire->periodes()->get());
    }

    /**
     * Met à jour les périodes d'une année scolaire après validation des dates et non-chevauchement.
     */
    public function updatePeriodes(UpdatePeriodesRequest $request, AnneeScolaire $annee_scolaire): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $annee_scolaire): void {
            foreach ($validated['periodes'] as $periodeData) {
                Periode::withoutGlobalScopes()->updateOrCreate(
                    [
                        'annee_scolaire_id' => $annee_scolaire->id,
                        'numero' => $periodeData['numero'],
                    ],
                    [
                        'etablissement_id' => $annee_scolaire->etablissement_id,
                        'libelle' => $periodeData['libelle'],
                        'date_debut' => $periodeData['date_debut'],
                        'date_fin' => $periodeData['date_fin'],
                        'coefficient' => $periodeData['coefficient'],
                    ]
                );
            }
        });

        return response()->json($annee_scolaire->periodes()->get());
    }
}
