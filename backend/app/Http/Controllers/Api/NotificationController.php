<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * GET /api/notifications
     * Liste des notifications in-app de l'utilisateur connecté (non lues en premier).
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->integer('per_page', 15);

        $notifications = $request->user()
            ->notifications()
            ->reorder()
            ->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END ASC')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json($notifications);
    }

    /**
     * POST /api/notifications/{id}/lue
     * Marque une notification spécifique comme lue.
     */
    public function marquerLue(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->first();

        if (! $notification) {
            abort(404, 'Notification introuvable.');
        }

        $notification->markAsRead();

        return response()->json([
            'message' => 'Notification marquée comme lue.',
            'data' => $notification,
        ]);
    }

    /**
     * POST /api/notifications/tout-lire
     * Marque toutes les notifications non lues de l'utilisateur comme lues.
     */
    public function toutLire(Request $request): JsonResponse
    {
        $count = $request->user()->unreadNotifications()->count();
        $request->user()->unreadNotifications->markAsRead();

        return response()->json([
            'message' => 'Toutes les notifications ont été marquées comme lues.',
            'modifiees' => $count,
        ]);
    }

    /**
     * GET /api/notifications/non-lues/count
     * Compte des notifications non lues de l'utilisateur connecté.
     */
    public function countNonLues(Request $request): JsonResponse
    {
        return response()->json([
            'count' => $request->user()->unreadNotifications()->count(),
        ]);
    }
}
