<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutBulletin;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\StatutPaiement;
use App\Enums\TypeAbsence;
use App\Models\Absence;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\NotificationEnvoi;
use App\Models\Paiement;
use App\Models\Periode;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function __construct(
        protected MoyenneService $moyenneService,
        protected FinanceService $financeService
    ) {}

    /**
     * Récupère la version de cache courante pour un établissement.
     */
    public static function getCacheVersion(int $etablissementId): int
    {
        return (int) Cache::get("dashboard:version:etab_{$etablissementId}", 1);
    }

    /**
     * Invalide le cache d'un établissement en incrémentant sa version.
     */
    public static function invaliderCache(int $etablissementId): void
    {
        $current = (int) Cache::get("dashboard:version:etab_{$etablissementId}", 1);
        Cache::forever("dashboard:version:etab_{$etablissementId}", $current + 1);
    }

    /**
     * Helper pour mettre en cache un bloc du tableau de bord.
     *
     * @return array<string, mixed>
     */
    protected function rememberCache(string $bloc, int $etablissementId, ?int $anneeId, ?int $periodeId, bool $forceRefresh, callable $callback): array
    {
        if (! config('dashboard.cache_enabled', true)) {
            return $callback();
        }

        $version = self::getCacheVersion($etablissementId);
        $anneeKey = $anneeId ?? 'null';
        $periodeKey = $periodeId ?? 'null';
        $key = "dashboard:etab_{$etablissementId}:v{$version}:a_{$anneeKey}:p_{$periodeKey}:{$bloc}";
        $ttl = (int) config('dashboard.ttl', 600);

        if ($forceRefresh) {
            $data = $callback();
            Cache::put($key, $data, $ttl);

            return $data;
        }

        return Cache::remember($key, $ttl, $callback);
    }

    /**
     * Synthèse globale des indicateurs clés pour le directeur.
     *
     * @return array<string, mixed>
     */
    public function synthese(int $etablissementId, ?AnneeScolaire $annee = null, ?Periode $periode = null, bool $forceRefresh = false): array
    {
        $annee = $annee ?? $this->resoudreAnneeCourante($etablissementId);
        $periode = $periode ?? $annee?->periodes()->orderBy('numero')->first();

        return $this->rememberCache('synthese', $etablissementId, $annee?->id, $periode?->id, $forceRefresh, function () use ($etablissementId, $annee, $periode, $forceRefresh) {
            return [
                'etablissement_id' => $etablissementId,
                'annee_scolaire' => $annee ? [
                    'id' => $annee->id,
                    'libelle' => $annee->libelle,
                ] : null,
                'periode' => $periode ? [
                    'id' => $periode->id,
                    'libelle' => $periode->libelle,
                ] : null,
                'effectifs' => $this->effectifs($etablissementId, $annee, $forceRefresh),
                'academique' => $this->academique($etablissementId, $annee, $periode, $forceRefresh),
                'assiduite' => $this->assiduite($etablissementId, $annee, $periode, $forceRefresh),
                'finances' => $this->finances($etablissementId, $annee, $forceRefresh),
                'bulletins' => $this->bulletins($etablissementId, $annee, $periode, $forceRefresh),
                'notifications' => $this->notifications($etablissementId, $periode, null, null, $forceRefresh),
            ];
        });
    }

    /**
     * 1. KPIs Effectifs.
     *
     * @return array<string, mixed>
     */
    public function effectifs(int $etablissementId, ?AnneeScolaire $annee = null, bool $forceRefresh = false): array
    {
        $annee = $annee ?? $this->resoudreAnneeCourante($etablissementId);

        return $this->rememberCache('effectifs', $etablissementId, $annee?->id, null, $forceRefresh, function () use ($etablissementId, $annee) {
            if (! $annee) {
                return [
                    'total_actifs' => 0,
                    'par_sexe' => ['masculin' => 0, 'feminin' => 0, 'taux_feminin' => null],
                    'par_niveau' => [],
                    'par_classe' => [],
                    'evolution_annee_precedente' => null,
                ];
            }

            // Requête de base sur les inscriptions actives
            $baseQuery = Inscription::withoutGlobalScopes()
                ->join('eleves', 'eleves.id', '=', 'inscriptions.eleve_id')
                ->join('classes', 'classes.id', '=', 'inscriptions.classe_id')
                ->join('niveaux', 'niveaux.id', '=', 'classes.niveau_id')
                ->where('inscriptions.etablissement_id', $etablissementId)
                ->where('inscriptions.annee_scolaire_id', $annee->id)
                ->where('inscriptions.statut', StatutInscription::ACTIVE->value)
                ->whereNull('inscriptions.deleted_at')
                ->whereNull('eleves.deleted_at');

            $totalActifs = (clone $baseQuery)->count('inscriptions.id');

            // Répartition par sexe
            $garcons = (clone $baseQuery)
                ->where('eleves.sexe', Sexe::MASCULIN->value)
                ->count('inscriptions.id');

            $filles = (clone $baseQuery)
                ->where('eleves.sexe', Sexe::FEMININ->value)
                ->count('inscriptions.id');

            $tauxFeminin = $totalActifs > 0 ? round(($filles / $totalActifs) * 100, 2) : null;

            // Répartition par niveau
            $parNiveau = (clone $baseQuery)
                ->select('niveaux.id', 'niveaux.libelle', 'niveaux.ordre', DB::raw('count(inscriptions.id) as total'))
                ->groupBy('niveaux.id', 'niveaux.libelle', 'niveaux.ordre')
                ->orderBy('niveaux.ordre')
                ->get()
                ->map(fn ($row) => [
                    'niveau_id' => $row->id,
                    'libelle' => $row->libelle,
                    'total' => (int) $row->total,
                    'pourcentage' => $totalActifs > 0 ? round(($row->total / $totalActifs) * 100, 2) : 0.00,
                ])
                ->values()
                ->all();

            // Répartition par classe
            $parClasse = (clone $baseQuery)
                ->select('classes.id', 'classes.libelle', DB::raw('count(inscriptions.id) as total'))
                ->groupBy('classes.id', 'classes.libelle')
                ->orderBy('classes.libelle')
                ->get()
                ->map(fn ($row) => [
                    'classe_id' => $row->id,
                    'libelle' => $row->libelle,
                    'total' => (int) $row->total,
                ])
                ->values()
                ->all();

            // Évolution vs année précédente si existante
            $anneePrecedente = AnneeScolaire::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->where('date_fin', '<', $annee->date_debut)
                ->orderByDesc('date_fin')
                ->first();

            $evolution = null;
            if ($anneePrecedente) {
                $totalPrecedent = Inscription::withoutGlobalScopes()
                    ->where('etablissement_id', $etablissementId)
                    ->where('annee_scolaire_id', $anneePrecedente->id)
                    ->where('statut', StatutInscription::ACTIVE->value)
                    ->whereNull('deleted_at')
                    ->count();

                $diff = $totalActifs - $totalPrecedent;
                $tauxEvolution = $totalPrecedent > 0 ? round(($diff / $totalPrecedent) * 100, 2) : null;

                $evolution = [
                    'annee_precedente_id' => $anneePrecedente->id,
                    'annee_precedente_libelle' => $anneePrecedente->libelle,
                    'total_precedent' => $totalPrecedent,
                    'difference' => $diff,
                    'taux_evolution' => $tauxEvolution,
                ];
            }

            return [
                'total_actifs' => $totalActifs,
                'par_sexe' => [
                    'masculin' => $garcons,
                    'feminin' => $filles,
                    'taux_feminin' => $tauxFeminin,
                ],
                'par_niveau' => $parNiveau,
                'par_classe' => $parClasse,
                'evolution_annee_precedente' => $evolution,
            ];
        });
    }

    /**
     * 2. KPIs Académiques (appuyé sur MoyenneService, jamais les examens blancs).
     *
     * @return array<string, mixed>
     */
    public function academique(int $etablissementId, ?AnneeScolaire $annee = null, ?Periode $periode = null, bool $forceRefresh = false): array
    {
        $annee = $annee ?? $this->resoudreAnneeCourante($etablissementId);
        $periode = $periode ?? $annee?->periodes()->orderBy('numero')->first();

        return $this->rememberCache('academique', $etablissementId, $annee?->id, $periode?->id, $forceRefresh, function () use ($etablissementId, $annee, $periode) {
            if (! $annee || ! $periode) {
                return [
                    'moyenne_generale_etablissement' => null,
                    'taux_reussite_global' => null,
                    'par_classe' => [],
                    'par_matiere' => [],
                    'top_5_classes' => [],
                    'bas_5_classes' => [],
                ];
            }

        $classes = Classe::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('annee_scolaire_id', $annee->id)
            ->get();

        // Préchargement en 2 requêtes : effectifs par classe + classes ayant au moins 1 évaluation publiée
        $effectifsParClasse = Inscription::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('annee_scolaire_id', $annee->id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->select('classe_id', DB::raw('COUNT(*) as total'))
            ->groupBy('classe_id')
            ->pluck('total', 'classe_id');

        $classesAvecEvals = DB::table('evaluations')
            ->where('etablissement_id', $etablissementId)
            ->where('periode_id', $periode->id)
            ->where('statut', StatutEvaluation::PUBLIEE->value)
            ->whereNull('deleted_at')
            ->whereNull('session_examen_blanc_id')
            ->distinct()
            ->pluck('classe_id')
            ->flip();

        $classesStats = [];
        $totalElevesAvecMoyenne = 0;
        $totalElevesReussite = 0;
        $sommeMoyennesClasses = 0;
        $nbClassesAvecNotes = 0;

        foreach ($classes as $classe) {
            if (! $classesAvecEvals->has($classe->id)) {
                $classesStats[] = [
                    'classe_id' => $classe->id,
                    'libelle' => $classe->libelle,
                    'effectif' => (int) ($effectifsParClasse[$classe->id] ?? 0),
                    'effectif_evalue' => 0,
                    'moyenne_generale' => null,
                    'plus_forte_moyenne' => null,
                    'plus_faible_moyenne' => null,
                    'taux_reussite' => null,
                ];
                continue;
            }

            $rapport = $this->moyenneService->calculerMoyennesClasse($classe, $periode);

            $statsRapport = $rapport['statistiques'] ?? [];
            $moyenneClasse = $statsRapport['moyenne_classe'] ?? null;
            $plusForte = $statsRapport['plus_forte_moyenne'] ?? null;
            $plusFaible = $statsRapport['plus_faible_moyenne'] ?? null;
            $elevesRapport = $rapport['eleves'] ?? [];

            $elevesClasseTotal = 0;
            $elevesClasseAdmis = 0;

            foreach ($elevesRapport as $item) {
                if ($item['moyenne_generale'] !== null) {
                    $elevesClasseTotal++;
                    if ($item['moyenne_generale'] >= 10.0) {
                        $elevesClasseAdmis++;
                    }
                }
            }

            $tauxReussiteClasse = $elevesClasseTotal > 0
                ? round(($elevesClasseAdmis / $elevesClasseTotal) * 100, 2)
                : null;

            if ($moyenneClasse !== null) {
                $sommeMoyennesClasses += $moyenneClasse;
                $nbClassesAvecNotes++;
            }

            $totalElevesAvecMoyenne += $elevesClasseTotal;
            $totalElevesReussite += $elevesClasseAdmis;

            $classesStats[] = [
                'classe_id' => $classe->id,
                'libelle' => $classe->libelle,
                'effectif' => count($elevesRapport),
                'effectif_evalue' => $elevesClasseTotal,
                'moyenne_generale' => $moyenneClasse,
                'plus_forte_moyenne' => $plusForte,
                'plus_faible_moyenne' => $plusFaible,
                'taux_reussite' => $tauxReussiteClasse,
            ];
        }

        // Moyenne générale établissement
        $moyenneGeneraleEtablissement = $nbClassesAvecNotes > 0
            ? round($sommeMoyennesClasses / $nbClassesAvecNotes, 2)
            : null;

        $tauxReussiteGlobal = $totalElevesAvecMoyenne > 0
            ? round(($totalElevesReussite / $totalElevesAvecMoyenne) * 100, 2)
            : null;

        // Tri des classes pour Top 5 et Bas 5
        $classesAvecMoyenne = array_filter($classesStats, fn ($c) => $c['moyenne_generale'] !== null);
        usort($classesAvecMoyenne, fn ($a, $b) => $b['moyenne_generale'] <=> $a['moyenne_generale']);

        $top5 = array_slice($classesAvecMoyenne, 0, 5);
        $bas5 = array_slice(array_reverse($classesAvecMoyenne), 0, 5);

        // Moyennes par matière (calculées sur les évaluations de type interrogation/devoir)
        // Moyenne par matière (sur les évaluations publiées de type interrogation/devoir)
        $parMatiere = DB::table('notes')
            ->join('evaluations', 'evaluations.id', '=', 'notes.evaluation_id')
            ->join('matieres', 'matieres.id', '=', 'evaluations.matiere_id')
            ->where('evaluations.etablissement_id', $etablissementId)
            ->where('evaluations.periode_id', $periode->id)
            ->where('evaluations.statut', 'publiee')
            ->where('evaluations.bareme', '>', 0)
            ->whereIn('evaluations.type', ['interrogation', 'devoir'])
            ->whereNull('evaluations.deleted_at')
            ->where('notes.absent', false)
            ->whereNotNull('notes.valeur')
            ->select(
                'matieres.id',
                'matieres.code',
                'matieres.libelle',
                DB::raw('round(CAST(avg((notes.valeur * 20.0) / evaluations.bareme) AS numeric), 2) as moyenne'),
                DB::raw('count(notes.id) as total_notes')
            )
            ->groupBy('matieres.id', 'matieres.code', 'matieres.libelle')
            ->orderBy('matieres.libelle')
            ->get()
            ->map(fn ($row) => [
                'matiere_id' => $row->id,
                'code' => $row->code,
                'libelle' => $row->libelle,
                'moyenne' => $row->moyenne !== null ? (float) $row->moyenne : null,
                'total_notes' => (int) $row->total_notes,
            ])
            ->values()
            ->all();

            return [
                'moyenne_generale_etablissement' => $moyenneGeneraleEtablissement,
                'taux_reussite_global' => $tauxReussiteGlobal,
                'par_classe' => $classesStats,
                'par_matiere' => $parMatiere,
                'top_5_classes' => $top5,
                'bas_5_classes' => $bas5,
            ];
        });
    }

    /**
     * 3. KPIs Assiduité.
     *
     * @return array<string, mixed>
     */
    public function assiduite(int $etablissementId, ?AnneeScolaire $annee = null, ?Periode $periode = null, bool $forceRefresh = false): array
    {
        $annee = $annee ?? $this->resoudreAnneeCourante($etablissementId);
        $periode = $periode ?? $annee?->periodes()->orderBy('numero')->first();

        return $this->rememberCache('assiduite', $etablissementId, $annee?->id, $periode?->id, $forceRefresh, function () use ($etablissementId, $annee, $periode) {
            if (! $annee) {
                return [
                    'total_absences' => 0,
                    'total_absences_non_justifiees' => 0,
                    'taux_absenteisme' => null,
                    'eleves_seuil_franchi_count' => 0,
                    'cumul_par_classe' => [],
                    'top_10_eleves_absents' => [],
                ];
            }

        $baseQuery = Absence::withoutGlobalScopes()
            ->where('absences.etablissement_id', $etablissementId)
            ->whereNull('absences.deleted_at');

        if ($periode) {
            $baseQuery->where('absences.periode_id', $periode->id);
        } else {
            $baseQuery->whereIn('absences.periode_id', function ($sub) use ($annee) {
                $sub->select('id')->from('periodes')->where('annee_scolaire_id', $annee->id);
            });
        }

        $totalAbsences = (clone $baseQuery)->where('absences.type', TypeAbsence::ABSENCE->value)->count();
        $totalNonJustifiees = (clone $baseQuery)
            ->where('absences.type', TypeAbsence::ABSENCE->value)
            ->where('absences.justifiee', false)
            ->count();

        $tauxAbsenteisme = $totalAbsences > 0
            ? round(($totalNonJustifiees / $totalAbsences) * 100, 2)
            : null;

        // Seuil d'alerte de l'établissement
        $etablissement = Etablissement::withoutGlobalScopes()->find($etablissementId);
        $seuilAlerte = (int) ($etablissement?->seuil_absences_notification ?? 3);

        // Nombre d'élèves ayant franchi le seuil
        $elevesSeuilCount = (clone $baseQuery)
            ->where('absences.type', TypeAbsence::ABSENCE->value)
            ->where('absences.justifiee', false)
            ->select('absences.eleve_id', DB::raw('count(absences.id) as total'))
            ->groupBy('absences.eleve_id')
            ->havingRaw('count(absences.id) >= ?', [$seuilAlerte])
            ->get()
            ->count();

        // Cumul par classe
        $classes = Classe::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('annee_scolaire_id', $annee->id)
            ->get();

        $absencesParClasse = (clone $baseQuery)
            ->select(
                'absences.classe_id',
                DB::raw("count(case when absences.type = 'absence' then 1 end) as total_absences"),
                DB::raw("count(case when absences.type = 'absence' and absences.justifiee = false then 1 end) as total_non_justifiees"),
                DB::raw("count(case when absences.type = 'retard' then 1 end) as total_retards")
            )
            ->groupBy('absences.classe_id')
            ->get()
            ->keyBy('classe_id');

        $cumulClasses = [];
        foreach ($classes as $classe) {
            $stats = $absencesParClasse->get($classe->id);
            $totalClasse = $stats ? (int) $stats->total_absences : 0;
            $nonJustifieesClasse = $stats ? (int) $stats->total_non_justifiees : 0;
            $retardsClasse = $stats ? (int) $stats->total_retards : 0;

            $cumulClasses[] = [
                'classe_id' => $classe->id,
                'libelle' => $classe->libelle,
                'total_absences' => $totalClasse,
                'absences_non_justifiees' => $nonJustifieesClasse,
                'retards' => $retardsClasse,
                'taux_non_justifiees' => $totalClasse > 0 ? round(($nonJustifieesClasse / $totalClasse) * 100, 2) : null,
            ];
        }

        // Top 10 élèves au cumul non justifié le plus élevé
        $top10Eleves = (clone $baseQuery)
            ->join('eleves', 'eleves.id', '=', 'absences.eleve_id')
            ->leftJoin('classes', 'classes.id', '=', 'absences.classe_id')
            ->where('absences.type', TypeAbsence::ABSENCE->value)
            ->where('absences.justifiee', false)
            ->select(
                'eleves.id as eleve_id',
                'eleves.matricule',
                'eleves.nom',
                'eleves.prenoms',
                'classes.id as classe_id',
                'classes.libelle as classe_libelle',
                DB::raw('count(absences.id) as total_non_justifiees')
            )
            ->groupBy('eleves.id', 'eleves.matricule', 'eleves.nom', 'eleves.prenoms', 'classes.id', 'classes.libelle')
            ->orderByDesc('total_non_justifiees')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'eleve_id' => $row->eleve_id,
                'matricule' => $row->matricule,
                'nom' => $row->nom,
                'prenoms' => $row->prenoms,
                'classe' => $row->classe_libelle,
                'cumul_non_justifie' => (int) $row->total_non_justifiees,
            ])
            ->values()
            ->all();

            return [
                'total_absences' => $totalAbsences,
                'total_absences_non_justifiees' => $totalNonJustifiees,
                'taux_absenteisme' => $tauxAbsenteisme,
                'eleves_seuil_franchi_count' => $elevesSeuilCount,
                'seuil_etablissement' => $seuilAlerte,
                'cumul_par_classe' => $cumulClasses,
                'top_10_eleves_absents' => $top10Eleves,
            ];
        });
    }

    /**
     * 4. KPIs Finances (s'appuie sur FinanceService sans dupliquer la logique métier).
     *
     * @return array<string, mixed>
     */
    public function finances(int $etablissementId, ?AnneeScolaire $annee = null, bool $forceRefresh = false): array
    {
        $annee = $annee ?? $this->resoudreAnneeCourante($etablissementId);

        return $this->rememberCache('finances', $etablissementId, $annee?->id, null, $forceRefresh, function () use ($etablissementId, $annee) {
            if (! $annee) {
                return [
                    'total_attendu' => 0,
                    'total_encaisse' => 0,
                    'reste_a_recouvrer' => 0,
                    'taux_recouvrement' => 100.00,
                    'eleves_en_impaye_count' => 0,
                    'par_classe' => [],
                    'encaissements_30_derniers_jours' => [],
                ];
            }

            $classes = Classe::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->where('annee_scolaire_id', $annee->id)
                ->orderBy('libelle')
                ->get(['id', 'libelle', 'niveau_id']);

            // 1) Inscriptions actives groupées par classe (1 seule requête)
            $inscriptions = Inscription::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->where('annee_scolaire_id', $annee->id)
                ->where('statut', StatutInscription::ACTIVE->value)
                ->whereNull('deleted_at')
                ->get(['eleve_id', 'classe_id']);

            $elevesParClasse = $inscriptions->groupBy('classe_id');
            $allEleveIds = $inscriptions->pluck('eleve_id')->unique()->values()->all();

            // 2) Frais de l'année (1 seule requête)
            $fraisRows = DB::table('frais')
                ->where('etablissement_id', $etablissementId)
                ->where('annee_scolaire_id', $annee->id)
                ->whereNull('deleted_at')
                ->get(['id', 'niveau_id', 'montant']);

            // 3) Remises actives par élève (1 seule requête)
            $remisesParEleve = ! empty($allEleveIds)
                ? DB::table('remises')
                    ->where('etablissement_id', $etablissementId)
                    ->where('annee_scolaire_id', $annee->id)
                    ->whereIn('eleve_id', $allEleveIds)
                    ->whereNull('deleted_at')
                    ->get(['eleve_id', 'type', 'valeur'])
                    ->groupBy('eleve_id')
                : collect();

            // 4) Paiements validés par élève (1 seule requête)
            $paiementsParEleve = ! empty($allEleveIds)
                ? DB::table('paiements')
                    ->where('etablissement_id', $etablissementId)
                    ->where('annee_scolaire_id', $annee->id)
                    ->where('statut', StatutPaiement::VALIDE->value)
                    ->whereIn('eleve_id', $allEleveIds)
                    ->whereNull('deleted_at')
                    ->select('eleve_id', DB::raw('SUM(montant) as total_paye'))
                    ->groupBy('eleve_id')
                    ->pluck('total_paye', 'eleve_id')
                : collect();

            $totalAttendu = 0;
            $totalEncaisse = 0;
            $totalReste = 0;
            $elevesEnImpayeCount = 0;
            $classesStats = [];

            foreach ($classes as $classe) {
                $inscrClasse = $elevesParClasse->get($classe->id, collect());
                $effectifClasse = $inscrClasse->count();

                // Montant brut applicable au niveau de cette classe
                $brutParEleve = 0.0;
                foreach ($fraisRows as $f) {
                    if ($f->niveau_id === null || (int) $f->niveau_id === (int) $classe->niveau_id) {
                        $brutParEleve += (float) $f->montant;
                    }
                }

                $attenduClasse = 0;
                $encaisseClasse = 0;
                $resteClasse = 0;

                foreach ($inscrClasse as $inscr) {
                    $eid = (int) $inscr->eleve_id;
                    $remiseMontant = 0.0;
                    foreach ($remisesParEleve->get($eid, collect()) as $rem) {
                        if ($rem->type === 'pourcentage') {
                            $remiseMontant += $brutParEleve * ((float) $rem->valeur / 100.0);
                        } else {
                            $remiseMontant += (float) $rem->valeur;
                        }
                    }
                    $netEleve = (int) round(max(0.0, $brutParEleve - $remiseMontant));
                    $payeEleve = (int) round((float) ($paiementsParEleve[$eid] ?? 0));
                    $soldeEleve = max(0, $netEleve - $payeEleve);

                    $attenduClasse += $netEleve;
                    $encaisseClasse += $payeEleve;
                    $resteClasse += $soldeEleve;
                    if ($soldeEleve > 0) {
                        $elevesEnImpayeCount++;
                    }
                }

                $tauxClasse = $attenduClasse > 0
                    ? round(($encaisseClasse / $attenduClasse) * 100, 2)
                    : 100.00;

                $totalAttendu += $attenduClasse;
                $totalEncaisse += $encaisseClasse;
                $totalReste += $resteClasse;

                $classesStats[] = [
                    'classe_id' => $classe->id,
                    'libelle' => $classe->libelle,
                    'effectif' => $effectifClasse,
                    'total_attendu' => $attenduClasse,
                    'total_encaisse' => $encaisseClasse,
                    'reste_a_recouvrer' => $resteClasse,
                    'taux_recouvrement' => $tauxClasse,
                ];
            }

            $tauxRecouvrementGlobal = $totalAttendu > 0
                ? round(($totalEncaisse / $totalAttendu) * 100, 2)
                : 100.00;

            // Encaissements des 30 derniers jours (par jour)
            $dateDebut30j = now()->subDays(30)->format('Y-m-d');

            $paiements30j = Paiement::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->where('statut', StatutPaiement::VALIDE->value)
                ->where('date_paiement', '>=', $dateDebut30j)
                ->whereNull('deleted_at')
                ->select('date_paiement', DB::raw('sum(montant) as total_jour'))
                ->groupBy('date_paiement')
                ->orderBy('date_paiement')
                ->get()
                ->map(fn ($row) => [
                    'date' => Carbon::parse($row->date_paiement)->format('Y-m-d'),
                    'montant' => (int) $row->total_jour,
                ])
                ->values()
                ->all();

            return [
                'total_attendu' => $totalAttendu,
                'total_encaisse' => $totalEncaisse,
                'reste_a_recouvrer' => $totalReste,
                'taux_recouvrement' => $tauxRecouvrementGlobal,
                'eleves_en_impaye_count' => $elevesEnImpayeCount,
                'par_classe' => $classesStats,
                'encaissements_30_derniers_jours' => $paiements30j,
            ];
        });
    }

    /**
     * 5. Suivi de l'avancement des Bulletins.
     *
     * @return array<string, mixed>
     */
    public function bulletins(int $etablissementId, ?AnneeScolaire $annee = null, ?Periode $periode = null, bool $forceRefresh = false): array
    {
        $annee = $annee ?? $this->resoudreAnneeCourante($etablissementId);
        $periode = $periode ?? $annee?->periodes()->orderBy('numero')->first();

        return $this->rememberCache('bulletins', $etablissementId, $annee?->id, $periode?->id, $forceRefresh, function () use ($etablissementId, $annee, $periode) {
            if (! $annee) {
                return [
                    'total_bulletins' => 0,
                    'total_brouillon' => 0,
                    'total_valide' => 0,
                    'total_publie' => 0,
                    'taux_publication' => null,
                    'par_classe' => [],
                ];
            }

            $classes = Classe::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->where('annee_scolaire_id', $annee->id)
                ->get();

            $query = Bulletin::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->where('annee_scolaire_id', $annee->id);

            if ($periode) {
                $query->where('periode_id', $periode->id);
            }

            $bulletinsStats = $query
                ->select(
                    'classe_id',
                    DB::raw('count(id) as total'),
                    DB::raw("count(case when statut = 'brouillon' then 1 end) as nb_brouillon"),
                    DB::raw("count(case when statut = 'valide' then 1 end) as nb_valide"),
                    DB::raw("count(case when statut = 'publie' then 1 end) as nb_publie")
                )
                ->groupBy('classe_id')
                ->get()
                ->keyBy('classe_id');

            $totalGeneral = 0;
            $totalBrouillon = 0;
            $totalValide = 0;
            $totalPublie = 0;
            $parClasse = [];

            foreach ($classes as $classe) {
                $stats = $bulletinsStats->get($classe->id);
                $totalCl = $stats ? (int) $stats->total : 0;
                $brouillonCl = $stats ? (int) $stats->nb_brouillon : 0;
                $valideCl = $stats ? (int) $stats->nb_valide : 0;
                $publieCl = $stats ? (int) $stats->nb_publie : 0;

                $totalGeneral += $totalCl;
                $totalBrouillon += $brouillonCl;
                $totalValide += $valideCl;
                $totalPublie += $publieCl;

                $tauxPubCl = $totalCl > 0 ? round(($publieCl / $totalCl) * 100, 2) : 0.00;

                $parClasse[] = [
                    'classe_id' => $classe->id,
                    'libelle' => $classe->libelle,
                    'total' => $totalCl,
                    'brouillon' => $brouillonCl,
                    'valide' => $valideCl,
                    'publie' => $publieCl,
                    'taux_publication' => $tauxPubCl,
                ];
            }

            $tauxPublicationGlobal = $totalGeneral > 0
                ? round(($totalPublie / $totalGeneral) * 100, 2)
                : null;

            return [
                'total_bulletins' => $totalGeneral,
                'total_brouillon' => $totalBrouillon,
                'total_valide' => $totalValide,
                'total_publie' => $totalPublie,
                'taux_publication' => $tauxPublicationGlobal,
                'par_classe' => $parClasse,
            ];
        });
    }

    /**
     * 6. Statistiques des Notifications.
     *
     * @return array<string, mixed>
     */
    public function notifications(int $etablissementId, ?Periode $periode = null, ?string $dateDebut = null, ?string $dateFin = null, bool $forceRefresh = false): array
    {
        $dateKey = ($dateDebut ?? '') . '_' . ($dateFin ?? '');

        return $this->rememberCache("notifications_{$dateKey}", $etablissementId, null, $periode?->id, $forceRefresh, function () use ($etablissementId, $periode, $dateDebut, $dateFin) {
            $query = NotificationEnvoi::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId);

            if ($dateDebut) {
                $query->where('created_at', '>=', Carbon::parse($dateDebut)->startOfDay());
            } elseif ($periode) {
                $query->where('created_at', '>=', Carbon::parse($periode->date_debut)->startOfDay());
            }

            if ($dateFin) {
                $query->where('created_at', '<=', Carbon::parse($dateFin)->endOfDay());
            } elseif ($periode) {
                $query->where('created_at', '<=', Carbon::parse($periode->date_fin)->endOfDay());
            }

            $totalEnvois = (clone $query)->count();

            $parStatut = (clone $query)
                ->select('statut', DB::raw('count(*) as count'))
                ->groupBy('statut')
                ->pluck('count', 'statut')
                ->toArray();

            $parCanal = (clone $query)
                ->select('canal', DB::raw('count(*) as count'))
                ->groupBy('canal')
                ->pluck('count', 'canal')
                ->toArray();

            $parType = (clone $query)
                ->select('type', DB::raw('count(*) as count'))
                ->groupBy('type')
                ->pluck('count', 'type')
                ->toArray();

            return [
                'total_envois' => $totalEnvois,
                'par_statut' => $parStatut,
                'par_canal' => $parCanal,
                'par_type' => $parType,
            ];
        });
    }

    /**
     * Résout l'année scolaire active/courante d'un établissement.
     */
    protected function resoudreAnneeCourante(int $etablissementId): ?AnneeScolaire
    {
        return AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('est_courante', true)
            ->first();
    }
}
