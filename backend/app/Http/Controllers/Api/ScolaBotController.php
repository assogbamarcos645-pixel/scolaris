<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ScolaBotConversation;
use App\Services\ScolaBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ScolaBotController extends Controller
{
    public function __construct(
        protected ScolaBotService $scolaBotService
    ) {}

    /**
     * GET /api/scolabot/suggestions
     * Accueil personnalisé et suggestions adaptées au rôle de l'utilisateur connecté.
     */
    public function suggestions(Request $request): JsonResponse
    {
        return response()->json($this->scolaBotService->suggestionsPourUtilisateur($request->user()));
    }

    /**
     * GET /api/scolabot/conversations
     * Liste des conversations de l'utilisateur connecté (strictement isolées par user_id).
     */
    public function conversations(Request $request): JsonResponse
    {
        if (! Schema::hasTable('scolabot_conversations')) {
            return response()->json(['data' => []]);
        }

        $conversations = ScolaBotConversation::where('user_id', $request->user()->id)
            ->orderByDesc('dernier_message_le')
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(fn (ScolaBotConversation $c) => [
                'id' => $c->id,
                'titre' => $c->titre,
                'dernier_message_le' => $c->dernier_message_le?->toIso8601String(),
                'created_at' => $c->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $conversations]);
    }

    /**
     * GET /api/scolabot/conversations/{conversation}
     * Détail des messages d'une conversation (404 si elle n'appartient pas à l'utilisateur).
     */
    public function show(Request $request, int $conversation): JsonResponse
    {
        $conv = ScolaBotConversation::where('id', $conversation)
            ->where('user_id', $request->user()->id)
            ->with('messages')
            ->firstOrFail();

        return response()->json([
            'conversation' => [
                'id' => $conv->id,
                'titre' => $conv->titre,
                'dernier_message_le' => $conv->dernier_message_le?->toIso8601String(),
            ],
            'messages' => $conv->messages
                ->map(fn ($m) => $this->scolaBotService->formaterMessage($m))
                ->values(),
        ]);
    }

    /**
     * POST /api/scolabot/messages
     * Envoie une question à ScolaBot et retourne la réponse connectée aux données autorisées.
     */
    public function envoyer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:1000'],
            'conversation_id' => ['nullable', 'integer'],
        ], [
            'message.required' => 'Veuillez saisir une question pour ScolaBot.',
            'message.max' => 'La question ne doit pas dépasser 1000 caractères.',
        ]);

        $resultat = $this->scolaBotService->traiterQuestion(
            $request->user(),
            $validated['message'],
            isset($validated['conversation_id']) ? (int) $validated['conversation_id'] : null
        );

        return response()->json($resultat, 201);
    }

    /**
     * DELETE /api/scolabot/conversations/{conversation}
     * Supprime une conversation appartenant à l'utilisateur connecté.
     */
    public function destroy(Request $request, int $conversation): JsonResponse
    {
        $conv = ScolaBotConversation::where('id', $conversation)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $conv->delete();

        return response()->json(['message' => 'Conversation supprimée.']);
    }
}
