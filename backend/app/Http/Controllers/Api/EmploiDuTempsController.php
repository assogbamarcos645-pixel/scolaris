<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutInscription;
use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\CreneauEmploiDuTemps;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\ParentEleve;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmploiDuTempsController extends Controller
{
    /**
     * GET /api/emploi-du-temps (filtré par classe_id, enseignant_id, ou rôle connecté)
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) ($user->etablissement_id ?: $request->query('etablissement_id'));

        $annee = AnneeScolaire::withoutGlobalScopes()
            ->when($etabId, fn ($q) => $q->where('etablissement_id', $etabId))
            ->where('est_courante', true)
            ->first();

        $query = CreneauEmploiDuTemps::withoutGlobalScopes()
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
            $query->where('classe_id', $classeId);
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
            $query->whereIn('classe_id', $classeIds);
        } else {
            if ($request->filled('classe_id')) {
                $query->where('classe_id', (int) $request->query('classe_id'));
            }
            if ($request->filled('enseignant_id')) {
                $query->where('enseignant_id', (int) $request->query('enseignant_id'));
            }
        }

        $creneaux = $query
            ->orderBy('jour_semaine')
            ->orderBy('heure_debut')
            ->get()
            ->map(fn (CreneauEmploiDuTemps $c) => $this->formaterCreneau($c))
            ->values();

        return response()->json(['data' => $creneaux]);
    }

    /**
     * POST /api/emploi-du-temps (détection automatique des conflits classe / enseignant / salle)
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'classe_id' => ['required', 'integer', 'exists:classes,id'],
            'matiere_id' => ['required', 'integer', 'exists:matieres,id'],
            'enseignant_id' => ['nullable', 'integer', 'exists:enseignants,id'],
            'jour_semaine' => ['required', 'integer', 'between:1,6'],
            'heure_debut' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'heure_fin' => ['required', 'regex:/^\d{2}:\d{2}$/', 'after:heure_debut'],
            'salle' => ['nullable', 'string', 'max:60'],
            'type_seance' => ['sometimes', 'in:regulier,rattrapage,occasionnel'],
            'date_specifique' => ['nullable', 'date', 'required_if:type_seance,rattrapage', 'required_if:type_seance,occasionnel'],
            'motif' => ['nullable', 'string', 'max:200'],
        ]);

        $classe = Classe::withoutGlobalScopes()->findOrFail($validated['classe_id']);
        $etabId = (int) $classe->etablissement_id;

        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== $etabId) {
            return response()->json(['message' => 'Accès refusé pour cette classe.'], 403);
        }

        $typeSeance = $validated['type_seance'] ?? CreneauEmploiDuTemps::TYPE_REGULIER;
        $dateSpecifique = $typeSeance === CreneauEmploiDuTemps::TYPE_REGULIER
            ? null
            : ($validated['date_specifique'] ?? null);

        // Règle métier : une fois l'emploi du temps officiel verrouillé, seuls les rattrapages ou séances occasionnelles sont autorisés
        if ($classe->edt_verrouille && $typeSeance === CreneauEmploiDuTemps::TYPE_REGULIER) {
            return response()->json([
                'message' => 'L\'emploi du temps officiel de cette classe est verrouillé pour l\'année scolaire. Seuls les cours de rattrapage ou séances occasionnelles peuvent être ajoutés.',
                'errors' => [
                    'type_seance' => ['Emploi du temps verrouillé : choisissez Rattrapage ou Séance occasionnelle.'],
                ],
            ], 422);
        }

        $conflit = $this->detecterConflit(
            $etabId,
            (int) $classe->annee_scolaire_id,
            (int) $validated['classe_id'],
            isset($validated['enseignant_id']) ? (int) $validated['enseignant_id'] : null,
            (int) $validated['jour_semaine'],
            $validated['heure_debut'],
            $validated['heure_fin'],
            $validated['salle'] ?? null,
            null,
            $dateSpecifique
        );

        if ($conflit) {
            return response()->json([
                'message' => $conflit,
                'errors' => ['heure_debut' => [$conflit]],
            ], 422);
        }

        $creneau = CreneauEmploiDuTemps::create([
            'etablissement_id' => $etabId,
            'annee_scolaire_id' => $classe->annee_scolaire_id,
            'classe_id' => $validated['classe_id'],
            'matiere_id' => $validated['matiere_id'],
            'enseignant_id' => $validated['enseignant_id'] ?? null,
            'jour_semaine' => $validated['jour_semaine'],
            'heure_debut' => $validated['heure_debut'],
            'heure_fin' => $validated['heure_fin'],
            'salle' => isset($validated['salle']) ? trim($validated['salle']) : null,
            'type_seance' => $typeSeance,
            'date_specifique' => $dateSpecifique,
            'motif' => isset($validated['motif']) ? trim($validated['motif']) : null,
        ]);

        $creneau->load([
            'classe' => fn ($q) => $q->withoutGlobalScopes(),
            'matiere' => fn ($q) => $q->withoutGlobalScopes(),
            'enseignant' => fn ($q) => $q->withoutGlobalScopes(),
        ]);

        $labelType = match ($typeSeance) {
            CreneauEmploiDuTemps::TYPE_RATTRAPAGE => 'Cours de rattrapage ajouté à l\'emploi du temps.',
            CreneauEmploiDuTemps::TYPE_OCCASIONNEL => 'Séance occasionnelle ajoutée à l\'emploi du temps.',
            default => 'Créneau ajouté à l\'emploi du temps.',
        };

        return response()->json([
            'message' => $labelType,
            'data' => $this->formaterCreneau($creneau),
        ], 201);
    }

    /**
     * POST /api/emploi-du-temps/verrouiller
     * Valide et verrouille définitivement l'emploi du temps de base d'une classe pour l'année scolaire.
     */
    public function verrouiller(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'classe_id' => ['required', 'integer', 'exists:classes,id'],
        ]);

        $user = $request->user();
        $classe = Classe::withoutGlobalScopes()->findOrFail($validated['classe_id']);
        $etabId = (int) $classe->etablissement_id;

        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== $etabId) {
            return response()->json(['message' => 'Accès refusé pour cette classe.'], 403);
        }

        if ($classe->edt_verrouille) {
            return response()->json([
                'message' => "L'emploi du temps de {$classe->libelle} est déjà verrouillé.",
                'data' => [
                    'classe_id' => $classe->id,
                    'edt_verrouille' => true,
                    'edt_verrouille_le' => $classe->edt_verrouille_le?->toIso8601String(),
                ],
            ]);
        }

        $nbCreneaux = CreneauEmploiDuTemps::withoutGlobalScopes()
            ->where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $classe->annee_scolaire_id)
            ->whereNull('deleted_at')
            ->count();

        if ($nbCreneaux === 0) {
            return response()->json([
                'message' => 'Ajoutez au moins un créneau avant de verrouiller l\'emploi du temps officiel.',
            ], 422);
        }

        $classe->update([
            'edt_verrouille' => true,
            'edt_verrouille_le' => now(),
        ]);

        \App\Services\AuditService::enregistrer(
            action: 'edt.verrouille',
            entiteType: 'emploi_du_temps',
            entiteId: $classe->id,
            resume: "Emploi du temps annuel verrouillé pour la classe {$classe->libelle}",
            details: ['classe_id' => $classe->id, 'nb_creneaux' => $nbCreneaux],
            user: $user,
            etablissementId: $etabId
        );

        return response()->json([
            'message' => "Emploi du temps de {$classe->libelle} validé et verrouillé pour l'année scolaire. Seuls les cours de rattrapage et séances occasionnelles pourront désormais être ajoutés.",
            'data' => [
                'classe_id' => $classe->id,
                'edt_verrouille' => true,
                'edt_verrouille_le' => $classe->edt_verrouille_le?->toIso8601String(),
            ],
        ]);
    }

    /**
     * DELETE /api/emploi-du-temps/{creneau}
     */
    public function destroy(Request $request, CreneauEmploiDuTemps $creneau): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== (int) $creneau->etablissement_id) {
            return response()->json(['message' => 'Créneau introuvable.'], 404);
        }

        $classe = Classe::withoutGlobalScopes()->find($creneau->classe_id);
        $typeSeance = $creneau->type_seance ?: CreneauEmploiDuTemps::TYPE_REGULIER;

        if ($classe?->edt_verrouille && $typeSeance === CreneauEmploiDuTemps::TYPE_REGULIER) {
            return response()->json([
                'message' => 'Impossible de supprimer un cours régulier : l\'emploi du temps officiel de cette classe est verrouillé pour l\'année scolaire.',
            ], 422);
        }

        $creneau->delete();

        return response()->json(['message' => 'Créneau supprimé de l\'emploi du temps.']);
    }

    /**
     * POST /api/emploi-du-temps/generer-auto
     * Génère automatiquement des créneaux sans conflit (classe / enseignant) pour une classe à partir de ses affectations.
     */
    public function genererAuto(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'classe_id' => ['required', 'integer', 'exists:classes,id'],
            'reinitialiser' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        $classe = Classe::withoutGlobalScopes()->findOrFail($validated['classe_id']);
        $etabId = (int) $classe->etablissement_id;

        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== $etabId) {
            return response()->json(['message' => 'Accès refusé pour cette classe.'], 403);
        }

        if ($classe->edt_verrouille) {
            return response()->json([
                'message' => 'L\'emploi du temps officiel de cette classe est déjà verrouillé pour l\'année scolaire et ne peut plus être régénéré.',
            ], 422);
        }

        if ($request->boolean('reinitialiser')) {
            CreneauEmploiDuTemps::withoutGlobalScopes()
                ->where('classe_id', $classe->id)
                ->where('annee_scolaire_id', $classe->annee_scolaire_id)
                ->delete();
        }

        $affectations = \App\Models\Affectation::withoutGlobalScopes()
            ->where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $classe->annee_scolaire_id)
            ->get();

        if ($affectations->isEmpty()) {
            return response()->json([
                'message' => 'Aucune affectation enseignant/matière trouvée pour cette classe.',
            ], 422);
        }

        $plages = [
            ['08:00', '10:00'],
            ['10:15', '12:15'],
            ['15:00', '17:00'],
        ];

        $crees = 0;
        foreach ($affectations as $aff) {
            $place = false;
            for ($jour = 1; $jour <= 5 && ! $place; $jour++) {
                foreach ($plages as [$debut, $fin]) {
                    $conflit = $this->detecterConflit(
                        $etabId,
                        (int) $classe->annee_scolaire_id,
                        (int) $classe->id,
                        $aff->enseignant_id ? (int) $aff->enseignant_id : null,
                        $jour,
                        $debut,
                        $fin,
                        null
                    );

                    if (! $conflit) {
                        CreneauEmploiDuTemps::create([
                            'etablissement_id' => $etabId,
                            'annee_scolaire_id' => $classe->annee_scolaire_id,
                            'classe_id' => $classe->id,
                            'matiere_id' => $aff->matiere_id,
                            'enseignant_id' => $aff->enseignant_id,
                            'jour_semaine' => $jour,
                            'heure_debut' => $debut,
                            'heure_fin' => $fin,
                            'salle' => $classe->libelle,
                        ]);
                        $crees++;
                        $place = true;
                        break;
                    }
                }
            }
        }

        return response()->json([
            'message' => "{$crees} créneau(x) généré(s) automatiquement sans conflit pour {$classe->libelle}.",
            'data' => ['creneaux_crees' => $crees],
        ], 201);
    }

    protected function detecterConflit(
        int $etabId,
        int $anneeId,
        int $classeId,
        ?int $enseignantId,
        int $jour,
        string $debut,
        string $fin,
        ?string $salle,
        ?int $ignoreId = null,
        ?string $dateSpecifique = null
    ): ?string {
        $base = CreneauEmploiDuTemps::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('annee_scolaire_id', $anneeId)
            ->where('jour_semaine', $jour)
            ->whereNull('deleted_at')
            ->where('heure_debut', '<', $fin)
            ->where('heure_fin', '>', $debut)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->when($dateSpecifique !== null, function ($q) use ($dateSpecifique): void {
                // Une séance ponctuelle entre en conflit avec les cours réguliers OU une autre séance ponctuelle à la même date
                $q->where(function ($sub) use ($dateSpecifique): void {
                    $sub->where('type_seance', CreneauEmploiDuTemps::TYPE_REGULIER)
                        ->orWhereNull('type_seance')
                        ->orWhereDate('date_specifique', $dateSpecifique);
                });
            });

        if ((clone $base)->where('classe_id', $classeId)->exists()) {
            return 'Conflit d\'horaire : cette classe a déjà un cours programmé sur ce créneau.';
        }

        if ($enseignantId && (clone $base)->where('enseignant_id', $enseignantId)->exists()) {
            return 'Conflit d\'horaire : cet enseignant intervient déjà dans une autre classe sur ce créneau.';
        }

        $salleNettoyee = $salle ? trim($salle) : '';
        if ($salleNettoyee !== '' && (clone $base)->where('salle', $salleNettoyee)->exists()) {
            return "Conflit de salle : la salle {$salleNettoyee} est déjà occupée sur ce créneau.";
        }

        return null;
    }

    protected function formaterCreneau(CreneauEmploiDuTemps $c): array
    {
        return [
            'id' => $c->id,
            'classe_id' => $c->classe_id,
            'classe_libelle' => $c->classe?->libelle ?? '-',
            'matiere_id' => $c->matiere_id,
            'matiere_libelle' => $c->matiere?->libelle ?? '-',
            'enseignant_id' => $c->enseignant_id,
            'enseignant_nom' => $c->enseignant
                ? trim($c->enseignant->prenoms.' '.$c->enseignant->nom)
                : null,
            'jour_semaine' => $c->jour_semaine,
            'jour_libelle' => CreneauEmploiDuTemps::JOURS[$c->jour_semaine] ?? (string) $c->jour_semaine,
            'heure_debut' => $c->heure_debut,
            'heure_fin' => $c->heure_fin,
            'salle' => $c->salle,
            'type_seance' => $c->type_seance ?: CreneauEmploiDuTemps::TYPE_REGULIER,
            'date_specifique' => $c->date_specifique?->format('Y-m-d'),
            'motif' => $c->motif,
            'classe_edt_verrouille' => (bool) ($c->classe?->edt_verrouille ?? false),
        ];
    }
}
