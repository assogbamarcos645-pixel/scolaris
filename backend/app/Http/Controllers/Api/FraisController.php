<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReplaceEcheancesRequest;
use App\Http\Requests\StoreFraisRequest;
use App\Http\Requests\UpdateFraisRequest;
use App\Http\Resources\FraisResource;
use App\Models\AnneeScolaire;
use App\Models\Echeance;
use App\Models\Frais;
use App\Models\Niveau;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class FraisController extends Controller
{
    /**
     * GET /api/frais?annee_scolaire_id=&niveau_id=
     * Liste des frais de l'établissement avec filtres.
     * Rôles : directeur, admin.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $query = Frais::query()->with(['niveau', 'anneeScolaire', 'echeances']);

        if ($request->filled('annee_scolaire_id')) {
            $query->where('annee_scolaire_id', (int) $request->query('annee_scolaire_id'));
        }

        if ($request->filled('niveau_id')) {
            $query->where('niveau_id', (int) $request->query('niveau_id'));
        }

        $frais = $query->orderBy('libelle')->paginate($perPage);

        return FraisResource::collection($frais);
    }

    /**
     * POST /api/frais
     * Crée un frais et éventuellement son échéancier initial.
     * Rôles : directeur, admin.
     */
    public function store(StoreFraisRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $etablissementId = $user->etablissement_id;

        // Détermination de l'année scolaire (courante si non précisée)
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

        // Vérification niveau si précisé
        if (! empty($validated['niveau_id'])) {
            Niveau::where('etablissement_id', $etablissementId)
                ->findOrFail((int) $validated['niveau_id']);
        }

        // Si des échéances sont fournies, valider que la somme == montant
        if (! empty($validated['echeances'])) {
            $sommeEcheances = array_sum(array_column($validated['echeances'], 'montant'));
            if ((int) $sommeEcheances !== (int) $validated['montant']) {
                return response()->json([
                    'message' => 'La somme des échéances (' . number_format($sommeEcheances, 0, ',', ' ') . ' FCFA) doit être strictement égale au montant total du frais (' . number_format($validated['montant'], 0, ',', ' ') . ' FCFA).',
                    'errors' => [
                        'echeances' => ['La somme des échéances doit être égale au montant total du frais.'],
                    ],
                ], 422);
            }
        }

        $frais = DB::transaction(function () use ($validated, $etablissementId, $anneeScolaireId) {
            $nouveauFrais = Frais::create([
                'etablissement_id' => $etablissementId,
                'annee_scolaire_id' => $anneeScolaireId,
                'niveau_id' => $validated['niveau_id'] ?? null,
                'libelle' => $validated['libelle'],
                'type' => $validated['type'],
                'montant' => (int) $validated['montant'],
                'obligatoire' => $validated['obligatoire'] ?? true,
            ]);

            if (! empty($validated['echeances'])) {
                $ordre = 1;
                foreach ($validated['echeances'] as $eData) {
                    Echeance::create([
                        'etablissement_id' => $etablissementId,
                        'frais_id' => $nouveauFrais->id,
                        'libelle' => $eData['libelle'],
                        'montant' => (int) $eData['montant'],
                        'date_limite' => $eData['date_limite'],
                        'ordre' => $eData['ordre'] ?? $ordre++,
                    ]);
                }
            }

            return $nouveauFrais;
        });

        return (new FraisResource($frais->load(['niveau', 'anneeScolaire', 'echeances'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /api/frais/{frais}
     * Détail d'un frais.
     */
    public function show(Frais $frai): FraisResource
    {
        return new FraisResource($frai->load(['niveau', 'anneeScolaire', 'echeances']));
    }

    /**
     * PUT /api/frais/{frais}
     * Met à jour les informations d'un frais.
     * Interdiction si des paiements existent déjà.
     */
    public function update(UpdateFraisRequest $request, Frais $frai): JsonResponse
    {
        $validated = $request->validated();

        if (isset($validated['montant']) && (int) $validated['montant'] !== (int) $frai->montant) {
            if ($frai->aDesPaiements()) {
                return response()->json([
                    'message' => 'Impossible de modifier le montant de ce frais car des paiements y sont déjà associés.',
                ], 422);
            }

            // Si le frais a des échéances et que le montant change, vérifier la cohérence
            $sommeEcheances = (int) $frai->echeances()->sum('montant');
            if ($sommeEcheances > 0 && $sommeEcheances !== (int) $validated['montant']) {
                return response()->json([
                    'message' => 'Le nouveau montant (' . number_format($validated['montant'], 0, ',', ' ') . ' FCFA) ne correspond pas à la somme actuelle des échéances (' . number_format($sommeEcheances, 0, ',', ' ') . ' FCFA). Veuillez d\'abord ajuster l\'échéancier.',
                    'errors' => [
                        'montant' => ['Le montant doit correspondre à la somme des échéances existantes.'],
                    ],
                ], 422);
            }
        }

        if (array_key_exists('niveau_id', $validated) && ! empty($validated['niveau_id'])) {
            Niveau::where('etablissement_id', $frai->etablissement_id)
                ->findOrFail((int) $validated['niveau_id']);
        }

        $frai->update($validated);

        return response()->json([
            'message' => 'Frais mis à jour avec succès.',
            'data' => new FraisResource($frai->fresh(['niveau', 'anneeScolaire', 'echeances'])),
        ]);
    }

    /**
     * PUT /api/frais/{frais}/echeances
     * Remplace intégralement l'échéancier du frais.
     * Règle : somme des échéances == montant du frais.
     * Interdiction si des paiements existent déjà.
     */
    public function replaceEcheances(ReplaceEcheancesRequest $request, Frais $frai): JsonResponse
    {
        if ($frai->aDesPaiements()) {
            return response()->json([
                'message' => 'Impossible de modifier l\'échéancier car des paiements ont déjà été enregistrés pour ce frais.',
            ], 422);
        }

        $validated = $request->validated();
        $sommeEcheances = array_sum(array_column($validated['echeances'], 'montant'));

        if ((int) $sommeEcheances !== (int) $frai->montant) {
            return response()->json([
                'message' => 'La somme des échéances (' . number_format($sommeEcheances, 0, ',', ' ') . ' FCFA) doit être strictement égale au montant total du frais (' . number_format($frai->montant, 0, ',', ' ') . ' FCFA).',
                'errors' => [
                    'echeances' => ['La somme des montants des échéances doit être égale à ' . $frai->montant . ' FCFA.'],
                ],
            ], 422);
        }

        DB::transaction(function () use ($frai, $validated) {
            $frai->echeances()->delete();

            $ordre = 1;
            foreach ($validated['echeances'] as $eData) {
                Echeance::create([
                    'etablissement_id' => $frai->etablissement_id,
                    'frais_id' => $frai->id,
                    'libelle' => $eData['libelle'],
                    'montant' => (int) $eData['montant'],
                    'date_limite' => $eData['date_limite'],
                    'ordre' => $eData['ordre'] ?? $ordre++,
                ]);
            }
        });

        return response()->json([
            'message' => 'Échéancier mis à jour avec succès.',
            'data' => new FraisResource($frai->fresh(['niveau', 'anneeScolaire', 'echeances'])),
        ]);
    }

    /**
     * DELETE /api/frais/{frais}
     * Supprime un frais (soft delete).
     * Interdiction si des paiements existent.
     */
    public function destroy(Frais $frai): JsonResponse
    {
        if ($frai->aDesPaiements()) {
            return response()->json([
                'message' => 'Impossible de supprimer ce frais car des paiements y sont déjà associés.',
            ], 422);
        }

        $frai->delete();

        return response()->json([
            'message' => 'Frais supprimé avec succès.',
        ]);
    }
}
