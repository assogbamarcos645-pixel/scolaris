<?php

namespace App\Http\Controllers\Api;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\ImpayesFilterRequest;
use App\Http\Requests\JournalCaisseRequest;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\ParentEleve;
use App\Services\FinanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    public function __construct(
        protected FinanceService $financeService
    ) {}

    /**
     * GET /api/eleves/{eleve}/situation-financiere
     * Situation financière d'un élève.
     * Rôles : admin, directeur, parent (pour ses propres enfants).
     */
    public function situationEleve(Request $request, Eleve $eleve): JsonResponse
    {
        $this->verifierAccesEleve($request->user(), $eleve);

        $anneeScolaire = $this->resoudreAnneeScolaire($request, (int) $eleve->etablissement_id);

        $situation = $this->financeService->situationEleve($eleve, $anneeScolaire);

        return response()->json([
            'data' => $situation,
        ]);
    }

    /**
     * GET /api/eleves/{eleve}/situation-financiere/pdf
     * Attestation de situation financière de l'élève en PDF.
     * Rôles : admin, directeur, parent (pour ses propres enfants).
     */
    public function situationElevePdf(Request $request, Eleve $eleve): Response
    {
        $this->verifierAccesEleve($request->user(), $eleve);

        $anneeScolaire = $this->resoudreAnneeScolaire($request, (int) $eleve->etablissement_id);

        return $this->financeService->genererPdfSituationEleve($eleve, $anneeScolaire);
    }

    /**
     * GET /api/classes/{classe}/situation-financiere
     * Situation financière globale d'une classe.
     * Rôles : admin, directeur.
     */
    public function situationClasse(Request $request, Classe $classe): JsonResponse
    {
        $anneeScolaire = $this->resoudreAnneeScolaire($request, (int) $classe->etablissement_id);

        $situation = $this->financeService->situationClasse($classe, $anneeScolaire);

        return response()->json([
            'data' => $situation,
        ]);
    }

    /**
     * GET /api/finances/impayes
     * Liste des élèves présentant des échéances en retard de paiement.
     * Rôles : admin, directeur.
     */
    public function impayes(ImpayesFilterRequest $request): JsonResponse
    {
        $user = $request->user();
        $etablissementId = (int) ($request->query('etablissement_id') ?: $user->etablissement_id);
        if ($etablissementId <= 0) {
            return response()->json(['message' => 'Veuillez préciser un établissement.'], 422);
        }
        $anneeScolaire = $this->resoudreAnneeScolaire($request, $etablissementId);

        if (! $anneeScolaire) {
            return response()->json([
                'message' => 'Aucune année scolaire active trouvée.',
            ], 422);
        }

        $impayes = $this->financeService->impayes(
            $anneeScolaire,
            $request->validated(),
            $etablissementId
        );

        return response()->json([
            'data' => $impayes,
        ]);
    }

    /**
     * GET /api/finances/journal-caisse
     * Journal de caisse sur une période donnée.
     * Rôles : admin, directeur.
     */
    public function journalCaisse(JournalCaisseRequest $request): JsonResponse
    {
        $user = $request->user();
        $etablissementId = (int) ($request->query('etablissement_id') ?: $user->etablissement_id);
        if ($etablissementId <= 0) {
            return response()->json(['message' => 'Veuillez préciser un établissement.'], 422);
        }

        $dateDebut = $request->validated('du') ?? now()->startOfMonth()->toDateString();
        $dateFin = $request->validated('au') ?? now()->toDateString();
        $mode = $request->validated('mode');

        $journal = $this->financeService->journalCaisse(
            $etablissementId,
            $dateDebut,
            $dateFin,
            $mode
        );

        return response()->json([
            'data' => $journal,
        ]);
    }

    /**
     * GET /api/finances/journal-caisse/pdf
     * Téléchargement du journal de caisse en PDF.
     * Rôles : admin, directeur.
     */
    public function journalCaissePdf(JournalCaisseRequest $request): Response
    {
        $user = $request->user();
        $etablissementId = (int) ($request->query('etablissement_id') ?: $user->etablissement_id);
        $etablissement = $etablissementId > 0
            ? \App\Models\Etablissement::withoutGlobalScopes()->find($etablissementId)
            : $user->etablissement;
        if (! $etablissement) {
            abort(422, 'Établissement introuvable.');
        }

        $dateDebut = $request->validated('du') ?? now()->startOfMonth()->toDateString();
        $dateFin = $request->validated('au') ?? now()->toDateString();
        $mode = $request->validated('mode');

        return $this->financeService->genererPdfJournalCaisse(
            $etablissement,
            $dateDebut,
            $dateFin,
            $mode
        );
    }

    /**
     * Résout l'année scolaire ciblée (par paramètre ou année courante).
     */
    private function resoudreAnneeScolaire(Request $request, int $etablissementId): ?AnneeScolaire
    {
        $anneeId = $request->query('annee_scolaire_id');

        if ($anneeId) {
            return AnneeScolaire::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->find((int) $anneeId);
        }

        return AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('est_courante', true)
            ->first();
    }

    /**
     * Contrôle d'accès à la situation de l'élève.
     */
    private function verifierAccesEleve($user, Eleve $eleve): void
    {
        if (! $user) {
            abort(401, 'Non authentifié.');
        }

        if ($user->hasPermission(Permission::FINANCES_GERER)) {
            return;
        }

        if ($user->hasRole(Role::PARENT)) {
            $parent = ParentEleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $estSonEnfant = $parent && DB::table('eleve_parent')
                ->where('parent_id', $parent->id)
                ->where('eleve_id', $eleve->id)
                ->exists();

            if (! $estSonEnfant) {
                abort(403, 'Accès refusé. Vous ne pouvez consulter que la situation financière de vos enfants.');
            }

            return;
        }

        abort(403, 'Accès non autorisé aux données financières.');
    }
}
