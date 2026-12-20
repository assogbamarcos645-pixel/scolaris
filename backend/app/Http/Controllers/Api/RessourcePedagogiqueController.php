<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutInscription;
use App\Http\Controllers\Controller;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\ParentEleve;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RessourcePedagogiqueController extends Controller
{
    public const CATEGORIES = ['cours', 'exercice', 'corrige', 'annale'];

    /**
     * GET /api/ressources
     * Liste les ressources PDF (filtrées automatiquement pour Élève et Parent).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) $user->etablissement_id;

        $query = DB::table('ressources_pedagogiques as r')
            ->leftJoin('classes as c', 'c.id', '=', 'r.classe_id')
            ->leftJoin('matieres as m', 'm.id', '=', 'r.matiere_id')
            ->leftJoin('users as u', 'u.id', '=', 'r.auteur_user_id')
            ->where('r.etablissement_id', $etabId)
            ->whereNull('r.deleted_at')
            ->select([
                'r.id',
                'r.classe_id',
                'r.matiere_id',
                'r.categorie',
                'r.titre',
                'r.description',
                'r.fichier_nom_original',
                'r.fichier_mime',
                'r.fichier_taille',
                'r.date_limite',
                'r.created_at',
                'c.libelle as classe_libelle',
                'm.libelle as matiere_libelle',
                'u.name as auteur_nom',
            ]);

        if ($user->hasRole(Role::ELEVE)) {
            $eleve = Eleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $classeId = $eleve?->inscriptions()
                ->withoutGlobalScopes()
                ->where('statut', StatutInscription::ACTIVE->value)
                ->latest('id')
                ->value('classe_id');

            if (! $classeId) {
                return response()->json(['data' => []]);
            }
            $query->where('r.classe_id', $classeId);
        } elseif ($user->hasRole(Role::PARENT)) {
            $parent = ParentEleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $classeIds = $parent
                ? DB::table('inscriptions')
                    ->whereIn('eleve_id', DB::table('eleve_parent')->where('parent_id', $parent->id)->pluck('eleve_id'))
                    ->where('statut', StatutInscription::ACTIVE->value)
                    ->whereNull('deleted_at')
                    ->pluck('classe_id')
                : collect();

            if ($classeIds->isEmpty()) {
                return response()->json(['data' => []]);
            }
            $query->whereIn('r.classe_id', $classeIds);
        } elseif ($request->filled('classe_id')) {
            $query->where('r.classe_id', (int) $request->query('classe_id'));
        }

        if ($request->filled('categorie') && in_array($request->query('categorie'), self::CATEGORIES, true)) {
            $query->where('r.categorie', $request->query('categorie'));
        }

        $items = $query->orderByDesc('r.created_at')->limit(100)->get();

        return response()->json(['data' => $items]);
    }

    /**
     * POST /api/ressources
     * Dépose un cours, exercice, corrigé ou annale (PDF / document, max 10 Mo).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'classe_id' => ['required', 'integer', 'exists:classes,id'],
            'matiere_id' => ['nullable', 'integer', 'exists:matieres,id'],
            'categorie' => ['required', 'string', Rule::in(self::CATEGORIES)],
            'titre' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'date_limite' => ['nullable', 'date'],
            'fichier' => ['required', 'file', 'mimes:pdf,doc,docx,png,jpg,jpeg', 'max:10240'],
        ]);

        $user = $request->user();
        $etabId = (int) $user->etablissement_id;

        $classe = Classe::withoutGlobalScopes()
            ->where('id', $validated['classe_id'])
            ->where('etablissement_id', $etabId)
            ->firstOrFail();

        $file = $request->file('fichier');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');
        $storedName = Str::uuid()->toString() . '.' . $ext;
        $path = $file->storeAs("ressources/{$etabId}", $storedName, 'local');

        $id = DB::table('ressources_pedagogiques')->insertGetId([
            'etablissement_id' => $etabId,
            'classe_id' => $classe->id,
            'matiere_id' => $validated['matiere_id'] ?? null,
            'auteur_user_id' => $user->id,
            'categorie' => $validated['categorie'],
            'titre' => trim($validated['titre']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'fichier_path' => $path,
            'fichier_nom_original' => $file->getClientOriginalName(),
            'fichier_mime' => $file->getClientMimeType() ?: 'application/pdf',
            'fichier_taille' => (int) $file->getSize(),
            'date_limite' => $validated['date_limite'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $created = DB::table('ressources_pedagogiques')->where('id', $id)->first();

        return response()->json([
            'message' => 'Ressource pédagogique publiée avec succès.',
            'data' => $created,
        ], 201);
    }

    /**
     * GET /api/ressources/{id}/telecharger
     */
    public function telecharger(Request $request, int $id): StreamedResponse|JsonResponse
    {
        $user = $request->user();
        $etabId = (int) $user->etablissement_id;

        $ressource = DB::table('ressources_pedagogiques')
            ->where('id', $id)
            ->where('etablissement_id', $etabId)
            ->whereNull('deleted_at')
            ->first();

        if (! $ressource) {
            return response()->json(['message' => 'Ressource introuvable.'], 404);
        }

        if ($user->hasRole(Role::ELEVE)) {
            $eleve = Eleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $classeId = $eleve?->inscriptions()
                ->withoutGlobalScopes()
                ->where('statut', StatutInscription::ACTIVE->value)
                ->latest('id')
                ->value('classe_id');
            if ((int) $classeId !== (int) $ressource->classe_id) {
                return response()->json(['message' => 'Accès refusé à cette ressource.'], 403);
            }
        } elseif ($user->hasRole(Role::PARENT)) {
            $parent = ParentEleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $classeIds = $parent
                ? DB::table('inscriptions')
                    ->whereIn('eleve_id', DB::table('eleve_parent')->where('parent_id', $parent->id)->pluck('eleve_id'))
                    ->where('statut', StatutInscription::ACTIVE->value)
                    ->whereNull('deleted_at')
                    ->pluck('classe_id')
                    ->map(fn ($cid) => (int) $cid)
                    ->all()
                : [];
            if (! in_array((int) $ressource->classe_id, $classeIds, true)) {
                return response()->json(['message' => 'Accès refusé à cette ressource.'], 403);
            }
        }

        if (! Storage::disk('local')->exists($ressource->fichier_path)) {
            return response()->json(['message' => 'Fichier introuvable sur le serveur.'], 404);
        }

        return Storage::disk('local')->download(
            $ressource->fichier_path,
            $ressource->fichier_nom_original
        );
    }

    /**
     * DELETE /api/ressources/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) $user->etablissement_id;

        $ressource = DB::table('ressources_pedagogiques')
            ->where('id', $id)
            ->where('etablissement_id', $etabId)
            ->whereNull('deleted_at')
            ->first();

        if (! $ressource) {
            return response()->json(['message' => 'Ressource introuvable.'], 404);
        }

        // Seul l'auteur ou l'encadrement/admin peut supprimer une ressource
        $isEncadrement = $user->hasRole(Role::ADMIN) || in_array($user->role, Role::rolesEncadrement(), true);
        if (! $isEncadrement && (int) $ressource->auteur_user_id !== (int) $user->id) {
            return response()->json(['message' => 'Vous ne pouvez supprimer que vos propres ressources.'], 403);
        }

        DB::table('ressources_pedagogiques')
            ->where('id', $id)
            ->update(['deleted_at' => now(), 'updated_at' => now()]);

        return response()->json(['message' => 'Ressource supprimée.']);
    }
}
