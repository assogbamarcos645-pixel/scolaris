<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRemiseRequest;
use App\Http\Resources\RemiseResource;
use App\Models\AnneeScolaire;
use App\Models\Eleve;
use App\Models\Frais;
use App\Models\Remise;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RemiseController extends Controller
{
    /**
     * GET /api/eleves/{eleve}/remises
     * Liste des remises accordées à un élève.
     */
    public function index(Request $request, Eleve $eleve): AnonymousResourceCollection
    {
        $query = Remise::where('eleve_id', $eleve->id)
            ->with(['frais', 'accordeePar', 'anneeScolaire']);

        if ($request->filled('annee_scolaire_id')) {
            $query->where('annee_scolaire_id', (int) $request->query('annee_scolaire_id'));
        }

        $remises = $query->orderByDesc('id')->get();

        return RemiseResource::collection($remises);
    }

    /**
     * POST /api/eleves/{eleve}/remises
     * Accorde une remise à un élève sur un frais ou sur la scolarité globale.
     * Règle : une remise ne peut pas dépasser le montant dû.
     * Rôles : directeur, admin.
     */
    public function store(StoreRemiseRequest $request, Eleve $eleve): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $etablissementId = $eleve->etablissement_id;

        // Détermination de l'année scolaire
        $anneeScolaireId = $validated['annee_scolaire_id'] ?? null;
        if (! $anneeScolaireId) {
            $anneeCourante = AnneeScolaire::where('etablissement_id', $etablissementId)
                ->where('est_courante', true)
                ->first();
            $anneeScolaireId = $anneeCourante?->id;
        }

        if (! $anneeScolaireId) {
            return response()->json([
                'message' => 'Aucune année scolaire active trouvée pour cet établissement.',
            ], 422);
        }

        $montantRemise = (int) $validated['montant'];

        // Calcul du montant dû maximal applicable
        if (! empty($validated['frais_id'])) {
            $frais = Frais::where('etablissement_id', $etablissementId)
                ->findOrFail((int) $validated['frais_id']);

            $montantFrais = (int) $frais->montant;

            // Remises déjà accordées sur ce frais spécifique
            $remisesExistantes = (int) Remise::where('eleve_id', $eleve->id)
                ->where('frais_id', $frais->id)
                ->where('annee_scolaire_id', $anneeScolaireId)
                ->sum('montant');

            $resteDu = max($montantFrais - $remisesExistantes, 0);

            if ($montantRemise > $resteDu) {
                return response()->json([
                    'message' => 'Le montant de la remise (' . number_format($montantRemise, 0, ',', ' ') . ' FCFA) dépasse le montant restant dû sur ce frais (' . number_format($resteDu, 0, ',', ' ') . ' FCFA).',
                    'errors' => [
                        'montant' => ['La remise ne peut pas dépasser le montant restant dû (' . $resteDu . ' FCFA).'],
                    ],
                ], 422);
            }
        } else {
            // Remise globale sur les frais obligatoires de l'année pour l'élève
            // Trouvons l'inscription de l'élève pour connaître sa classe et son niveau
            $inscription = $eleve->inscriptions()
                ->where('annee_scolaire_id', $anneeScolaireId)
                ->where('statut', 'active')
                ->first();

            $niveauId = $inscription?->classe?->niveau_id;

            $totalFraisDus = (int) Frais::where('etablissement_id', $etablissementId)
                ->where('annee_scolaire_id', $anneeScolaireId)
                ->where('obligatoire', true)
                ->where(function ($q) use ($niveauId) {
                    $q->whereNull('niveau_id');
                    if ($niveauId) {
                        $q->orWhere('niveau_id', $niveauId);
                    }
                })
                ->sum('montant');

            $totalRemisesExistantes = (int) Remise::where('eleve_id', $eleve->id)
                ->where('annee_scolaire_id', $anneeScolaireId)
                ->sum('montant');

            $resteGlobalDu = max($totalFraisDus - $totalRemisesExistantes, 0);

            if ($totalFraisDus > 0 && $montantRemise > $resteGlobalDu) {
                return response()->json([
                    'message' => 'Le montant de la remise (' . number_format($montantRemise, 0, ',', ' ') . ' FCFA) dépasse le montant global restant dû (' . number_format($resteGlobalDu, 0, ',', ' ') . ' FCFA).',
                    'errors' => [
                        'montant' => ['La remise ne peut pas dépasser le montant global dû (' . $resteGlobalDu . ' FCFA).'],
                    ],
                ], 422);
            }
        }

        $remise = Remise::create([
            'etablissement_id' => $etablissementId,
            'eleve_id' => $eleve->id,
            'annee_scolaire_id' => $anneeScolaireId,
            'frais_id' => $validated['frais_id'] ?? null,
            'montant' => $montantRemise,
            'motif' => $validated['motif'],
            'accordee_par_user_id' => $user->id,
        ]);

        return (new RemiseResource($remise->load(['frais', 'accordeePar'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * DELETE /api/eleves/{eleve}/remises/{remise}
     * Annule une remise accordée.
     * Rôles : directeur, admin.
     */
    public function destroy(Eleve $eleve, Remise $remise): JsonResponse
    {
        if ((int) $remise->eleve_id !== (int) $eleve->id) {
            abort(404, 'Cette remise n\'appartient pas à l\'élève spécifié.');
        }

        $remise->delete();

        return response()->json([
            'message' => 'Remise annulée avec succès.',
        ]);
    }
}
