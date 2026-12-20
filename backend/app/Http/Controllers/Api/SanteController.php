<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Eleve;
use App\Models\ParentEleve;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SanteController extends Controller
{
    /**
     * GET /api/sante/dossiers
     * Liste des dossiers médicaux & visites infirmerie récentes (Encadrement).
     */
    public function index(Request $request): JsonResponse
    {
        $etabId = (int) $request->user()->etablissement_id;

        $dossiers = DB::table('dossiers_sante as d')
            ->join('eleves as e', 'e.id', '=', 'd.eleve_id')
            ->where('d.etablissement_id', $etabId)
            ->select([
                'd.*',
                'e.nom as eleve_nom',
                'e.prenoms as eleve_prenoms',
                'e.matricule as eleve_matricule',
            ])
            ->orderByDesc('d.updated_at')
            ->limit(150)
            ->get();

        $visites = DB::table('visites_infirmerie as v')
            ->join('eleves as e', 'e.id', '=', 'v.eleve_id')
            ->leftJoin('users as u', 'u.id', '=', 'v.enregistre_par')
            ->where('v.etablissement_id', $etabId)
            ->select([
                'v.*',
                'e.nom as eleve_nom',
                'e.prenoms as eleve_prenoms',
                'e.matricule as eleve_matricule',
                'u.name as auteur_nom',
            ])
            ->orderByDesc('v.date_visite')
            ->orderByDesc('v.id')
            ->limit(100)
            ->get();

        return response()->json([
            'dossiers' => $dossiers,
            'visites' => $visites,
        ]);
    }

    /**
     * GET /api/eleves/{eleve}/dossier-sante
     */
    public function show(Request $request, Eleve $eleve): JsonResponse
    {
        $this->verifierAccesLecture($request->user(), $eleve);

        $dossier = DB::table('dossiers_sante')
            ->where('eleve_id', $eleve->id)
            ->first();

        $visites = DB::table('visites_infirmerie as v')
            ->leftJoin('users as u', 'u.id', '=', 'v.enregistre_par')
            ->where('v.eleve_id', $eleve->id)
            ->select(['v.*', 'u.name as auteur_nom'])
            ->orderByDesc('v.date_visite')
            ->orderByDesc('v.id')
            ->get();

        return response()->json([
            'eleve' => [
                'id' => $eleve->id,
                'nom_complet' => trim($eleve->prenoms . ' ' . $eleve->nom),
                'matricule' => $eleve->matricule,
            ],
            'dossier' => $dossier,
            'visites' => $visites,
        ]);
    }

    /**
     * PUT /api/eleves/{eleve}/dossier-sante
     */
    public function upsert(Request $request, Eleve $eleve): JsonResponse
    {
        $validated = $request->validate([
            'groupe_sanguin' => ['nullable', 'string', 'max:10'],
            'allergies' => ['nullable', 'string', 'max:2000'],
            'pathologies_chroniques' => ['nullable', 'string', 'max:2000'],
            'traitements_en_cours' => ['nullable', 'string', 'max:2000'],
            'vaccinations' => ['nullable', 'string', 'max:2000'],
            'contact_urgence_nom' => ['nullable', 'string', 'max:140'],
            'contact_urgence_telephone' => ['nullable', 'string', 'max:40'],
            'medecin_traitant' => ['nullable', 'string', 'max:140'],
            'observations' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::table('dossiers_sante')->updateOrInsert(
            ['eleve_id' => $eleve->id],
            array_merge($validated, [
                'etablissement_id' => $eleve->etablissement_id,
                'updated_at' => now(),
                'created_at' => now(),
            ])
        );

        $dossier = DB::table('dossiers_sante')->where('eleve_id', $eleve->id)->first();

        return response()->json([
            'message' => 'Dossier de santé enregistré avec succès.',
            'data' => $dossier,
        ]);
    }

    /**
     * POST /api/eleves/{eleve}/visites-infirmerie
     */
    public function storeVisite(Request $request, Eleve $eleve): JsonResponse
    {
        $validated = $request->validate([
            'date_visite' => ['required', 'date'],
            'motif' => ['required', 'string', 'max:180'],
            'soins_prodigues' => ['nullable', 'string', 'max:2000'],
            'orientation' => ['nullable', 'string', 'max:120'],
            'parent_prevenu' => ['sometimes', 'boolean'],
        ]);

        $id = DB::table('visites_infirmerie')->insertGetId([
            'etablissement_id' => $eleve->etablissement_id,
            'eleve_id' => $eleve->id,
            'enregistre_par' => $request->user()?->id,
            'date_visite' => $validated['date_visite'],
            'motif' => trim($validated['motif']),
            'soins_prodigues' => isset($validated['soins_prodigues']) ? trim($validated['soins_prodigues']) : null,
            'orientation' => $validated['orientation'] ?? 'retour_classe',
            'parent_prevenu' => (bool) ($validated['parent_prevenu'] ?? false),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Visite à l\'infirmerie enregistrée.',
            'data' => DB::table('visites_infirmerie')->where('id', $id)->first(),
        ], 201);
    }

    private function verifierAccesLecture($user, Eleve $eleve): void
    {
        if (! $user) {
            abort(401);
        }
        if ($user->hasRole(Role::ELEVE)) {
            if ((int) $eleve->user_id !== (int) $user->id) {
                abort(403, 'Accès refusé.');
            }
            return;
        }
        if ($user->hasRole(Role::PARENT)) {
            $parent = ParentEleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $ok = $parent && DB::table('eleve_parent')
                ->where('parent_id', $parent->id)
                ->where('eleve_id', $eleve->id)
                ->exists();
            if (! $ok) {
                abort(403, 'Accès refusé.');
            }
            return;
        }
        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== (int) $eleve->etablissement_id) {
            abort(403);
        }
    }
}
