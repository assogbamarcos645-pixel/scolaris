<?php

namespace App\Http\Controllers\Api;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\AnnulerPaiementRequest;
use App\Http\Requests\StorePaiementRequest;
use App\Http\Resources\PaiementResource;
use App\Models\Eleve;
use App\Models\Paiement;
use App\Models\ParentEleve;
use App\Services\AuditService;
use App\Services\PaiementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PaiementController extends Controller
{
    public function __construct(
        protected PaiementService $paiementService
    ) {}

    /**
     * POST /api/paiements
     * Enregistre un paiement de frais scolaires.
     * Rôles : admin, directeur.
     */
    public function store(StorePaiementRequest $request): JsonResponse
    {
        $paiement = $this->paiementService->enregistrer(
            $request->validated(),
            $request->user()
        );

        AuditService::enregistrer(
            action: 'paiement.enregistre',
            entiteType: 'paiement',
            entiteId: $paiement->id,
            resume: sprintf(
                'Paiement enregistré : %s FCFA (%s) — Reçu %s',
                number_format((float) $paiement->montant, 0, ',', ' '),
                $paiement->mode_paiement instanceof \BackedEnum ? $paiement->mode_paiement->value : (string) $paiement->mode_paiement,
                $paiement->numero_recu ?? ('#' . $paiement->id)
            ),
            details: [
                'eleve_id' => $paiement->eleve_id,
                'montant' => (float) $paiement->montant,
                'numero_recu' => $paiement->numero_recu,
            ],
            user: $request->user(),
            etablissementId: (int) $paiement->etablissement_id
        );

        return (new PaiementResource($paiement))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * POST /api/paiements/{paiement}/annuler
     * Annule un paiement avec un motif obligatoire.
     * Rôles : admin, directeur.
     */
    public function annuler(AnnulerPaiementRequest $request, Paiement $paiement): JsonResponse
    {
        $user = $request->user();

        $paiementAnnule = $this->paiementService->annuler(
            $paiement,
            $user,
            $request->validated('motif')
        );

        AuditService::enregistrer(
            action: 'paiement.annule',
            entiteType: 'paiement',
            entiteId: $paiementAnnule->id,
            resume: sprintf(
                'Paiement annulé : %s FCFA — Reçu %s — Motif : %s',
                number_format((float) $paiementAnnule->montant, 0, ',', ' '),
                $paiementAnnule->numero_recu ?? ('#' . $paiementAnnule->id),
                $request->validated('motif')
            ),
            details: [
                'eleve_id' => $paiementAnnule->eleve_id,
                'montant' => (float) $paiementAnnule->montant,
                'motif' => $request->validated('motif'),
            ],
            user: $user,
            etablissementId: (int) $paiementAnnule->etablissement_id
        );

        return (new PaiementResource($paiementAnnule))
            ->response()
            ->setStatusCode(200);
    }

    /**
     * GET /api/paiements/{paiement}/recu
     * Génère et télécharge le reçu officiel en PDF.
     * Rôles : admin, directeur, parent (uniquement pour ses propres enfants).
     */
    public function telechargerRecu(Request $request, Paiement $paiement): Response
    {
        $user = $request->user();

        $this->verifierAutorisationAcces($user, $paiement->eleve_id);

        return $this->paiementService->genererPdfRecu($paiement);
    }

    /**
     * GET /api/eleves/{eleve}/paiements
     * Historique des paiements d'un élève.
     * Rôles : admin, directeur, parent (uniquement pour ses propres enfants).
     */
    public function parEleve(Request $request, Eleve $eleve): AnonymousResourceCollection|JsonResponse
    {
        $user = $request->user();

        $this->verifierAutorisationAcces($user, $eleve->id);

        $paiements = $eleve->paiements()
            ->with(['frais', 'echeance', 'recuPar', 'annulePar', 'anneeScolaire'])
            ->orderByDesc('date_paiement')
            ->orderByDesc('id')
            ->get();

        return PaiementResource::collection($paiements);
    }

    /**
     * Vérifie que l'utilisateur a le droit d'accéder aux données financières de l'élève.
     */
    private function verifierAutorisationAcces($user, int $eleveId): void
    {
        if (! $user) {
            abort(401, 'Non authentifié.');
        }

        if ($user->hasPermission(Permission::FINANCES_GERER)) {
            return;
        }

        if ($user->hasRole(Role::PARENT)) {
            $parent = ParentEleve::where('user_id', $user->id)->first();
            $estSonEnfant = $parent && DB::table('eleve_parent')
                ->where('parent_id', $parent->id)
                ->where('eleve_id', $eleveId)
                ->exists();

            if (! $estSonEnfant) {
                abort(403, 'Accès refusé. Vous ne pouvez consulter que les données de vos enfants.');
            }

            return;
        }

        abort(403, 'Accès non autorisé.');
    }
}
