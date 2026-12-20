<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Etablissement;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExperienceSaasController extends Controller
{
    /**
     * GET /api/recherche-globale?q=...
     * Recherche instantanée Ctrl+K dans les élèves, parents, paiements et classes de l'établissement.
     */
    public function rechercheGlobale(Request $request): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) $user->etablissement_id;
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['eleves' => [], 'parents' => [], 'paiements' => [], 'classes' => []]);
        }

        $like = '%' . mb_strtolower($q) . '%';

        $eleves = DB::table('eleves')
            ->where('etablissement_id', $etabId)
            ->whereNull('deleted_at')
            ->where(function ($sub) use ($like): void {
                $sub->whereRaw('LOWER(nom) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(prenoms) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(matricule) LIKE ?', [$like]);
            })
            ->select(['id', 'nom', 'prenoms', 'matricule'])
            ->limit(6)
            ->get();

        $parents = DB::table('parents')
            ->where('etablissement_id', $etabId)
            ->whereNull('deleted_at')
            ->where(function ($sub) use ($like): void {
                $sub->whereRaw('LOWER(nom) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(prenoms) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(telephone) LIKE ?', [$like]);
            })
            ->select(['id', 'nom', 'prenoms', 'telephone'])
            ->limit(6)
            ->get();

        $paiements = DB::table('paiements as p')
            ->join('eleves as e', 'e.id', '=', 'p.eleve_id')
            ->where('p.etablissement_id', $etabId)
            ->whereNull('p.deleted_at')
            ->where(function ($sub) use ($like): void {
                $sub->whereRaw('LOWER(COALESCE(p.numero_recu, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(e.nom) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(e.prenoms) LIKE ?', [$like]);
            })
            ->select(['p.id', 'p.numero_recu', 'p.montant', 'p.date_paiement', 'e.nom as eleve_nom', 'e.prenoms as eleve_prenoms'])
            ->orderByDesc('p.id')
            ->limit(6)
            ->get();

        $classes = DB::table('classes')
            ->where('etablissement_id', $etabId)
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(libelle) LIKE ?', [$like])
            ->select(['id', 'libelle'])
            ->limit(6)
            ->get();

        return response()->json([
            'eleves' => $eleves,
            'parents' => $parents,
            'paiements' => $paiements,
            'classes' => $classes,
        ]);
    }

    /**
     * GET /api/onboarding/statut
     * Guide pas à pas de configuration initiale d'un établissement (5 étapes).
     */
    public function onboardingStatut(Request $request): JsonResponse
    {
        $etabId = (int) $request->user()->etablissement_id;

        $etapes = [
            [
                'cle' => 'annee',
                'titre' => 'Créer et activer l\'année scolaire',
                'complete' => DB::table('annees_scolaires')->where('etablissement_id', $etabId)->where('est_courante', true)->exists(),
                'lien' => '/directeur/classes',
            ],
            [
                'cle' => 'classes',
                'titre' => 'Configurer les niveaux et classes',
                'complete' => DB::table('classes')->where('etablissement_id', $etabId)->whereNull('deleted_at')->exists(),
                'lien' => '/directeur/classes',
            ],
            [
                'cle' => 'matieres',
                'titre' => 'Importer les matières & coefficients MESTFP',
                'complete' => DB::table('matieres')->where('etablissement_id', $etabId)->whereNull('deleted_at')->exists(),
                'lien' => '/directeur/classes',
            ],
            [
                'cle' => 'frais',
                'titre' => 'Définir le barème de scolarité & échéances',
                'complete' => DB::table('frais')->where('etablissement_id', $etabId)->whereNull('deleted_at')->exists(),
                'lien' => '/directeur/finances',
            ],
            [
                'cle' => 'eleves',
                'titre' => 'Inscrire ou importer les premiers élèves',
                'complete' => DB::table('eleves')->where('etablissement_id', $etabId)->whereNull('deleted_at')->exists(),
                'lien' => '/directeur/eleves',
            ],
        ];

        $done = count(array_filter($etapes, fn ($e) => $e['complete']));

        return response()->json([
            'etapes' => $etapes,
            'progression_pct' => (int) round(($done / count($etapes)) * 100),
            'terminee' => $done === count($etapes),
        ]);
    }

    /**
     * POST /api/auth/demo
     * Mode démo public 1 clic (sans création de compte) sur un compte de démonstration actif.
     */
    public function demoLogin(Request $request): JsonResponse
    {
        $demoEnabled = filter_var(env('APP_DEMO_MODE', ! app()->isProduction()), FILTER_VALIDATE_BOOLEAN);
        if (! $demoEnabled) {
            return response()->json([
                'message' => 'Le mode démonstration public est désactivé sur cet environnement.',
            ], 403);
        }

        $roleDemande = (string) $request->input('role', 'directeur');
        $allowedRoles = [
            'directeur' => Role::DIRECTEUR->value,
            'enseignant' => Role::ENSEIGNANT->value,
            'parent' => Role::PARENT->value,
            'eleve' => Role::ELEVE->value,
        ];

        $role = $allowedRoles[$roleDemande] ?? Role::DIRECTEUR->value;
        $demoEtabCode = env('DEMO_ETABLISSEMENT_CODE');

        $query = User::where('role', $role)
            ->where('actif', true)
            ->whereNotNull('etablissement_id');

        if (is_string($demoEtabCode) && $demoEtabCode !== '') {
            $demoEtabId = Etablissement::withoutGlobalScopes()->where('code', $demoEtabCode)->value('id');
            if ($demoEtabId) {
                $query->where('etablissement_id', $demoEtabId);
            }
        }

        $user = $query->orderBy('id')->first();

        if (! $user) {
            return response()->json(['message' => 'Aucun compte de démonstration disponible pour ce profil.'], 404);
        }

        // Jeton démo à durée de vie limitée (2 heures)
        $token = $user->createToken('demo-session', ['*'], now()->addHours(2))->plainTextToken;
        $etab = $user->etablissement_id ? Etablissement::withoutGlobalScopes()->find($user->etablissement_id) : null;

        return response()->json([
            'message' => 'Connexion au mode démonstration réussie.',
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role instanceof \BackedEnum ? $user->role->value : (string) $user->role,
                'etablissement_id' => $user->etablissement_id,
                'permissions' => $user->effectivePermissions(),
            ],
            'etablissement' => $etab,
        ]);
    }

    /**
     * GET /api/public/etablissements/{code}/vitrine
     * Page vitrine publique complète d'un établissement (présentation, contacts, actualités, lien préinscription).
     */
    public function vitrinePublique(string $code): JsonResponse
    {
        $etab = Etablissement::withoutGlobalScopes()
            ->where('code', $code)
            ->where('actif', true)
            ->first();

        if (! $etab) {
            return response()->json(['message' => 'Établissement introuvable.'], 404);
        }

        $nbEleves = DB::table('eleves')->where('etablissement_id', $etab->id)->whereNull('deleted_at')->count();
        $nbClasses = DB::table('classes')->where('etablissement_id', $etab->id)->whereNull('deleted_at')->count();
        $nbEnseignants = DB::table('enseignants')->where('etablissement_id', $etab->id)->whereNull('deleted_at')->count();

        $actualites = DB::table('evenements_calendrier')
            ->where('etablissement_id', $etab->id)
            ->where('public_vitrine', true)
            ->orderByDesc('date_debut')
            ->limit(6)
            ->get(['id', 'titre', 'type', 'date_debut', 'date_fin', 'lieu', 'description']);

        $niveaux = DB::table('niveaux')
            ->where('etablissement_id', $etab->id)
            ->orderBy('ordre')
            ->pluck('libelle');

        return response()->json([
            'etablissement' => [
                'id' => $etab->id,
                'nom' => $etab->nom,
                'code' => $etab->code,
                'type' => $etab->type instanceof \BackedEnum ? $etab->type->value : (string) $etab->type,
                'ville' => $etab->ville,
                'adresse' => $etab->adresse,
                'telephone' => $etab->telephone,
                'email' => $etab->email,
                'devise' => $etab->devise ?? 'Discipline · Travail · Excellence',
            ],
            'chiffres' => [
                'eleves' => $nbEleves,
                'classes' => $nbClasses,
                'enseignants' => $nbEnseignants,
            ],
            'niveaux' => $niveaux,
            'actualites' => $actualites,
        ]);
    }
}
