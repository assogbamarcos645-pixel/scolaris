<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatutBulletin;
use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\Bulletin;
use App\Models\Eleve;
use App\Services\DashboardEleveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardEleveController extends Controller
{
    public function __construct(
        protected DashboardEleveService $dashboardEleveService
    ) {}

    protected function resoudreEleve(Request $request): Eleve
    {
        $user = $request->user();
        $eleve = Eleve::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->first();

        if (! $eleve) {
            abort(404, 'Aucune fiche élève n\'est rattachée à votre compte. Contactez l\'administration.');
        }

        return $eleve;
    }

    /**
     * GET /api/dashboard/eleve
     */
    public function index(Request $request): JsonResponse
    {
        $eleve = $this->resoudreEleve($request);

        return response()->json([
            'data' => $this->dashboardEleveService->tableauDeBord($eleve),
            'meta' => [
                'genere_le' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * GET /api/eleve/notes
     */
    public function notes(Request $request): JsonResponse
    {
        $eleve = $this->resoudreEleve($request);
        $periodeId = $request->filled('periode_id') ? (int) $request->query('periode_id') : null;

        return response()->json([
            'data' => $this->dashboardEleveService->notesPubliees($eleve, $periodeId, 200),
        ]);
    }

    /**
     * GET /api/eleve/bulletins
     */
    public function bulletins(Request $request): JsonResponse
    {
        $eleve = $this->resoudreEleve($request);

        $bulletins = Bulletin::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->where('statut', StatutBulletin::PUBLIE->value)
            ->whereNull('deleted_at')
            ->with(['periode', 'anneeScolaire'])
            ->orderByDesc('publie_le')
            ->orderByDesc('id')
            ->get()
            ->map(function (Bulletin $b) {
                $snap = $b->snapshot ?? [];

                return [
                    'id' => $b->id,
                    'annee_scolaire' => $b->anneeScolaire?->libelle ?? '-',
                    'periode' => $b->periode?->libelle ?? 'Annuel',
                    'moyenne_generale' => isset($snap['moyenne_generale'])
                        ? (float) $snap['moyenne_generale']
                        : (isset($snap['moyenne_annuelle']) ? (float) $snap['moyenne_annuelle'] : null),
                    'rang' => $snap['rang'] ?? $snap['rang_annuel'] ?? null,
                    'effectif' => $snap['effectif'] ?? null,
                    'decision' => $b->decision ?? ($snap['decision'] ?? null),
                    'lien_pdf' => "/api/bulletins/{$b->id}/pdf",
                    'publie_le' => $b->publie_le?->format('Y-m-d'),
                ];
            })->values();

        return response()->json(['data' => $bulletins]);
    }

    /**
     * GET /api/eleve/absences
     */
    public function absences(Request $request): JsonResponse
    {
        $eleve = $this->resoudreEleve($request);

        $absences = Absence::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->whereNull('deleted_at')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (Absence $a) => [
                'id' => $a->id,
                'date' => $a->date?->format('Y-m-d'),
                'type' => $a->type instanceof \BackedEnum ? $a->type->value : (string) $a->type,
                'justifiee' => (bool) $a->justifiee,
                'duree_minutes' => $a->duree_minutes,
                'motif' => $a->motif,
            ])->values();

        return response()->json(['data' => $absences]);
    }
}
