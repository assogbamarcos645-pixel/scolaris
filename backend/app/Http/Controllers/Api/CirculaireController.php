<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutInscription;
use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Circulaire;
use App\Models\Eleve;
use App\Models\Niveau;
use App\Models\ParentEleve;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CirculaireController extends Controller
{
    /**
     * GET /api/circulaires (filtré automatiquement selon le rôle connecté)
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) ($user->etablissement_id ?: $request->query('etablissement_id'));

        $query = Circulaire::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->whereNull('deleted_at')
            ->with([
                'auteur',
                'classe' => fn ($q) => $q->withoutGlobalScopes(),
            ]);

        if ($user->hasRole(Role::PARENT)) {
            $parent = ParentEleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $classeIds = $parent
                ? DB::table('inscriptions')
                    ->whereIn('eleve_id', DB::table('eleve_parent')->where('parent_id', $parent->id)->pluck('eleve_id'))
                    ->where('statut', StatutInscription::ACTIVE->value)
                    ->whereNull('deleted_at')
                    ->pluck('classe_id')
                : collect();

            $query->where(function ($q) use ($classeIds): void {
                $q->whereIn('cible', ['tous', 'parents']);
                if ($classeIds->isNotEmpty()) {
                    $q->orWhere(function ($sub) use ($classeIds): void {
                        $sub->where('cible', 'classe')->whereIn('classe_id', $classeIds);
                    });
                }
            });
        } elseif ($user->hasRole(Role::ELEVE)) {
            $eleve = Eleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $classeId = $eleve?->inscriptions()
                ->withoutGlobalScopes()
                ->where('statut', StatutInscription::ACTIVE->value)
                ->latest('id')
                ->value('classe_id');

            $query->where(function ($q) use ($classeId): void {
                $q->whereIn('cible', ['tous', 'eleves']);
                if ($classeId) {
                    $q->orWhere(function ($sub) use ($classeId): void {
                        $sub->where('cible', 'classe')->where('classe_id', $classeId);
                    });
                }
            });
        } elseif ($user->hasRole(Role::ENSEIGNANT)) {
            $query->whereIn('cible', ['tous', 'enseignants']);
        }

        $items = $query
            ->orderByDesc('publie_le')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (Circulaire $c) => [
                'id' => $c->id,
                'cible' => $c->cible,
                'classe_id' => $c->classe_id,
                'classe_libelle' => $c->classe?->libelle,
                'titre' => $c->titre,
                'contenu' => $c->contenu,
                'priorite' => $c->priorite,
                'auteur' => $c->auteur?->name ?? 'Direction',
                'publie_le' => $c->publie_le?->format('Y-m-d H:i') ?? $c->created_at?->format('Y-m-d H:i'),
            ])->values();

        return response()->json(['data' => $items]);
    }

    /**
     * POST /api/circulaires (Direction / Encadrement)
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cible' => ['required', 'string', Rule::in(['tous', 'parents', 'enseignants', 'eleves', 'classe'])],
            'classe_id' => ['nullable', 'integer', 'exists:classes,id'],
            'titre' => ['required', 'string', 'max:180'],
            'contenu' => ['required', 'string', 'max:5000'],
            'priorite' => ['sometimes', 'string', Rule::in(['normale', 'importante', 'urgente'])],
        ]);

        $user = $request->user();
        $etabId = (int) $user->etablissement_id;
        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('est_courante', true)
            ->first();

        $circulaire = Circulaire::create([
            'etablissement_id' => $etabId,
            'annee_scolaire_id' => $annee?->id,
            'auteur_user_id' => $user->id,
            'cible' => $validated['cible'],
            'classe_id' => $validated['cible'] === 'classe' ? ($validated['classe_id'] ?? null) : null,
            'titre' => $validated['titre'],
            'contenu' => $validated['contenu'],
            'priorite' => $validated['priorite'] ?? 'normale',
            'publie_le' => now(),
        ]);

        return response()->json([
            'message' => 'Circulaire officielle publiée avec succès.',
            'data' => $circulaire,
        ], 201);
    }

    /**
     * DELETE /api/circulaires/{circulaire}
     */
    public function destroy(Request $request, Circulaire $circulaire): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== (int) $circulaire->etablissement_id) {
            return response()->json(['message' => 'Circulaire introuvable.'], 404);
        }

        $circulaire->delete();

        return response()->json(['message' => 'Circulaire supprimée.']);
    }

    /**
     * POST /api/niveaux/initialiser-primaire
     * Initialise en 1 clic les 6 niveaux officiels du Cycle Primaire béninois (CI → CM2).
     */
    public function initialiserPrimaire(Request $request): JsonResponse
    {
        $etabId = (int) $request->user()->etablissement_id;
        if (! $etabId) {
            return response()->json(['message' => 'Établissement requis.'], 422);
        }

        $niveauxPrimaire = [
            ['libelle' => 'CI', 'ordre' => 1],
            ['libelle' => 'CP', 'ordre' => 2],
            ['libelle' => 'CE1', 'ordre' => 3],
            ['libelle' => 'CE2', 'ordre' => 4],
            ['libelle' => 'CM1', 'ordre' => 5],
            ['libelle' => 'CM2', 'ordre' => 6],
        ];

        $crees = 0;
        foreach ($niveauxPrimaire as $n) {
            $existant = Niveau::withoutGlobalScopes()
                ->where('etablissement_id', $etabId)
                ->where('libelle', $n['libelle'])
                ->first();

            if (! $existant) {
                Niveau::create([
                    'etablissement_id' => $etabId,
                    'libelle' => $n['libelle'],
                    'cycle' => 'primaire',
                    'ordre' => $n['ordre'],
                ]);
                $crees++;
            }
        }

        return response()->json([
            'message' => $crees > 0
                ? "{$crees} niveau(x) du cycle Primaire (CI → CM2) initialisé(s)."
                : 'Les niveaux du cycle Primaire (CI → CM2) sont déjà configurés.',
            'data' => ['crees' => $crees],
        ], 201);
    }
}
