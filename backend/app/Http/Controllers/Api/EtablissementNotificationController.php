<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EtablissementNotificationController extends Controller
{
    /**
     * GET /api/etablissement/notifications
     * Paramètres de notification de l'établissement (seuil d'absences, délai relances, canaux actifs).
     * Rôles : directeur, admin.
     */
    public function show(Request $request): JsonResponse
    {
        $etablissement = $request->user()->etablissement;
        if (! $etablissement) {
            abort(404, 'Établissement introuvable.');
        }

        return response()->json([
            'data' => [
                'seuil_absences_notification' => (int) ($etablissement->seuil_absences_notification ?? 3),
                'delai_relances_jours' => (int) ($etablissement->delai_relances_jours ?? 7),
                'canaux_notification_actifs' => $etablissement->canaux_notification_actifs ?? ['database', 'mail', 'sms'],
                'logo_url' => $etablissement->logo_url,
            ],
        ]);
    }

    /**
     * PUT /api/etablissement/notifications
     * Met à jour les paramètres de notification de l'établissement.
     * Rôles : directeur, admin.
     */
    public function update(Request $request): JsonResponse
    {
        $etablissement = $request->user()->etablissement;
        if (! $etablissement) {
            abort(404, 'Établissement introuvable.');
        }

        $validated = $request->validate([
            'seuil_absences_notification' => ['required', 'integer', 'min:1', 'max:50'],
            'delai_relances_jours' => ['required', 'integer', 'min:1', 'max:90'],
            'canaux_notification_actifs' => ['required', 'array', 'min:1'],
            'canaux_notification_actifs.*' => ['string', 'in:database,mail,sms'],
        ]);

        $etablissement->update($validated);

        return response()->json([
            'message' => 'Paramètres de notifications mis à jour avec succès.',
            'data' => [
                'seuil_absences_notification' => (int) $etablissement->seuil_absences_notification,
                'delai_relances_jours' => (int) $etablissement->delai_relances_jours,
                'canaux_notification_actifs' => $etablissement->canaux_notification_actifs,
            ],
        ]);
    }
}
