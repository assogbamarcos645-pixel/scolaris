<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Enseignant;
use App\Models\Periode;
use App\Services\DashboardEnseignantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardEnseignantController extends Controller
{
    public function __construct(
        protected DashboardEnseignantService $dashboardEnseignantService
    ) {}

    /**
     * GET /api/dashboard/enseignant
     * Tableau de bord pour un enseignant connecté (ou consulté par un directeur/admin).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Contrôle des rôles et résolution de l'enseignant cible
        if ($user->role === Role::ENSEIGNANT) {
            $enseignant = $user->enseignant;
            if (! $enseignant) {
                abort(422, 'Profil enseignant introuvable pour ce compte.');
            }

            // Un enseignant ne peut pas consulter le tableau de bord d'un autre enseignant
            $enseignantIdParam = $request->query('enseignant_id');
            if ($enseignantIdParam && (int) $enseignantIdParam !== (int) $enseignant->id) {
                abort(403, 'Accès non autorisé : vous ne pouvez consulter que vos propres données.');
            }
        } elseif (in_array($user->role, [Role::DIRECTEUR, Role::ADMIN], true)) {
            $enseignantIdParam = $request->query('enseignant_id');
            if (! $enseignantIdParam) {
                abort(422, 'Le paramètre enseignant_id est requis pour consulter ce tableau de bord.');
            }

            $enseignant = Enseignant::withoutGlobalScopes()->find($enseignantIdParam);
            if (! $enseignant) {
                abort(404, 'Enseignant introuvable.');
            }

            // Un directeur ne peut consulter que les enseignants de son établissement
            if ($user->role === Role::DIRECTEUR && (int) $enseignant->etablissement_id !== (int) $user->etablissement_id) {
                abort(403, 'Accès refusé : cet enseignant n\'appartient pas à votre établissement.');
            }
        } else {
            abort(403, 'Accès refusé. Rôle non autorisé.');
        }

        // Résolution de l'année et de la période optionnelles
        $annee = null;
        if ($request->has('annee_scolaire_id')) {
            $annee = AnneeScolaire::withoutGlobalScopes()
                ->where('etablissement_id', $enseignant->etablissement_id)
                ->findOrFail($request->query('annee_scolaire_id'));
        }

        $periode = null;
        if ($request->has('periode_id')) {
            $periode = Periode::withoutGlobalScopes()
                ->whereHas('anneeScolaire', fn ($q) => $q->where('etablissement_id', $enseignant->etablissement_id))
                ->findOrFail($request->query('periode_id'));
        }

        $data = $this->dashboardEnseignantService->tableauDeBord($enseignant, $annee, $periode);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
