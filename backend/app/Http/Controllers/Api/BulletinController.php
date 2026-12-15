<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutBulletin;
use App\Http\Controllers\Controller;
use App\Http\Requests\RouvrirBulletinRequest;
use App\Http\Requests\UpdateBulletinRequest;
use App\Http\Resources\BulletinResource;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Services\BulletinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BulletinController extends Controller
{
    public function __construct(
        private readonly BulletinService $bulletinService
    ) {}

    /**
     * POST /api/classes/{classe}/bulletins/generer?periode_id=
     * Génère les bulletins de la classe pour la période indiquée (ou pour l'année si periode_id est absent).
     * Rôles : directeur, admin, professeur principal de la classe.
     */
    public function genererClasse(Request $request, Classe $classe): JsonResponse
    {
        $user = $request->user();
        $this->verifierDroitGeneration($user, $classe);

        if ($request->filled('periode_id')) {
            $periode = Periode::where('etablissement_id', $classe->etablissement_id)
                ->where('annee_scolaire_id', $classe->annee_scolaire_id)
                ->findOrFail((int) $request->input('periode_id'));

            $bulletins = $this->bulletinService->genererClasse($classe, $periode);
        } else {
            // Génération annuelle de la classe
            $anneeScolaire = AnneeScolaire::where('etablissement_id', $classe->etablissement_id)
                ->findOrFail($classe->annee_scolaire_id);

            $inscriptions = $classe->inscriptionsActives()->with('eleve')->get();
            $bulletins = collect();
            foreach ($inscriptions as $ins) {
                if ($ins->eleve) {
                    $bulletins->push($this->bulletinService->genererAnnuel($ins->eleve, $anneeScolaire, $classe));
                }
            }
        }

        return response()->json([
            'message' => count($bulletins) . ' bulletin(s) généré(s) avec succès.',
            'count' => count($bulletins),
            'data' => BulletinResource::collection($bulletins),
        ], 201);
    }

    /**
     * PATCH /api/bulletins/{id}
     * Met à jour l'appréciation générale et la décision du bulletin.
     * Rôles : directeur, admin, professeur principal de la classe.
     */
    public function update(UpdateBulletinRequest $request, Bulletin $bulletin): JsonResponse
    {
        $user = $request->user();
        $this->verifierDroitModification($user, $bulletin->classe);

        if ($bulletin->estPublie()) {
            return response()->json([
                'message' => 'Impossible de modifier un bulletin déjà publié.',
            ], 422);
        }

        $validated = $request->validated();
        $bulletin->update($validated);

        return response()->json([
            'message' => 'Bulletin mis à jour avec succès.',
            'data' => new BulletinResource($bulletin->fresh()),
        ]);
    }

    /**
     * POST /api/bulletins/{id}/valider
     * Valide le bulletin (statut = valide).
     * Rôles : directeur, admin, professeur principal.
     */
    public function valider(Request $request, Bulletin $bulletin): JsonResponse
    {
        $user = $request->user();
        $this->verifierDroitModification($user, $bulletin->classe);

        $bulletinValide = $this->bulletinService->valider($bulletin, $user);

        return response()->json([
            'message' => 'Bulletin validé avec succès.',
            'data' => new BulletinResource($bulletinValide),
        ]);
    }

    /**
     * POST /api/bulletins/{id}/publier
     * Publie le bulletin (statut = publie). Le snapshot devient alors définitivement figé.
     * Rôles : directeur et admin uniquement.
     */
    public function publier(Request $request, Bulletin $bulletin): JsonResponse
    {
        $user = $request->user();
        if ($user && $user->hasRole(Role::ENSEIGNANT)) {
            abort(403, 'Seul le directeur ou l\'administrateur peut publier les bulletins.');
        }

        $bulletinPublie = $this->bulletinService->publier($bulletin);

        return response()->json([
            'message' => 'Bulletin publié avec succès. Le snapshot des notes est désormais figé.',
            'data' => new BulletinResource($bulletinPublie),
        ]);
    }

    /**
     * POST /api/classes/{classe}/bulletins/publier
     * Publication en masse de tous les bulletins de la classe pour une période donnée.
     * Rôles : directeur et admin uniquement.
     */
    public function publierClasse(Request $request, Classe $classe): JsonResponse
    {
        $user = $request->user();
        if ($user && $user->hasRole(Role::ENSEIGNANT)) {
            abort(403, 'Seul le directeur ou l\'administrateur peut publier les bulletins.');
        }

        $validated = $request->validate([
            'periode_id' => ['required', 'integer', 'exists:periodes,id'],
        ]);

        $periode = Periode::where('etablissement_id', $classe->etablissement_id)
            ->findOrFail((int) $validated['periode_id']);

        $bulletinsPublies = $this->bulletinService->publierClasse($classe, $periode);

        return response()->json([
            'message' => count($bulletinsPublies) . ' bulletin(s) publié(s) avec succès pour la classe.',
            'count' => count($bulletinsPublies),
            'data' => BulletinResource::collection($bulletinsPublies),
        ]);
    }

    /**
     * POST /api/bulletins/{id}/rouvrir
     * Rouvre un bulletin validé ou publié (retour au statut brouillon) avec motif obligatoire.
     * Rôles : directeur et admin uniquement.
     */
    public function rouvrir(RouvrirBulletinRequest $request, Bulletin $bulletin): JsonResponse
    {
        $user = $request->user();
        if ($user && $user->hasRole(Role::ENSEIGNANT)) {
            abort(403, 'Seul le directeur ou l\'administrateur peut rouvrir un bulletin.');
        }

        $validated = $request->validated();
        $bulletinRouvert = $this->bulletinService->rouvrir($bulletin, $validated['motif'], $user);

        return response()->json([
            'message' => 'Bulletin rouvert avec succès et repassé au statut brouillon.',
            'data' => new BulletinResource($bulletinRouvert),
        ]);
    }

    /**
     * GET /api/bulletins/{id}/pdf
     * Téléchargement / affichage du PDF d'un bulletin individuel.
     * Rôles : directeur, admin, enseignant de la classe, parent (si publié et enfant).
     */
    public function telechargerPdf(Request $request, Bulletin $bulletin): Response
    {
        $user = $request->user();

        if ($user && $user->hasRole(Role::PARENT)) {
            if (! $bulletin->estPublie()) {
                abort(403, 'Ce bulletin n\'est pas encore publié.');
            }

            $parent = ParentEleve::where('user_id', $user->id)->first();
            $estSonEnfant = $parent && DB::table('eleve_parent')
                ->where('parent_id', $parent->id)
                ->where('eleve_id', $bulletin->eleve_id)
                ->exists();

            if (! $estSonEnfant) {
                abort(403, 'Accès refusé. Vous ne pouvez consulter que les bulletins de vos propres enfants.');
            }
        }

        if ($user && $user->hasRole(Role::ELEVE)) {
            if (! $bulletin->estPublie()) {
                abort(403, 'Ce bulletin n\'est pas encore publié.');
            }

            $eleveConnecte = \App\Models\Eleve::withoutGlobalScopes()
                ->where('user_id', $user->id)
                ->first();

            if (! $eleveConnecte || (int) $eleveConnecte->id !== (int) $bulletin->eleve_id) {
                abort(403, 'Accès refusé. Vous ne pouvez télécharger que vos propres bulletins publiés.');
            }
        }

        return $this->bulletinService->genererPdf($bulletin);
    }

    /**
     * GET /api/classes/{classe}/bulletins/pdf?periode_id=
     * Téléchargement / affichage du PDF groupé de tous les bulletins d'une classe.
     * Rôles : directeur, admin, enseignant affecté.
     */
    public function telechargerPdfClasse(Request $request, Classe $classe): Response
    {
        $user = $request->user();
        $this->verifierDroitGeneration($user, $classe);

        $query = Bulletin::where('classe_id', $classe->id);

        if ($request->filled('periode_id')) {
            $query->where('periode_id', (int) $request->input('periode_id'));
        } else {
            $query->whereNull('periode_id');
        }

        $bulletins = $query->get();

        if ($bulletins->isEmpty()) {
            abort(404, 'Aucun bulletin trouvé pour cette classe.');
        }

        return $this->bulletinService->genererPdfClasse($classe, $bulletins);
    }

    /**
     * GET /api/eleves/{eleve}/bulletins
     * Liste des bulletins d'un élève.
     * Parent : voit UNIQUEMENT les bulletins PUBLIES de ses propres enfants.
     */
    public function parEleve(Request $request, Eleve $eleve): JsonResponse
    {
        $user = $request->user();

        if ($user && $user->hasRole(Role::PARENT)) {
            $parent = ParentEleve::where('user_id', $user->id)->first();
            $estSonEnfant = $parent && DB::table('eleve_parent')
                ->where('parent_id', $parent->id)
                ->where('eleve_id', $eleve->id)
                ->exists();

            if (! $estSonEnfant) {
                return response()->json([
                    'message' => 'Accès refusé. Vous ne pouvez consulter que les bulletins de vos propres enfants.',
                ], 403);
            }
        }

        $query = Bulletin::with(['periode', 'anneeScolaire'])->where('eleve_id', $eleve->id);

        // Si rôle parent, filtrer STRICTEMENT sur les bulletins publiés
        if ($user && $user->hasRole(Role::PARENT)) {
            $query->where('statut', StatutBulletin::PUBLIE->value);
        }

        $bulletins = $query->orderByDesc('id')->get();

        return response()->json([
            'eleve_id' => $eleve->id,
            'count' => $bulletins->count(),
            'data' => BulletinResource::collection($bulletins),
        ]);
    }

    /**
     * Vérifie que l'utilisateur a le droit de générer les bulletins de la classe.
     */
    private function verifierDroitGeneration($user, Classe $classe): void
    {
        if ($user && $user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::where('user_id', $user->id)->first();
            $estProfPrincipal = $enseignant && (int) $classe->professeur_principal_id === (int) $enseignant->id;

            if (! $estProfPrincipal) {
                abort(403, 'Seul le professeur principal, le directeur ou l\'administrateur peut générer les bulletins de cette classe.');
            }
        }
    }

    /**
     * Vérifie que l'utilisateur a le droit de modifier ou valider les bulletins de la classe.
     */
    private function verifierDroitModification($user, Classe $classe): void
    {
        if ($user && $user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::where('user_id', $user->id)->first();
            $estProfPrincipal = $enseignant && (int) $classe->professeur_principal_id === (int) $enseignant->id;

            if (! $estProfPrincipal) {
                abort(403, 'Seul le professeur principal, le directeur ou l\'administrateur peut modifier ou valider ce bulletin.');
            }
        }
    }
}
