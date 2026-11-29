<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutInscription;
use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Inscription;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Services\MoyenneService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MoyenneController extends Controller
{
    public function __construct(
        private readonly MoyenneService $moyenneService
    ) {}

    /**
     * GET /api/classes/{classe}/moyennes?periode_id=
     * Pour chaque élève inscrit : moyennes par matière, moyenne générale, rang, effectif et statistiques de classe.
     * Autorisé pour : directeur, admin, enseignant affecté à la classe.
     */
    public function parClasse(Request $request, Classe $classe): JsonResponse
    {
        $user = $request->user();

        if ($user && $user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::where('user_id', $user->id)->first();
            $estAffecte = $enseignant && Affectation::where('enseignant_id', $enseignant->id)
                ->where('classe_id', $classe->id)
                ->exists();

            if (! $estAffecte) {
                return response()->json([
                    'message' => 'Accès refusé. Vous n\'êtes pas affecté à cette classe.',
                ], 403);
            }
        }

        if (! $request->filled('periode_id')) {
            return response()->json([
                'message' => 'Le paramètre periode_id est obligatoire.',
                'errors' => [
                    'periode_id' => ['Le paramètre periode_id est obligatoire.'],
                ],
            ], 422);
        }

        $periode = Periode::where('etablissement_id', $classe->etablissement_id)
            ->where('annee_scolaire_id', $classe->annee_scolaire_id)
            ->findOrFail((int) $request->query('periode_id'));

        $rapport = $this->moyenneService->calculerMoyennesClasse($classe, $periode);

        return response()->json($rapport);
    }

    /**
     * GET /api/eleves/{eleve}/moyennes?periode_id=
     * Moyennes par matière, moyenne générale, rang, effectif et statistiques de classe pour un élève.
     * Autorisé pour : directeur, admin, parent (uniquement pour ses propres enfants).
     */
    public function parEleve(Request $request, Eleve $eleve): JsonResponse
    {
        $this->verifierAccesParentSiApplicable($request->user(), $eleve);

        if (! $request->filled('periode_id')) {
            return response()->json([
                'message' => 'Le paramètre periode_id est obligatoire.',
                'errors' => [
                    'periode_id' => ['Le paramètre periode_id est obligatoire.'],
                ],
            ], 422);
        }

        $periode = Periode::where('etablissement_id', $eleve->etablissement_id)
            ->findOrFail((int) $request->query('periode_id'));

        $inscription = Inscription::withoutGlobalScopes()
            ->with('classe')
            ->where('eleve_id', $eleve->id)
            ->where('annee_scolaire_id', $periode->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->first();

        if (! $inscription || ! $inscription->classe) {
            return response()->json([
                'message' => 'Cet élève n\'a pas d\'inscription active pour l\'année scolaire de cette période.',
            ], 404);
        }

        $rapportClasse = $this->moyenneService->calculerMoyennesClasse($inscription->classe, $periode);

        $ligneEleve = collect($rapportClasse['eleves'])
            ->firstWhere('eleve_id', (int) $eleve->id);

        return response()->json([
            'eleve_id' => (int) $eleve->id,
            'classe_id' => (int) $inscription->classe_id,
            'periode_id' => (int) $periode->id,
            'effectif' => $rapportClasse['effectif'],
            'statistiques_classe' => $rapportClasse['statistiques'],
            'matieres' => $ligneEleve['matieres'] ?? [],
            'moyenne_generale' => $ligneEleve['moyenne_generale'] ?? null,
            'rang' => $ligneEleve['rang'] ?? null,
        ]);
    }

    /**
     * GET /api/eleves/{eleve}/moyenne-annuelle?annee_scolaire_id=
     * Moyenne annuelle pondérée d'un élève (avec détail par période).
     * Autorisé pour : directeur, admin, parent (uniquement pour ses propres enfants).
     */
    public function moyenneAnnuelleEleve(Request $request, Eleve $eleve): JsonResponse
    {
        $this->verifierAccesParentSiApplicable($request->user(), $eleve);

        if ($request->filled('annee_scolaire_id')) {
            $anneeScolaire = AnneeScolaire::where('etablissement_id', $eleve->etablissement_id)
                ->findOrFail((int) $request->query('annee_scolaire_id'));
        } else {
            $anneeScolaire = AnneeScolaire::where('etablissement_id', $eleve->etablissement_id)
                ->where('est_courante', true)
                ->firstOrFail();
        }

        $details = $this->moyenneService->calculerDetailsMoyenneAnnuelle($eleve, $anneeScolaire);

        return response()->json($details);
    }

    /**
     * Vérifie qu'un utilisateur de rôle parent est bien lié à l'élève via eleve_parent.
     */
    private function verifierAccesParentSiApplicable($user, Eleve $eleve): void
    {
        if ($user && $user->hasRole(Role::PARENT)) {
            $parent = ParentEleve::where('user_id', $user->id)->first();
            $estSonEnfant = $parent && DB::table('eleve_parent')
                ->where('parent_id', $parent->id)
                ->where('eleve_id', $eleve->id)
                ->exists();

            if (! $estSonEnfant) {
                abort(403, 'Accès refusé. Vous ne pouvez consulter que les moyennes de vos propres enfants.');
            }
        }
    }
}
