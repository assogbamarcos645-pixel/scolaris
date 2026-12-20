<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutInscription;
use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\MessageDirect;
use App\Models\ParentEleve;
use App\Models\User;
use App\Notifications\MessageDirectNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessagerieController extends Controller
{
    private const ROLES_DIRECTION = [
        Role::DIRECTEUR->value,
        Role::DIRECTEUR_ADJOINT->value,
        Role::CENSEUR->value,
        Role::CENSEUR_ADJOINT->value,
        Role::SURVEILLANT->value,
        Role::SURVEILLANT_ADJOINT->value,
        Role::PREFET_DISCIPLINE->value,
    ];

    /**
     * GET /api/messagerie/contacts
     * Liste les destinataires autorisés pour l'utilisateur connecté dans son établissement.
     */
    public function contacts(Request $request): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) $user->etablissement_id;

        if (! $etabId) {
            return response()->json(['data' => []]);
        }

        $allowedIds = $this->getAuthorizedContactIds($user, $etabId);

        $contacts = User::where('etablissement_id', $etabId)
            ->where('id', '!=', $user->id)
            ->where('actif', true)
            ->when($allowedIds !== null, fn ($q) => $q->whereIn('id', $allowedIds))
            ->orderBy('role')
            ->orderBy('name')
            ->limit(150)
            ->get(['id', 'name', 'email', 'role'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role instanceof \BackedEnum ? $u->role->value : (string) $u->role,
            ])
            ->values();

        return response()->json(['data' => $contacts]);
    }

    /**
     * GET /api/messagerie/messages
     * Boîte de réception + messages envoyés de l'utilisateur connecté.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) $user->etablissement_id;
        $boite = (string) $request->query('boite', 'tous'); // recus | envoyes | tous

        $query = MessageDirect::where('etablissement_id', $etabId)
            ->with([
                'expediteur:id,name,role',
                'destinataire:id,name,role',
                'eleve' => fn ($q) => $q->withoutGlobalScopes()->select('id', 'nom', 'prenoms', 'matricule'),
            ]);

        if ($boite === 'recus') {
            $query->where('destinataire_id', $user->id);
        } elseif ($boite === 'envoyes') {
            $query->where('expediteur_id', $user->id);
        } else {
            $query->where(function ($q) use ($user): void {
                $q->where('destinataire_id', $user->id)
                    ->orWhere('expediteur_id', $user->id);
            });
        }

        $messages = $query->orderByDesc('created_at')->limit(100)->get()->map(function (MessageDirect $m) use ($user) {
            return $this->formatMessage($m, $user->id);
        })->values();

        $nonLus = MessageDirect::where('etablissement_id', $etabId)
            ->where('destinataire_id', $user->id)
            ->whereNull('lu_le')
            ->count();

        return response()->json([
            'data' => $messages,
            'non_lus' => $nonLus,
        ]);
    }

    /**
     * POST /api/messagerie/messages
     * Envoie un message direct entre Administration, Enseignants et Parents.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) $user->etablissement_id;

        if (! $etabId) {
            return response()->json(['message' => 'Établissement requis pour la messagerie.'], 422);
        }

        $validated = $request->validate([
            'destinataire_id' => ['required', 'integer', 'exists:users,id'],
            'eleve_id' => ['nullable', 'integer', 'exists:eleves,id'],
            'objet' => ['required', 'string', 'max:180'],
            'contenu' => ['required', 'string', 'max:5000'],
        ]);

        if ((int) $validated['destinataire_id'] === (int) $user->id) {
            return response()->json(['message' => 'Vous ne pouvez pas vous envoyer un message à vous-même.'], 422);
        }

        $destinataire = User::where('id', $validated['destinataire_id'])
            ->where('etablissement_id', $etabId)
            ->where('actif', true)
            ->first();

        if (! $destinataire) {
            return response()->json(['message' => 'Destinataire introuvable dans votre établissement.'], 404);
        }

        $allowedIds = $this->getAuthorizedContactIds($user, $etabId);
        if ($allowedIds !== null && ! in_array((int) $destinataire->id, $allowedIds, true)) {
            return response()->json(['message' => 'Vous n\'êtes pas autorisé à contacter cet utilisateur.'], 403);
        }

        $eleveId = null;
        if (! empty($validated['eleve_id'])) {
            $eleve = Eleve::withoutGlobalScopes()
                ->where('id', $validated['eleve_id'])
                ->where('etablissement_id', $etabId)
                ->first();
            $eleveId = $eleve?->id;
        }

        $message = MessageDirect::create([
            'etablissement_id' => $etabId,
            'expediteur_id' => $user->id,
            'destinataire_id' => $destinataire->id,
            'eleve_id' => $eleveId,
            'objet' => trim($validated['objet']),
            'contenu' => trim($validated['contenu']),
        ]);

        $message->load([
            'expediteur:id,name,role',
            'destinataire:id,name,role',
            'eleve' => fn ($q) => $q->withoutGlobalScopes()->select('id', 'nom', 'prenoms', 'matricule'),
        ]);

        try {
            $roleStr = $user->role instanceof \BackedEnum ? $user->role->value : (string) $user->role;
            $destinataire->notify(new MessageDirectNotification($message, $user->name, $roleStr));
        } catch (\Throwable) {
            // Ne pas bloquer l'envoi si la notification échoue
        }

        return response()->json([
            'message' => 'Message envoyé avec succès.',
            'data' => $this->formatMessage($message, $user->id),
        ], 201);
    }

    /**
     * POST /api/messagerie/messages/{message}/lu
     */
    public function marquerLu(Request $request, MessageDirect $message): JsonResponse
    {
        $user = $request->user();
        if ((int) $message->destinataire_id !== (int) $user->id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        if (! $message->lu_le) {
            $message->update(['lu_le' => now()]);
        }

        return response()->json([
            'message' => 'Message marqué comme lu.',
            'lu_le' => $message->lu_le?->toIso8601String(),
        ]);
    }

    /**
     * Retourne null si l'utilisateur peut contacter tout l'établissement (Direction/Admin),
     * sinon un tableau d'IDs autorisés.
     *
     * @return list<int>|null
     */
    private function getAuthorizedContactIds(User $user, int $etabId): ?array
    {
        $role = $user->role instanceof \BackedEnum ? $user->role->value : (string) $user->role;

        if ($role === Role::ADMIN->value || in_array($role, self::ROLES_DIRECTION, true)) {
            return null;
        }

        $directionIds = User::where('etablissement_id', $etabId)
            ->whereIn('role', self::ROLES_DIRECTION)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($role === Role::PARENT->value) {
            $parent = ParentEleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $enseignantUserIds = [];
            if ($parent) {
                $eleveIds = DB::table('eleve_parent')->where('parent_id', $parent->id)->pluck('eleve_id');
                $classeIds = DB::table('inscriptions')
                    ->whereIn('eleve_id', $eleveIds)
                    ->where('statut', StatutInscription::ACTIVE->value)
                    ->whereNull('deleted_at')
                    ->pluck('classe_id');

                $enseignantIds = Affectation::withoutGlobalScopes()
                    ->whereIn('classe_id', $classeIds)
                    ->pluck('enseignant_id');

                $enseignantUserIds = Enseignant::withoutGlobalScopes()
                    ->whereIn('id', $enseignantIds)
                    ->whereNotNull('user_id')
                    ->pluck('user_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }

            return array_values(array_unique(array_merge($directionIds, $enseignantUserIds)));
        }

        if ($role === Role::ENSEIGNANT->value) {
            $enseignant = Enseignant::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $parentUserIds = [];
            $collegueUserIds = User::where('etablissement_id', $etabId)
                ->where('role', Role::ENSEIGNANT->value)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if ($enseignant) {
                $classeIds = Affectation::withoutGlobalScopes()
                    ->where('enseignant_id', $enseignant->id)
                    ->pluck('classe_id');

                $eleveIds = DB::table('inscriptions')
                    ->whereIn('classe_id', $classeIds)
                    ->where('statut', StatutInscription::ACTIVE->value)
                    ->whereNull('deleted_at')
                    ->pluck('eleve_id');

                $parentIds = DB::table('eleve_parent')
                    ->whereIn('eleve_id', $eleveIds)
                    ->pluck('parent_id');

                $parentUserIds = ParentEleve::withoutGlobalScopes()
                    ->whereIn('id', $parentIds)
                    ->whereNotNull('user_id')
                    ->pluck('user_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }

            return array_values(array_unique(array_merge($directionIds, $collegueUserIds, $parentUserIds)));
        }

        // Élève : uniquement la direction
        return $directionIds;
    }

    /** @return array<string, mixed> */
    private function formatMessage(MessageDirect $m, int $currentUserId): array
    {
        return [
            'id' => $m->id,
            'objet' => $m->objet,
            'contenu' => $m->contenu,
            'est_envoye' => (int) $m->expediteur_id === $currentUserId,
            'lu_le' => $m->lu_le?->format('Y-m-d H:i'),
            'created_at' => $m->created_at?->format('Y-m-d H:i'),
            'expediteur' => $m->expediteur ? [
                'id' => $m->expediteur->id,
                'name' => $m->expediteur->name,
                'role' => $m->expediteur->role instanceof \BackedEnum ? $m->expediteur->role->value : (string) $m->expediteur->role,
            ] : null,
            'destinataire' => $m->destinataire ? [
                'id' => $m->destinataire->id,
                'name' => $m->destinataire->name,
                'role' => $m->destinataire->role instanceof \BackedEnum ? $m->destinataire->role->value : (string) $m->destinataire->role,
            ] : null,
            'eleve' => $m->eleve ? [
                'id' => $m->eleve->id,
                'nom_complet' => trim($m->eleve->prenoms . ' ' . $m->eleve->nom),
                'matricule' => $m->eleve->matricule,
            ] : null,
        ];
    }
}
