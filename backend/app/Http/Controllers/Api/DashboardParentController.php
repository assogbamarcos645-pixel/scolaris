<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Eleve;
use App\Services\DashboardParentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardParentController extends Controller
{
    public function __construct(
        protected DashboardParentService $dashboardParentService
    ) {}

    /**
     * GET /api/dashboard/parent
     * Tableau de bord pour un parent connecté (rôle parent uniquement).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== Role::PARENT) {
            abort(403, 'Accès réservé aux parents d\'élèves.');
        }

        $parent = $user->parent;
        if (! $parent) {
            abort(422, 'Profil parent introuvable pour ce compte.');
        }

        $data = $this->dashboardParentService->tableauDeBord($parent);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * GET /api/dashboard/parent/enfants/{eleve}
     * Détail d'un enfant rattaché au parent connecté.
     */
    public function enfant(Request $request, int|string $eleveId): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== Role::PARENT) {
            abort(403, 'Accès réservé aux parents d\'élèves.');
        }

        $parent = $user->parent;
        if (! $parent) {
            abort(422, 'Profil parent introuvable pour ce compte.');
        }

        $eleve = Eleve::withoutGlobalScopes()->find($eleveId);
        if (! $eleve) {
            abort(404, 'Élève introuvable ou non rattaché à ce compte parent.');
        }

        $data = $this->dashboardParentService->detailEnfant($parent, $eleve);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
