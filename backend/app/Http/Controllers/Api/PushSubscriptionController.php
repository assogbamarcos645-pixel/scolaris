<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    /**
     * GET /api/push/config
     */
    public function config(Request $request): JsonResponse
    {
        $user = $request->user();
        $publicKey = (string) env('VAPID_PUBLIC_KEY', '');
        $count = PushSubscription::where('user_id', $user->id)->count();

        return response()->json([
            'vapid_public_key' => $publicKey ?: null,
            'vapid_configured' => $publicKey !== '',
            'subscribed' => $count > 0,
            'subscriptions_count' => $count,
        ]);
    }

    /**
     * POST /api/push/subscribe
     */
    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000'],
            'keys.p256dh' => ['nullable', 'string', 'max:255'],
            'keys.auth' => ['nullable', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'string', 'max:32'],
        ]);

        $user = $request->user();
        $endpoint = trim($validated['endpoint']);
        $hash = hash('sha256', $endpoint);

        $sub = PushSubscription::updateOrCreate(
            [
                'user_id' => $user->id,
                'endpoint_hash' => $hash,
            ],
            [
                'etablissement_id' => $user->etablissement_id,
                'endpoint' => $endpoint,
                'public_key' => $validated['keys']['p256dh'] ?? null,
                'auth_token' => $validated['keys']['auth'] ?? null,
                'content_encoding' => $validated['content_encoding'] ?? 'aes128gcm',
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ]
        );

        return response()->json([
            'message' => 'Abonnement aux notifications push activé sur cet appareil.',
            'data' => [
                'id' => $sub->id,
                'subscribed' => true,
            ],
        ], 201);
    }

    /**
     * POST /api/push/unsubscribe
     */
    public function unsubscribe(Request $request): JsonResponse
    {
        $user = $request->user();
        $endpoint = $request->input('endpoint');

        $query = PushSubscription::where('user_id', $user->id);
        if (is_string($endpoint) && $endpoint !== '') {
            $query->where('endpoint_hash', hash('sha256', trim($endpoint)));
        }

        $deleted = $query->delete();

        return response()->json([
            'message' => $deleted > 0
                ? 'Notifications push désactivées pour cet appareil.'
                : 'Aucun abonnement actif trouvé.',
            'subscribed' => PushSubscription::where('user_id', $user->id)->exists(),
        ]);
    }
}
