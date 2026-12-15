<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutInscription;
use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\CahierTexte;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\ParentEleve;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CahierTexteController extends Controller
{
    /**
     * GET /api/cahier-texte (filtré par rôle et classe/élève)
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) ($user->etablissement_id ?: $request->query('etablissement_id'));

        $annee = AnneeScolaire::withoutGlobalScopes()
            ->when($etabId, fn ($q) => $q->where('etablissement_id', $etabId))
            ->where('est_courante', true)
            ->first();

        $query = CahierTexte::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->when($etabId, fn ($q) => $q->where('etablissement_id', $etabId))
            ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->with([
                'classe' => fn ($q) => $q->withoutGlobalScopes(),
                'matiere' => fn ($q) => $q->withoutGlobalScopes(),
                'enseignant' => fn ($q) => $q->withoutGlobalScopes(),
            ]);

        if ($user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::withoutGlobalScopes()->where('user_id', $user->id)->first();
            if (! $enseignant) {
                return response()->json(['data' => []]);
            }
            $query->where('enseignant_id', $enseignant->id);
        } elseif ($user->hasRole(Role::ELEVE)) {
            $eleve = Eleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $classeId = $eleve?->inscriptions()
                ->withoutGlobalScopes()
                ->where('statut', StatutInscription::ACTIVE->value)
                ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
                ->latest('id')
                ->value('classe_id');

            if (! $classeId) {
                return response()->json(['data' => []]);
            }
            $query->where('classe_id', $classeId)->where('publie', true);
        } elseif ($user->hasRole(Role::PARENT)) {
            $parent = ParentEleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            if (! $parent) {
                return response()->json(['data' => []]);
            }
            $eleveIds = DB::table('eleve_parent')->where('parent_id', $parent->id)->pluck('eleve_id');
            $eleveIdDemande = $request->filled('eleve_id') ? (int) $request->query('eleve_id') : null;
            if ($eleveIdDemande) {
                if (! $eleveIds->contains($eleveIdDemande)) {
                    return response()->json(['message' => 'Accès refusé pour cet élève.'], 403);
                }
                $eleveIds = collect([$eleveIdDemande]);
            }
            $classeIds = DB::table('inscriptions')
                ->whereIn('eleve_id', $eleveIds)
                ->where('statut', StatutInscription::ACTIVE->value)
                ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
                ->whereNull('deleted_at')
                ->pluck('classe_id');

            if ($classeIds->isEmpty()) {
                return response()->json(['data' => []]);
            }
            $query->whereIn('classe_id', $classeIds)->where('publie', true);
        } else {
            if ($request->filled('classe_id')) {
                $query->where('classe_id', (int) $request->query('classe_id'));
            }
        }

        if ($request->boolean('devoirs_seulement')) {
            $query->whereNotNull('devoirs')->where('devoirs', '!=', '');
        }

        $entries = $query
            ->orderByDesc('date_seance')
            ->orderByDesc('id')
            ->limit(60)
            ->get()
            ->map(fn (CahierTexte $ct) => $this->formater($ct))
            ->values();

        return response()->json(['data' => $entries]);
    }

    /**
     * POST /api/cahier-texte (enseignant sur ses affectations ou direction)
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'classe_id' => ['required', 'integer', 'exists:classes,id'],
            'matiere_id' => ['required', 'integer', 'exists:matieres,id'],
            'date_seance' => ['required', 'date'],
            'titre' => ['required', 'string', 'max:180'],
            'contenu' => ['required', 'string', 'max:5000'],
            'devoirs' => ['nullable', 'string', 'max:3000'],
            'date_limite_devoir' => ['nullable', 'date'],
            'publie' => ['sometimes', 'boolean'],
        ]);

        $classe = Classe::withoutGlobalScopes()->findOrFail($validated['classe_id']);
        $etabId = (int) $classe->etablissement_id;

        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== $etabId) {
            return response()->json(['message' => 'Accès refusé pour cette classe.'], 403);
        }

        $enseignantId = null;
        if ($user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::withoutGlobalScopes()->where('user_id', $user->id)->first();
            if (! $enseignant) {
                return response()->json(['message' => 'Profil enseignant introuvable.'], 403);
            }
            $estAffecte = Affectation::withoutGlobalScopes()
                ->where('enseignant_id', $enseignant->id)
                ->where('classe_id', $classe->id)
                ->where('matiere_id', $validated['matiere_id'])
                ->where('annee_scolaire_id', $classe->annee_scolaire_id)
                ->exists();

            if (! $estAffecte) {
                return response()->json([
                    'message' => 'Vous ne pouvez remplir le cahier de texte que pour vos classes et matières affectées.',
                ], 403);
            }
            $enseignantId = $enseignant->id;
        }

        $entry = CahierTexte::create([
            'etablissement_id' => $etabId,
            'annee_scolaire_id' => $classe->annee_scolaire_id,
            'classe_id' => $classe->id,
            'matiere_id' => $validated['matiere_id'],
            'enseignant_id' => $enseignantId,
            'date_seance' => $validated['date_seance'],
            'titre' => $validated['titre'],
            'contenu' => $validated['contenu'],
            'devoirs' => $validated['devoirs'] ?? null,
            'date_limite_devoir' => $validated['date_limite_devoir'] ?? null,
            'publie' => $validated['publie'] ?? true,
        ]);

        $entry->load([
            'classe' => fn ($q) => $q->withoutGlobalScopes(),
            'matiere' => fn ($q) => $q->withoutGlobalScopes(),
            'enseignant' => fn ($q) => $q->withoutGlobalScopes(),
        ]);

        return response()->json([
            'message' => 'Séance enregistrée dans le cahier de texte.',
            'data' => $this->formater($entry),
        ], 201);
    }

    /**
     * DELETE /api/cahier-texte/{cahierTexte}
     */
    public function destroy(Request $request, CahierTexte $cahierTexte): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== (int) $cahierTexte->etablissement_id) {
            return response()->json(['message' => 'Séance introuvable.'], 404);
        }

        if ($user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::withoutGlobalScopes()->where('user_id', $user->id)->first();
            if (! $enseignant || (int) $cahierTexte->enseignant_id !== (int) $enseignant->id) {
                return response()->json(['message' => 'Vous ne pouvez supprimer que vos propres séances.'], 403);
            }
        }

        $cahierTexte->delete();

        return response()->json(['message' => 'Séance supprimée.']);
    }

    protected function formater(CahierTexte $ct): array
    {
        return [
            'id' => $ct->id,
            'classe_id' => $ct->classe_id,
            'classe_libelle' => $ct->classe?->libelle ?? '-',
            'matiere_id' => $ct->matiere_id,
            'matiere_libelle' => $ct->matiere?->libelle ?? '-',
            'enseignant_id' => $ct->enseignant_id,
            'enseignant_nom' => $ct->enseignant
                ? trim($ct->enseignant->prenoms.' '.$ct->enseignant->nom)
                : null,
            'date_seance' => $ct->date_seance?->format('Y-m-d'),
            'titre' => $ct->titre,
            'contenu' => $ct->contenu,
            'devoirs' => $ct->devoirs,
            'date_limite_devoir' => $ct->date_limite_devoir?->format('Y-m-d'),
            'publie' => (bool) $ct->publie,
        ];
    }
}
