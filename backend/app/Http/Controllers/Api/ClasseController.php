<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutInscription;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClasseRequest;
use App\Http\Requests\UpdateClasseRequest;
use App\Http\Requests\UpdateProfesseurPrincipalRequest;
use App\Http\Resources\EleveResource;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Inscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClasseController extends Controller
{
    /**
     * Liste paginée des classes de l'établissement (filtrable par annee_scolaire_id et niveau_id).
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $query = Classe::query()
            ->with(['anneeScolaire', 'niveau', 'professeurPrincipal'])
            ->withCount('inscriptionsActives');

        if ($request->filled('annee_scolaire_id')) {
            $query->where('annee_scolaire_id', (int) $request->query('annee_scolaire_id'));
        }

        if ($request->filled('niveau_id')) {
            $query->where('niveau_id', (int) $request->query('niveau_id'));
        }

        $classes = $query->orderBy('libelle')->paginate($perPage);

        return response()->json($classes);
    }

    /**
     * Crée une classe.
     */
    public function store(StoreClasseRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $classe = Classe::create([
            'etablissement_id' => $validated['etablissement_id'] ?? $request->user()?->etablissement_id,
            'annee_scolaire_id' => $validated['annee_scolaire_id'],
            'niveau_id' => $validated['niveau_id'],
            'serie' => $validated['serie'] ?? null,
            'libelle' => $validated['libelle'],
            'effectif_max' => $validated['effectif_max'] ?? null,
            'est_classe_examen' => $validated['est_classe_examen'] ?? false,
        ]);

        return response()->json($classe->fresh(['anneeScolaire', 'niveau', 'professeurPrincipal']), 201);
    }

    /**
     * Affiche le détail d'une classe.
     */
    public function show(Classe $classe): JsonResponse
    {
        return response()->json($classe->load(['anneeScolaire', 'niveau', 'professeurPrincipal']));
    }

    /**
     * Met à jour une classe.
     */
    public function update(UpdateClasseRequest $request, Classe $classe): JsonResponse
    {
        $classe->update($request->validated());

        return response()->json($classe->fresh(['anneeScolaire', 'niveau', 'professeurPrincipal']));
    }

    /**
     * Supprime (soft delete) une classe.
     */
    public function destroy(Classe $classe): JsonResponse
    {
        $classe->delete();

        return response()->json([
            'message' => 'Classe supprimée avec succès.',
        ]);
    }

    /**
     * Désigne ou retire (null) le professeur principal d'une classe.
     */
    public function updateProfesseurPrincipal(UpdateProfesseurPrincipalRequest $request, Classe $classe): JsonResponse
    {
        $validated = $request->validated();

        $classe->update([
            'professeur_principal_id' => $validated['professeur_principal_id'],
        ]);

        return response()->json($classe->fresh(['anneeScolaire', 'niveau', 'professeurPrincipal']));
    }

    /**
     * Liste des élèves inscrits (statut active) dans la classe pour l'année courante par défaut,
     * ou pour l'année passée via ?annee_scolaire_id.
     * Un enseignant ne peut consulter que les classes où il est affecté.
     */
    public function eleves(Request $request, Classe $classe): JsonResponse
    {
        $user = $request->user();

        if ($user && $user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::where('user_id', $user->id)->first();
            $estAffecte = $enseignant && Affectation::where('enseignant_id', $enseignant->id)
                ->where('classe_id', $classe->id)
                ->exists();

            if (! $estAffecte) {
                return response()->json([
                    'message' => 'Accès refusé. Vous n\'enseignez pas dans cette classe.',
                ], 403);
            }
        }

        if ($request->filled('annee_scolaire_id')) {
            $anneeId = (int) $request->query('annee_scolaire_id');
        } else {
            $anneeCourante = AnneeScolaire::where('etablissement_id', $classe->etablissement_id)
                ->where('est_courante', true)
                ->first();
            $anneeId = $anneeCourante ? $anneeCourante->id : $classe->annee_scolaire_id;
        }

        $inscriptions = Inscription::query()
            ->with(['eleve.parents', 'eleve.inscriptionCourante.classe.niveau'])
            ->where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $anneeId)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->get()
            ->sortBy(fn (Inscription $ins): string => ($ins->eleve?->nom ?? '').' '.($ins->eleve?->prenoms ?? ''))
            ->values();

        $eleves = $inscriptions
            ->map(fn (Inscription $ins) => $ins->eleve)
            ->filter()
            ->map(fn ($eleve): array => (new EleveResource($eleve))->resolve($request))
            ->values();

        return response()->json([
            'data' => $eleves,
            'effectif' => $eleves->count(),
        ]);
    }
}
