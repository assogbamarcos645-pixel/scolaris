<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\JournalAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    /**
     * GET /api/audit
     * Journal d'audit global (notes, paiements, annulations, sanctions, verrouillages).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->hasRole(Role::ADMIN);
        $etabId = $isAdmin
            ? ($request->filled('etablissement_id') ? (int) $request->query('etablissement_id') : null)
            : (int) $user->etablissement_id;

        $baseQuery = JournalAudit::query()
            ->when($etabId !== null, fn ($q) => $q->where('etablissement_id', $etabId));

        $query = clone $baseQuery;

        if ($request->filled('action')) {
            $query->where('action', (string) $request->query('action'));
        }
        if ($request->filled('entite_type')) {
            $query->where('entite_type', (string) $request->query('entite_type'));
        }
        if ($request->filled('date_debut')) {
            $query->whereDate('created_at', '>=', (string) $request->query('date_debut'));
        }
        if ($request->filled('date_fin')) {
            $query->whereDate('created_at', '<=', (string) $request->query('date_fin'));
        }
        if ($request->filled('q')) {
            $term = '%' . trim((string) $request->query('q')) . '%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('resume', 'like', $term)
                    ->orWhere('user_nom', 'like', $term)
                    ->orWhere('action', 'like', $term);
            });
        }

        $limit = min(200, max(10, (int) $request->query('limit', 80)));
        $entries = $query->orderByDesc('created_at')->orderByDesc('id')->limit($limit)->get()
            ->map(fn (JournalAudit $j) => [
                'id' => $j->id,
                'user_id' => $j->user_id,
                'user_nom' => $j->user_nom,
                'user_role' => $j->user_role,
                'action' => $j->action,
                'entite_type' => $j->entite_type,
                'entite_id' => $j->entite_id,
                'resume' => $j->resume,
                'details' => $j->details,
                'ip_address' => $j->ip_address,
                'created_at' => $j->created_at?->format('Y-m-d H:i:s'),
            ])->values();

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'notes' => (clone $baseQuery)->where('entite_type', 'note')->count(),
            'paiements' => (clone $baseQuery)->where('entite_type', 'paiement')->count(),
            'discipline' => (clone $baseQuery)->where('entite_type', 'sanction')->count(),
        ];

        return response()->json([
            'data' => $entries,
            'stats' => $stats,
        ]);
    }
}
