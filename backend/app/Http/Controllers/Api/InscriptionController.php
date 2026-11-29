<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\TypeInscription;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangerClasseInscriptionRequest;
use App\Http\Requests\ReinscriptionMasseRequest;
use App\Http\Requests\StoreInscriptionRequest;
use App\Http\Resources\InscriptionResource;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Inscription;
use App\Services\InscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InscriptionController extends Controller
{
    public function __construct(
        private readonly InscriptionService $inscriptionService
    ) {}

    /**
     * Liste paginée des inscriptions avec filtres (annee_scolaire_id, classe_id, niveau_id, statut, type)
     * et recherche par nom, prénoms ou matricule de l'élève.
     * Un enseignant ne voit que les inscriptions de ses classes.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $search = trim((string) $request->query('q', $request->query('search', '')));
        $user = $request->user();

        $query = Inscription::query()->with(['eleve', 'classe.niveau', 'anneeScolaire']);

        if ($user && $user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::where('user_id', $user->id)->first();
            $classeIds = $enseignant
                ? Affectation::where('enseignant_id', $enseignant->id)->pluck('classe_id')->unique()->all()
                : [];
            $query->whereIn('classe_id', $classeIds);
        }

        if ($request->filled('annee_scolaire_id')) {
            $query->where('annee_scolaire_id', (int) $request->query('annee_scolaire_id'));
        }

        if ($request->filled('classe_id')) {
            $query->where('classe_id', (int) $request->query('classe_id'));
        }

        if ($request->filled('niveau_id')) {
            $niveauId = (int) $request->query('niveau_id');
            $query->whereHas('classe', function ($q) use ($niveauId): void {
                $q->where('niveau_id', $niveauId);
            });
        }

        if ($request->filled('statut')) {
            $statut = (string) $request->query('statut');
            if ($statut === 'annulee') {
                $query->withTrashed();
            }
            $query->where('statut', $statut);
        }

        if ($request->filled('type')) {
            $query->where('type', (string) $request->query('type'));
        }

        if ($search !== '') {
            $like = '%'.mb_strtolower($search).'%';
            $query->whereHas('eleve', function ($q) use ($like): void {
                $q->whereRaw('LOWER(nom) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(prenoms) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(matricule, \'\')) LIKE ?', [$like]);
            });
        }

        $inscriptions = $query->orderByDesc('date_inscription')
            ->orderByDesc('id')
            ->paginate($perPage);

        $inscriptions->setCollection(
            $inscriptions->getCollection()->map(
                fn (Inscription $inscription): array => (new InscriptionResource($inscription))->resolve($request)
            )
        );

        return response()->json($inscriptions);
    }

    /**
     * Crée une inscription et génère le matricule de l'élève s'il n'en a pas encore.
     * Élève, classe et année scolaire doivent appartenir à l'établissement courant (404 sinon).
     */
    public function store(StoreInscriptionRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $eleve = Eleve::findOrFail((int) $validated['eleve_id']);
        $classe = Classe::with('niveau')->findOrFail((int) $validated['classe_id']);

        if ((int) $eleve->etablissement_id !== (int) $classe->etablissement_id) {
            abort(404, 'L\'élève et la classe n\'appartiennent pas au même établissement.');
        }

        if (! empty($validated['annee_scolaire_id'])) {
            $anneeScolaire = AnneeScolaire::where('etablissement_id', $eleve->etablissement_id)
                ->findOrFail((int) $validated['annee_scolaire_id']);
        } else {
            $anneeScolaire = AnneeScolaire::where('etablissement_id', $eleve->etablissement_id)
                ->where('est_courante', true)
                ->first();

            if (! $anneeScolaire) {
                $anneeScolaire = AnneeScolaire::where('etablissement_id', $eleve->etablissement_id)
                    ->findOrFail((int) $classe->annee_scolaire_id);
            }
        }

        if ((int) $classe->annee_scolaire_id !== (int) $anneeScolaire->id) {
            return response()->json([
                'message' => 'La classe sélectionnée n\'appartient pas à l\'année scolaire indiquée.',
                'errors' => [
                    'classe_id' => ['La classe sélectionnée n\'appartient pas à l\'année scolaire indiquée.'],
                ],
            ], 422);
        }

        $inscription = $this->inscriptionService->inscrire($eleve, $classe, $anneeScolaire, $validated);
        $inscription->load(['eleve', 'classe.niveau', 'anneeScolaire']);

        return response()->json(
            (new InscriptionResource($inscription))->resolve($request),
            201
        );
    }

    /**
     * Réinscription en masse d'une classe source (année précédente) vers une classe cible (année cible).
     */
    public function reinscriptionMasse(ReinscriptionMasseRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $classeSource = Classe::findOrFail((int) $validated['classe_source_id']);
        $classeCible = Classe::findOrFail((int) $validated['classe_cible_id']);

        if ((int) $classeSource->etablissement_id !== (int) $classeCible->etablissement_id) {
            abort(404, 'Les classes source et cible doivent appartenir au même établissement.');
        }

        if ((int) $classeSource->annee_scolaire_id === (int) $classeCible->annee_scolaire_id) {
            return response()->json([
                'message' => 'La classe cible doit appartenir à une année scolaire différente de la classe source.',
                'errors' => [
                    'classe_cible_id' => ['La classe cible doit appartenir à une année scolaire différente de la classe source.'],
                ],
            ], 422);
        }

        $type = isset($validated['type'])
            ? TypeInscription::from((string) $validated['type'])
            : TypeInscription::REINSCRIPTION;

        $resultat = $this->inscriptionService->reinscrireEnMasse(
            $classeSource,
            $classeCible,
            $validated['eleve_ids'] ?? null,
            $type,
            $validated['date_inscription'] ?? null
        );

        return response()->json($resultat);
    }

    /**
     * Change la classe d'une inscription dans la même année scolaire et le même établissement.
     */
    public function changerClasse(ChangerClasseInscriptionRequest $request, Inscription $inscription): JsonResponse
    {
        $validated = $request->validated();

        $nouvelleClasse = Classe::where('etablissement_id', $inscription->etablissement_id)
            ->findOrFail((int) $validated['classe_id']);

        if ((int) $nouvelleClasse->annee_scolaire_id !== (int) $inscription->annee_scolaire_id) {
            return response()->json([
                'message' => 'La nouvelle classe doit appartenir à la même année scolaire que l\'inscription.',
                'errors' => [
                    'classe_id' => ['La nouvelle classe doit appartenir à la même année scolaire que l\'inscription.'],
                ],
            ], 422);
        }

        $inscriptionMiseAJour = $this->inscriptionService->changerClasse($inscription, $nouvelleClasse);

        return response()->json(
            (new InscriptionResource($inscriptionMiseAJour))->resolve($request)
        );
    }

    /**
     * Annule une inscription (statut = annulee + soft delete).
     * Refuse avec 409 s'il existe déjà des notes ou paiements liés.
     */
    public function destroy(Inscription $inscription): JsonResponse
    {
        if ($inscription->aDesDonneesLiees()) {
            return response()->json([
                'message' => 'Impossible d\'annuler cette inscription car elle possède déjà des notes ou des paiements liés.',
            ], 409);
        }

        $this->inscriptionService->annuler($inscription);

        return response()->json([
            'message' => 'Inscription annulée avec succès.',
        ]);
    }
}
