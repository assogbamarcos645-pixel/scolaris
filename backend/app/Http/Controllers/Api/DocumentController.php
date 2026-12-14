<?php

namespace App\Http\Controllers\Api;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\TypeDocument;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Resources\DocumentResource;
use App\Models\AnneeScolaire;
use App\Models\Document;
use App\Models\Eleve;
use App\Models\ParentEleve;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class DocumentController extends Controller
{
    public function __construct(
        protected DocumentService $documentService
    ) {}

    /**
     * GET /api/eleves/{eleve}/documents
     * Liste les documents officiels émis pour un élève.
     */
    public function parEleve(Eleve $eleve): JsonResponse
    {
        $documents = Document::withoutGlobalScopes()
            ->where('etablissement_id', $eleve->etablissement_id)
            ->where('eleve_id', $eleve->id)
            ->with(['eleve', 'anneeScolaire', 'emisPar'])
            ->orderByDesc('emis_le')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => DocumentResource::collection($documents),
        ]);
    }

    /**
     * POST /api/eleves/{eleve}/documents
     * Émet un document administratif pour un élève.
     * Rôles : admin, directeur.
     */
    public function store(StoreDocumentRequest $request, Eleve $eleve): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $etablissementId = (int) $eleve->etablissement_id;

        // Détermination de l'année scolaire
        $anneeScolaireId = $validated['annee_scolaire_id'] ?? null;
        if ($anneeScolaireId) {
            $anneeScolaire = AnneeScolaire::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->findOrFail((int) $anneeScolaireId);
        } else {
            $anneeScolaire = AnneeScolaire::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->where('est_courante', true)
                ->first();
        }

        if (! $anneeScolaire) {
            return response()->json([
                'message' => 'Aucune année scolaire active trouvée pour cet établissement.',
            ], 422);
        }

        $type = TypeDocument::from($validated['type']);

        $document = $this->documentService->emettre(
            $eleve,
            $anneeScolaire,
            $type,
            $user
        );

        return (new DocumentResource($document))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /api/documents/{document}/pdf
     * Téléchargement / affichage du PDF officiel du document.
     * Rôles : admin, directeur, parent (pour ses propres enfants, sauf carte scolaire).
     */
    public function telechargerPdf(Request $request, Document $document): Response
    {
        $user = $request->user();

        $this->verifierAccesDocument($user, $document);

        return $this->documentService->genererPdf($document);
    }

    /**
     * POST /api/documents/{document}/revoquer
     * Révocation d'un document officiel.
     * Rôles : admin, directeur.
     */
    public function revoquer(Request $request, Document $document): JsonResponse
    {
        $documentRevoque = $this->documentService->revoquer($document, $request->user());

        return (new DocumentResource($documentRevoque))
            ->response()
            ->setStatusCode(200);
    }

    /**
     * Vérification des autorisations d'accès au document.
     */
    private function verifierAccesDocument($user, Document $document): void
    {
        if (! $user) {
            abort(401, 'Non authentifié.');
        }

        if ($user->hasPermission(Permission::DOCUMENTS_GERER)) {
            return;
        }

        if ($user->hasRole(Role::PARENT)) {
            // Règle spécifique : les parents n'ont pas accès à la carte scolaire
            if ($document->type === TypeDocument::CARTE_SCOLAIRE) {
                abort(403, 'Les parents ne sont pas autorisés à télécharger la carte scolaire.');
            }

            $parent = ParentEleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $estSonEnfant = $parent && DB::table('eleve_parent')
                ->where('parent_id', $parent->id)
                ->where('eleve_id', $document->eleve_id)
                ->exists();

            if (! $estSonEnfant) {
                abort(403, 'Accès refusé. Vous ne pouvez consulter que les documents de vos enfants.');
            }

            return;
        }

        abort(403, 'Accès non autorisé.');
    }
}
