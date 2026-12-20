<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\ParentEleve;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class VieTerrainController extends Controller
{
    /**
     * POST /api/pointage/qr
     * Scanne le matricule / QR code d'un élève ou enseignant à l'entrée (enregistre présent/retard).
     */
    public function scannerQr(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:100'],
            'heure_limite' => ['nullable', 'string', 'max:5'],
        ]);

        $user = $request->user();
        $etabId = (int) $user->etablissement_id;
        $code = trim($validated['code']);
        $heureLimite = $validated['heure_limite'] ?? '08:00';
        $heureActuelle = now()->format('H:i');
        $statut = $heureActuelle > $heureLimite ? 'retard' : 'present';

        $eleve = Eleve::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('matricule', $code)
            ->first();

        if ($eleve) {
            $id = DB::table('pointages_qr')->insertGetId([
                'etablissement_id' => $etabId,
                'type_personne' => 'eleve',
                'eleve_id' => $eleve->id,
                'code_scanne' => $code,
                'date_pointage' => now()->toDateString(),
                'heure_entree' => now()->format('H:i:s'),
                'statut' => $statut,
                'scanne_par' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'message' => sprintf('Pointage enregistré : %s %s (%s à %s).', $eleve->prenoms, $eleve->nom, $statut, $heureActuelle),
                'data' => [
                    'id' => $id,
                    'type_personne' => 'eleve',
                    'nom_complet' => trim($eleve->prenoms . ' ' . $eleve->nom),
                    'statut' => $statut,
                    'heure_entree' => $heureActuelle,
                ],
            ], 201);
        }

        $enseignant = Enseignant::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('matricule', $code)
            ->first();

        if ($enseignant) {
            $id = DB::table('pointages_qr')->insertGetId([
                'etablissement_id' => $etabId,
                'type_personne' => 'enseignant',
                'enseignant_id' => $enseignant->id,
                'code_scanne' => $code,
                'date_pointage' => now()->toDateString(),
                'heure_entree' => now()->format('H:i:s'),
                'statut' => $statut,
                'scanne_par' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'message' => sprintf('Pointage enseignant enregistré : %s %s (%s).', $enseignant->prenoms, $enseignant->nom, $statut),
                'data' => [
                    'id' => $id,
                    'type_personne' => 'enseignant',
                    'nom_complet' => trim($enseignant->prenoms . ' ' . $enseignant->nom),
                    'statut' => $statut,
                    'heure_entree' => $heureActuelle,
                ],
            ], 201);
        }

        return response()->json(['message' => "Aucun élève ni enseignant trouvé pour le code « {$code} »."], 404);
    }

    /**
     * GET /api/pointage/journal
     */
    public function journalPointage(Request $request): JsonResponse
    {
        $etabId = (int) $request->user()->etablissement_id;
        $date = (string) $request->query('date', now()->toDateString());

        $rows = DB::table('pointages_qr as p')
            ->leftJoin('eleves as e', 'e.id', '=', 'p.eleve_id')
            ->leftJoin('enseignants as ens', 'ens.id', '=', 'p.enseignant_id')
            ->where('p.etablissement_id', $etabId)
            ->where('p.date_pointage', $date)
            ->select([
                'p.*',
                'e.nom as eleve_nom',
                'e.prenoms as eleve_prenoms',
                'ens.nom as ens_nom',
                'ens.prenoms as ens_prenoms',
            ])
            ->orderByDesc('p.id')
            ->limit(200)
            ->get();

        return response()->json(['data' => $rows]);
    }

    /**
     * GET /api/calendrier
     */
    public function calendrierIndex(Request $request): JsonResponse
    {
        $etabId = (int) $request->user()->etablissement_id;
        $items = DB::table('evenements_calendrier')
            ->where('etablissement_id', $etabId)
            ->orderBy('date_debut')
            ->limit(150)
            ->get();

        return response()->json(['data' => $items]);
    }

    /**
     * POST /api/calendrier
     */
    public function calendrierStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'titre' => ['required', 'string', 'max:180'],
            'type' => ['required', 'string', 'in:vacances,composition,examen,reunion,sortie,autre'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:date_debut'],
            'lieu' => ['nullable', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:2000'],
            'frais_participation_fcfa' => ['sometimes', 'integer', 'min:0'],
            'public_vitrine' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        $id = DB::table('evenements_calendrier')->insertGetId([
            'etablissement_id' => (int) $user->etablissement_id,
            'titre' => trim($validated['titre']),
            'type' => $validated['type'],
            'date_debut' => $validated['date_debut'],
            'date_fin' => $validated['date_fin'] ?? $validated['date_debut'],
            'lieu' => $validated['lieu'] ?? null,
            'description' => $validated['description'] ?? null,
            'frais_participation_fcfa' => (int) ($validated['frais_participation_fcfa'] ?? 0),
            'public_vitrine' => (bool) ($validated['public_vitrine'] ?? false),
            'cree_par' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Événement ajouté au calendrier scolaire.', 'data' => DB::table('evenements_calendrier')->find($id)], 201);
    }

    /**
     * GET /api/rendez-vous
     */
    public function rendezVousIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) $user->etablissement_id;

        $query = DB::table('rendez_vous as r')
            ->join('users as up', 'up.id', '=', 'r.parent_user_id')
            ->join('users as ue', 'ue.id', '=', 'r.enseignant_user_id')
            ->leftJoin('eleves as e', 'e.id', '=', 'r.eleve_id')
            ->where('r.etablissement_id', $etabId)
            ->select([
                'r.*',
                'up.name as parent_nom',
                'ue.name as enseignant_nom',
                'e.nom as eleve_nom',
                'e.prenoms as eleve_prenoms',
            ]);

        if ($user->hasRole(Role::PARENT)) {
            $query->where('r.parent_user_id', $user->id);
        } elseif ($user->hasRole(Role::ENSEIGNANT)) {
            $query->where('r.enseignant_user_id', $user->id);
        }

        return response()->json(['data' => $query->orderByDesc('r.date_rdv')->limit(100)->get()]);
    }

    /**
     * POST /api/rendez-vous
     */
    public function rendezVousStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'enseignant_user_id' => ['required', 'integer', 'exists:users,id'],
            'eleve_id' => ['nullable', 'integer', 'exists:eleves,id'],
            'date_rdv' => ['required', 'date'],
            'heure_debut' => ['required', 'string', 'max:5'],
            'heure_fin' => ['nullable', 'string', 'max:5'],
            'motif' => ['required', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $etabId = (int) $user->etablissement_id;

        // Vérifier que le destinataire appartient au même établissement
        $enseignantOk = User::where('id', $validated['enseignant_user_id'])
            ->where('etablissement_id', $etabId)
            ->where('actif', true)
            ->exists();
        if (! $enseignantOk) {
            return response()->json(['message' => 'Interlocuteur introuvable dans votre établissement.'], 403);
        }

        if (! empty($validated['eleve_id'])) {
            $eleveOk = Eleve::withoutGlobalScopes()
                ->where('id', $validated['eleve_id'])
                ->where('etablissement_id', $etabId)
                ->exists();
            if (! $eleveOk) {
                return response()->json(['message' => 'Élève introuvable dans votre établissement.'], 403);
            }
            if ($user->hasRole(Role::PARENT)) {
                $parent = ParentEleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
                $estSonEnfant = $parent && DB::table('eleve_parent')
                    ->where('parent_id', $parent->id)
                    ->where('eleve_id', $validated['eleve_id'])
                    ->exists();
                if (! $estSonEnfant) {
                    return response()->json(['message' => 'Vous ne pouvez prendre rendez-vous que pour vos propres enfants.'], 403);
                }
            }
        }

        $id = DB::table('rendez_vous')->insertGetId([
            'etablissement_id' => $etabId,
            'parent_user_id' => $user->id,
            'enseignant_user_id' => $validated['enseignant_user_id'],
            'eleve_id' => $validated['eleve_id'] ?? null,
            'date_rdv' => $validated['date_rdv'],
            'heure_debut' => $validated['heure_debut'],
            'heure_fin' => $validated['heure_fin'] ?? null,
            'motif' => trim($validated['motif']),
            'statut' => 'demande',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Demande de rendez-vous enregistrée.', 'data' => DB::table('rendez_vous')->find($id)], 201);
    }

    /**
     * PATCH /api/rendez-vous/{id}/statut
     */
    public function rendezVousStatut(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'statut' => ['required', 'string', 'in:confirme,refuse,termine'],
            'reponse_enseignant' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $etabId = (int) $user->etablissement_id;

        $rdv = DB::table('rendez_vous')
            ->where('id', $id)
            ->where('etablissement_id', $etabId)
            ->first();

        if (! $rdv) {
            return response()->json(['message' => 'Rendez-vous introuvable.'], 404);
        }

        // Seul l'enseignant concerné ou l'encadrement/admin peut confirmer/refuser un RDV
        $isEncadrement = $user->hasRole(Role::ADMIN) || in_array($user->role, Role::rolesEncadrement(), true);
        if (! $isEncadrement && (int) $rdv->enseignant_user_id !== (int) $user->id) {
            return response()->json(['message' => 'Seul l\'enseignant concerné ou la direction peut modifier ce rendez-vous.'], 403);
        }

        DB::table('rendez_vous')
            ->where('id', $id)
            ->where('etablissement_id', $etabId)
            ->update([
                'statut' => $validated['statut'],
                'reponse_enseignant' => $validated['reponse_enseignant'] ?? null,
                'updated_at' => now(),
            ]);

        return response()->json(['message' => 'Statut du rendez-vous mis à jour.']);
    }

    /**
     * GET /api/autorisations-sortie
     */
    public function sortiesIndex(Request $request): JsonResponse
    {
        $etabId = (int) $request->user()->etablissement_id;
        $rows = DB::table('autorisations_sortie as a')
            ->join('eleves as e', 'e.id', '=', 'a.eleve_id')
            ->leftJoin('users as u', 'u.id', '=', 'a.valide_par')
            ->where('a.etablissement_id', $etabId)
            ->select([
                'a.*',
                'e.nom as eleve_nom',
                'e.prenoms as eleve_prenoms',
                'e.matricule as eleve_matricule',
                'u.name as valide_par_nom',
            ])
            ->orderByDesc('a.date_sortie')
            ->orderByDesc('a.id')
            ->limit(100)
            ->get();

        return response()->json(['data' => $rows]);
    }

    /**
     * POST /api/autorisations-sortie
     * Valide un départ anticipé et notifie immédiatement le(s) parent(s).
     */
    public function sortiesStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'eleve_id' => ['required', 'integer', 'exists:eleves,id'],
            'date_sortie' => ['required', 'date'],
            'heure_sortie' => ['required', 'string', 'max:5'],
            'motif' => ['required', 'string', 'max:255'],
            'personne_accompagnante' => ['nullable', 'string', 'max:140'],
        ]);

        $user = $request->user();
        $etabId = (int) $user->etablissement_id;
        $eleve = Eleve::withoutGlobalScopes()->where('id', $validated['eleve_id'])->where('etablissement_id', $etabId)->firstOrFail();

        $id = DB::table('autorisations_sortie')->insertGetId([
            'etablissement_id' => $etabId,
            'eleve_id' => $eleve->id,
            'date_sortie' => $validated['date_sortie'],
            'heure_sortie' => $validated['heure_sortie'],
            'motif' => trim($validated['motif']),
            'personne_accompagnante' => $validated['personne_accompagnante'] ?? null,
            'statut' => 'validee',
            'valide_par' => $user->id,
            'parent_notifie_le' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Notification in-app immédiate aux parents de l'élève
        $parentIds = DB::table('eleve_parent')->where('eleve_id', $eleve->id)->pluck('parent_id');
        $parentUsers = User::whereIn('id', ParentEleve::withoutGlobalScopes()->whereIn('id', $parentIds)->pluck('user_id'))
            ->where('actif', true)
            ->get();

        $eleveNom = trim($eleve->prenoms . ' ' . $eleve->nom);
        foreach ($parentUsers as $pu) {
            try {
                $pu->notify(new class($eleveNom, $validated['date_sortie'], $validated['heure_sortie'], $validated['motif']) extends Notification {
                    public function __construct(
                        private readonly string $eleveNom,
                        private readonly string $dateSortie,
                        private readonly string $heureSortie,
                        private readonly string $motif
                    ) {}
                    public function via(object $notifiable): array { return ['database']; }
                    public function toDatabase(object $notifiable): array {
                        return [
                            'type' => 'autorisation_sortie',
                            'titre' => "Autorisation de sortie — {$this->eleveNom}",
                            'message' => "Départ autorisé le {$this->dateSortie} à {$this->heureSortie}. Motif : {$this->motif}.",
                        ];
                    }
                });
            } catch (\Throwable) {
            }
        }

        return response()->json([
            'message' => 'Autorisation de sortie validée et parent(s) notifié(s).',
            'data' => DB::table('autorisations_sortie')->find($id),
        ], 201);
    }

    /**
     * GET /api/materiels
     */
    public function materielsIndex(Request $request): JsonResponse
    {
        $etabId = (int) $request->user()->etablissement_id;
        return response()->json([
            'data' => DB::table('materiels_inventaire')->where('etablissement_id', $etabId)->orderBy('designation')->get(),
        ]);
    }

    /**
     * POST /api/materiels
     */
    public function materielsStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'designation' => ['required', 'string', 'max:180'],
            'categorie' => ['nullable', 'string', 'max:80'],
            'quantite' => ['required', 'integer', 'min:1'],
            'etat' => ['required', 'string', 'in:neuf,bon,usage,hors_service'],
            'responsable' => ['nullable', 'string', 'max:140'],
            'localisation' => ['nullable', 'string', 'max:140'],
        ]);

        $id = DB::table('materiels_inventaire')->insertGetId([
            'etablissement_id' => (int) $request->user()->etablissement_id,
            'designation' => trim($validated['designation']),
            'categorie' => $validated['categorie'] ?? 'Équipement',
            'quantite' => (int) $validated['quantite'],
            'etat' => $validated['etat'],
            'responsable' => $validated['responsable'] ?? null,
            'localisation' => $validated['localisation'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Matériel ajouté à l\'inventaire.', 'data' => DB::table('materiels_inventaire')->find($id)], 201);
    }
}
