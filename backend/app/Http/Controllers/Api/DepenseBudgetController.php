<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutPaiement;
use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\BudgetCategorie;
use App\Models\Depense;
use App\Models\Paiement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepenseBudgetController extends Controller
{
    /**
     * GET /api/depenses
     */
    public function index(Request $request): JsonResponse
    {
        $etabId = (int) ($request->user()->etablissement_id ?: $request->query('etablissement_id'));
        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('est_courante', true)
            ->first();

        $depenses = Depense::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->whereNull('deleted_at')
            ->orderByDesc('date_depense')
            ->orderByDesc('id')
            ->get();

        $budgets = BudgetCategorie::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->get()
            ->keyBy('categorie');

        $totalEncaisse = (int) Paiement::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->where('statut', StatutPaiement::VALIDE->value)
            ->whereNull('deleted_at')
            ->sum('montant');

        $totalDepenses = (int) $depenses->sum('montant_fcfa');
        $totalBudget = (int) $budgets->sum('montant_prevu_fcfa');

        $parCategorie = [];
        foreach (Depense::CATEGORIES as $code => $label) {
            $realise = (int) $depenses->where('categorie', $code)->sum('montant_fcfa');
            $prevu = (int) ($budgets->get($code)?->montant_prevu_fcfa ?? 0);
            $parCategorie[] = [
                'categorie' => $code,
                'libelle' => $label,
                'budget_prevu_fcfa' => $prevu,
                'realise_fcfa' => $realise,
                'taux_execution' => $prevu > 0 ? round(($realise / $prevu) * 100, 1) : null,
            ];
        }

        return response()->json([
            'data' => [
                'bilan' => [
                    'total_encaisse_fcfa' => $totalEncaisse,
                    'total_depenses_fcfa' => $totalDepenses,
                    'solde_net_fcfa' => $totalEncaisse - $totalDepenses,
                    'total_budget_prevu_fcfa' => $totalBudget,
                ],
                'par_categorie' => $parCategorie,
                'depenses' => $depenses->map(fn (Depense $d) => [
                    'id' => $d->id,
                    'categorie' => $d->categorie,
                    'categorie_libelle' => Depense::CATEGORIES[$d->categorie] ?? $d->categorie,
                    'libelle' => $d->libelle,
                    'montant_fcfa' => (int) $d->montant_fcfa,
                    'date_depense' => $d->date_depense?->format('Y-m-d'),
                    'mode_reglement' => $d->mode_reglement,
                    'beneficiaire' => $d->beneficiaire,
                    'reference' => $d->reference,
                ])->values(),
            ],
        ]);
    }

    /**
     * POST /api/depenses
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'categorie' => ['required', 'string', Rule::in(array_keys(Depense::CATEGORIES))],
            'libelle' => ['required', 'string', 'max:180'],
            'montant_fcfa' => ['required', 'integer', 'min:1', 'max:500000000'],
            'date_depense' => ['required', 'date'],
            'mode_reglement' => ['sometimes', 'string', 'max:30'],
            'beneficiaire' => ['nullable', 'string', 'max:150'],
            'reference' => ['nullable', 'string', 'max:80'],
        ]);

        $user = $request->user();
        $etabId = (int) $user->etablissement_id;
        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('est_courante', true)
            ->firstOrFail();

        $depense = Depense::create([
            'etablissement_id' => $etabId,
            'annee_scolaire_id' => $annee->id,
            'categorie' => $validated['categorie'],
            'libelle' => $validated['libelle'],
            'montant_fcfa' => $validated['montant_fcfa'],
            'date_depense' => $validated['date_depense'],
            'mode_reglement' => $validated['mode_reglement'] ?? 'especes',
            'beneficiaire' => $validated['beneficiaire'] ?? null,
            'reference' => $validated['reference'] ?? null,
            'saisi_par_user_id' => $user->id,
        ]);

        return response()->json([
            'message' => 'Dépense enregistrée avec succès.',
            'data' => $depense,
        ], 201);
    }

    /**
     * DELETE /api/depenses/{depense}
     */
    public function destroy(Request $request, Depense $depense): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== (int) $depense->etablissement_id) {
            return response()->json(['message' => 'Dépense introuvable.'], 404);
        }

        $depense->delete();

        return response()->json(['message' => 'Dépense supprimée.']);
    }

    /**
     * PUT /api/budgets
     */
    public function updateBudgets(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'budgets' => ['required', 'array', 'min:1'],
            'budgets.*.categorie' => ['required', 'string', Rule::in(array_keys(Depense::CATEGORIES))],
            'budgets.*.montant_prevu_fcfa' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ]);

        $etabId = (int) $request->user()->etablissement_id;
        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('est_courante', true)
            ->firstOrFail();

        foreach ($validated['budgets'] as $b) {
            BudgetCategorie::withoutGlobalScopes()->updateOrCreate(
                [
                    'etablissement_id' => $etabId,
                    'annee_scolaire_id' => $annee->id,
                    'categorie' => $b['categorie'],
                ],
                ['montant_prevu_fcfa' => (int) $b['montant_prevu_fcfa']]
            );
        }

        return response()->json(['message' => 'Budget prévisionnel mis à jour.']);
    }
}
