<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\ParentEleve;
use App\Models\SessionExamenBlanc;
use App\Services\ExamenBlancService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamenBlancResultatController extends Controller
{
    public function __construct(
        private readonly ExamenBlancService $examenBlancService
    ) {}

    /**
     * GET /api/classes/{classe}/examens-blancs/{session}/resultats
     * Tous les élèves, notes par matière, moyenne, rang, effectif, statistiques de classe.
     * Rôles autorisés : directeur, admin, enseignant affecté à la classe.
     */
    public function resultatsClasse(Request $request, Classe $classe, SessionExamenBlanc $session): JsonResponse
    {
        $user = $request->user();

        // Sécurité multi-tenant : vérifier que la classe et la session appartiennent au même établissement
        if ((int) $classe->etablissement_id !== (int) $session->etablissement_id) {
            abort(404, 'La session d\'examen blanc ne correspond pas à l\'établissement de la classe.');
        }

        // Vérification d'affectation pour l'enseignant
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

        $rapport = $this->examenBlancService->calculerResultatsClasse($classe, $session);

        return response()->json($rapport);
    }

    /**
     * GET /api/eleves/{eleve}/examens-blancs/{session}
     * Relevé d'un élève pour une session d'examen blanc (notes par matière, moyenne, rang, statistiques).
     * Rôles autorisés : directeur, admin, parent (uniquement pour ses propres enfants).
     */
    public function resultatsEleve(Request $request, Eleve $eleve, SessionExamenBlanc $session): JsonResponse
    {
        $user = $request->user();

        // Sécurité multi-tenant
        if ((int) $eleve->etablissement_id !== (int) $session->etablissement_id) {
            abort(404, 'La session d\'examen blanc ne correspond pas à l\'établissement de l\'élève.');
        }

        // Contrôle d'accès parent
        if ($user && $user->hasRole(Role::PARENT)) {
            $parent = ParentEleve::where('user_id', $user->id)->first();
            $estSonEnfant = $parent && DB::table('eleve_parent')
                ->where('parent_id', $parent->id)
                ->where('eleve_id', $eleve->id)
                ->exists();

            if (! $estSonEnfant) {
                return response()->json([
                    'message' => 'Accès refusé. Vous ne pouvez consulter que les résultats d\'examen blanc de vos propres enfants.',
                ], 403);
            }
        }

        $rapport = $this->examenBlancService->resultatsEleve($eleve, $session);

        return response()->json($rapport);
    }
}
