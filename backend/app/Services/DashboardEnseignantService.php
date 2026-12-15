<?php

namespace App\Services;

use App\Enums\StatutBulletin;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Enums\TypeAbsence;
use App\Models\Absence;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Note;
use App\Models\Periode;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardEnseignantService
{
    public function __construct(
        protected MoyenneService $moyenneService,
        protected AbsenceService $absenceService,
        protected BulletinService $bulletinService
    ) {}

    /**
     * Génère l'ensemble des données du tableau de bord d'un enseignant.
     *
     * @return array<string, mixed>
     */
    public function tableauDeBord(Enseignant $enseignant, ?AnneeScolaire $annee = null, ?Periode $periode = null): array
    {
        $etablissementId = (int) $enseignant->etablissement_id;

        $annee = $annee ?? $this->resoudreAnneeCourante($etablissementId);
        $periode = $periode ?? $annee?->periodes()->orderBy('numero')->first();

        if (! $annee) {
            return [
                'enseignant' => [
                    'id' => $enseignant->id,
                    'nom' => $enseignant->nom,
                    'prenoms' => $enseignant->prenoms,
                    'specialite' => $enseignant->specialite,
                ],
                'annee_scolaire' => null,
                'periode_courante' => null,
                'mes_classes' => [],
                'evaluations' => [
                    'total' => 0,
                    'par_statut' => [
                        'brouillon' => 0,
                        'validee' => 0,
                        'publiee' => 0,
                    ],
                    'par_classe_matiere' => [],
                    'saisie_incomplete' => [],
                ],
                'moyennes' => [],
                'assiduite' => [
                    'absences_recentes' => [],
                    'total_non_justifiees_7j' => 0,
                ],
                'professeur_principal' => [],
            ];
        }

        // 1. Affectations de l'année scolaire
        $affectations = Affectation::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('enseignant_id', $enseignant->id)
            ->where('annee_scolaire_id', $annee->id)
            ->with(['classe.niveau', 'matiere'])
            ->get();

        $classesAffecteesIds = $affectations->pluck('classe_id')->unique()->values()->all();

        // Effectifs par classe
        $effectifsParClasse = Inscription::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('annee_scolaire_id', $annee->id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereIn('classe_id', $classesAffecteesIds)
            ->select('classe_id', DB::raw('count(id) as total'))
            ->groupBy('classe_id')
            ->pluck('total', 'classe_id')
            ->toArray();

        // Construction du bloc mes_classes
        $classesGrouped = $affectations->groupBy('classe_id');
        $mesClasses = [];

        foreach ($classesGrouped as $classeId => $affs) {
            /** @var Classe $classe */
            $classe = $affs->first()->classe;
            $matieres = $affs->map(fn ($a) => [
                'matiere_id' => $a->matiere->id,
                'code' => $a->matiere->code,
                'libelle' => $a->matiere->libelle,
            ])->unique('matiere_id')->values()->all();

            $estPp = ((int) $classe->professeur_principal_id) === ((int) $enseignant->id);

            $mesClasses[] = [
                'classe_id' => $classe->id,
                'classe_libelle' => $classe->libelle,
                'niveau_id' => $classe->niveau_id,
                'niveau_libelle' => $classe->niveau?->libelle,
                'effectif' => (int) ($effectifsParClasse[$classe->id] ?? 0),
                'est_professeur_principal' => $estPp,
                'matieres' => $matieres,
            ];
        }

        // 2. Évaluations de l'enseignant
        $queryEvals = Evaluation::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('enseignant_id', $enseignant->id)
            ->where('annee_scolaire_id', $annee->id)
            ->whereNull('deleted_at');

        if ($periode) {
            $queryEvals->where('periode_id', $periode->id);
        }

        $allEvaluations = (clone $queryEvals)->with(['classe', 'matiere'])->get();

        $totalEvals = $allEvaluations->count();
        $brouillons = $allEvaluations->where('statut', StatutEvaluation::BROUILLON)->count();
        $validees = $allEvaluations->where('statut', StatutEvaluation::VALIDEE)->count();
        $publiees = $allEvaluations->where('statut', StatutEvaluation::PUBLIEE)->count();

        // Par classe / matière
        $parClasseMatiere = [];
        $evalsByClasseMatiere = $allEvaluations->groupBy(fn ($e) => "{$e->classe_id}_{$e->matiere_id}");

        foreach ($mesClasses as $cl) {
            foreach ($cl['matieres'] as $mat) {
                $key = "{$cl['classe_id']}_{$mat['matiere_id']}";
                $subEvals = $evalsByClasseMatiere->get($key, collect());

                $parClasseMatiere[] = [
                    'classe_id' => $cl['classe_id'],
                    'classe_libelle' => $cl['classe_libelle'],
                    'matiere_id' => $mat['matiere_id'],
                    'matiere_libelle' => $mat['libelle'],
                    'total' => $subEvals->count(),
                    'brouillon' => $subEvals->where('statut', StatutEvaluation::BROUILLON)->count(),
                    'validee' => $subEvals->where('statut', StatutEvaluation::VALIDEE)->count(),
                    'publiee' => $subEvals->where('statut', StatutEvaluation::PUBLIEE)->count(),
                ];
            }
        }

        // Évaluations dont la saisie de notes est incomplète
        $saisieIncomplete = [];
        if ($allEvaluations->isNotEmpty()) {
            $evalIds = $allEvaluations->pluck('id')->all();

            $notesSaisiesParEval = Note::withoutGlobalScopes()
                ->whereIn('evaluation_id', $evalIds)
                ->where(function ($q): void {
                    $q->whereNotNull('valeur')
                        ->orWhere('absent', true);
                })
                ->select('evaluation_id', DB::raw('count(id) as total_notes'))
                ->groupBy('evaluation_id')
                ->pluck('total_notes', 'evaluation_id')
                ->toArray();

            foreach ($allEvaluations as $eval) {
                $effectifClasse = (int) ($effectifsParClasse[$eval->classe_id] ?? 0);
                $notesSaisies = (int) ($notesSaisiesParEval[$eval->id] ?? 0);

                if ($effectifClasse > 0 && $notesSaisies < $effectifClasse) {
                    $manquantes = $effectifClasse - $notesSaisies;
                    $saisieIncomplete[] = [
                        'evaluation_id' => $eval->id,
                        'titre' => $eval->titre,
                        'libelle' => $eval->titre,
                        'type' => $eval->type instanceof \BackedEnum ? $eval->type->value : (string) $eval->type,
                        'statut' => $eval->statut instanceof \BackedEnum ? $eval->statut->value : (string) $eval->statut,
                        'date_evaluation' => Carbon::parse($eval->date_evaluation)->format('Y-m-d'),
                        'classe_id' => $eval->classe_id,
                        'classe_libelle' => $eval->classe?->libelle,
                        'matiere_id' => $eval->matiere_id,
                        'matiere_libelle' => $eval->matiere?->libelle,
                        'effectif_classe' => $effectifClasse,
                        'notes_saisies' => $notesSaisies,
                        'notes_manquantes' => $manquantes,
                    ];
                }
            }
        }

        // 3. Moyennes par classe et par matière enseignée sur la période courante
        $moyennesStats = [];
        if ($periode) {
            foreach ($mesClasses as $cl) {
                /** @var Classe|null $classeModel */
                $classeModel = Classe::withoutGlobalScopes()->find($cl['classe_id']);
                if (! $classeModel) {
                    continue;
                }

                $rapport = $this->moyenneService->calculerMoyennesClasse($classeModel, $periode);
                $elevesRapport = $rapport['eleves'] ?? [];

                foreach ($cl['matieres'] as $mat) {
                    $matiereId = $mat['matiere_id'];
                    $notesMatiereEleves = [];

                    foreach ($elevesRapport as $elItem) {
                        $matieresEleve = $elItem['matieres'] ?? [];
                        foreach ($matieresEleve as $mInfo) {
                            if ((int) $mInfo['matiere_id'] === (int) $matiereId && $mInfo['moyenne_matiere'] !== null) {
                                $notesMatiereEleves[] = (float) $mInfo['moyenne_matiere'];
                            }
                        }
                    }

                    $nbEvalues = count($notesMatiereEleves);
                    $moyenneMatiereClasse = $nbEvalues > 0
                        ? round(array_sum($notesMatiereEleves) / $nbEvalues, 2)
                        : null;

                    $admis = count(array_filter($notesMatiereEleves, fn ($n) => $n >= 10.0));
                    $tauxReussite = $nbEvalues > 0
                        ? round(($admis / $nbEvalues) * 100, 2)
                        : null;

                    $moyennesStats[] = [
                        'classe_id' => $cl['classe_id'],
                        'classe_libelle' => $cl['classe_libelle'],
                        'matiere_id' => $mat['matiere_id'],
                        'matiere_code' => $mat['code'],
                        'matiere_libelle' => $mat['libelle'],
                        'effectif_evalue' => $nbEvalues,
                        'moyenne_classe' => $moyenneMatiereClasse,
                        'taux_reussite' => $tauxReussite,
                    ];
                }
            }
        }

        // 4. Assiduité : absences non justifiées récentes dans ses classes (7 derniers jours)
        $date7Jours = now()->subDays(7)->format('Y-m-d');
        $absencesRecentes = [];
        $totalNonJustifiees7j = 0;

        if (! empty($classesAffecteesIds)) {
            $absencesList = Absence::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->whereIn('classe_id', $classesAffecteesIds)
                ->where('type', TypeAbsence::ABSENCE->value)
                ->where('justifiee', false)
                ->where('date', '>=', $date7Jours)
                ->whereNull('deleted_at')
                ->with(['eleve', 'classe'])
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

            $totalNonJustifiees7j = $absencesList->count();

            $absencesRecentes = $absencesList->map(fn ($abs) => [
                'absence_id' => $abs->id,
                'date' => Carbon::parse($abs->date)->format('Y-m-d'),
                'eleve_id' => $abs->eleve_id,
                'eleve_matricule' => $abs->eleve?->matricule,
                'eleve_nom' => $abs->eleve?->nom,
                'eleve_prenoms' => $abs->eleve?->prenoms,
                'classe_id' => $abs->classe_id,
                'classe_libelle' => $abs->classe?->libelle,
                'duree_minutes' => (int) $abs->duree_minutes,
                'motif' => $abs->motif,
            ])->values()->all();
        }

        // 5. Professeur Principal : avancement des bulletins et élèves au-dessus du seuil d'absences
        $classesOuPp = Classe::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('annee_scolaire_id', $annee->id)
            ->where('professeur_principal_id', $enseignant->id)
            ->get();

        $seuilAlerte = (int) ($enseignant->etablissement?->seuil_absences_notification ?? 3);
        $professeurPrincipalData = [];

        foreach ($classesOuPp as $classePp) {
            $effectifPp = (int) ($effectifsParClasse[$classePp->id] ?? Inscription::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->where('classe_id', $classePp->id)
                ->where('statut', StatutInscription::ACTIVE->value)
                ->count());

            // Bulletins de la classe pour la période
            $queryBulletins = Bulletin::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->where('classe_id', $classePp->id)
                ->where('annee_scolaire_id', $annee->id);

            if ($periode) {
                $queryBulletins->where('periode_id', $periode->id);
            }

            $allBulletins = $queryBulletins->get();
            $totBulletins = $allBulletins->count();
            $brouillonB = $allBulletins->where('statut', StatutBulletin::BROUILLON)->count();
            $valideB = $allBulletins->where('statut', StatutBulletin::VALIDE)->count();
            $publieB = $allBulletins->where('statut', StatutBulletin::PUBLIE)->count();
            $tauxPubB = $totBulletins > 0 ? round(($publieB / $totBulletins) * 100, 2) : 0.00;

            // Élèves ayant franchi le seuil d'absences non justifiées
            $queryAbsSeuil = Absence::withoutGlobalScopes()
                ->where('absences.etablissement_id', $etablissementId)
                ->where('absences.classe_id', $classePp->id)
                ->where('absences.type', TypeAbsence::ABSENCE->value)
                ->where('absences.justifiee', false)
                ->whereNull('absences.deleted_at');

            if ($periode) {
                $queryAbsSeuil->where('absences.periode_id', $periode->id);
            } else {
                $queryAbsSeuil->whereIn('absences.periode_id', function ($sub) use ($annee) {
                    $sub->select('id')->from('periodes')->where('annee_scolaire_id', $annee->id);
                });
            }

            $elevesSeuil = $queryAbsSeuil
                ->join('eleves', 'eleves.id', '=', 'absences.eleve_id')
                ->select(
                    'eleves.id as eleve_id',
                    'eleves.matricule',
                    'eleves.nom',
                    'eleves.prenoms',
                    DB::raw('count(absences.id) as cumul_non_justifie')
                )
                ->groupBy('eleves.id', 'eleves.matricule', 'eleves.nom', 'eleves.prenoms')
                ->havingRaw('count(absences.id) >= ?', [$seuilAlerte])
                ->orderByDesc('cumul_non_justifie')
                ->get()
                ->map(fn ($r) => [
                    'eleve_id' => $r->eleve_id,
                    'matricule' => $r->matricule,
                    'nom' => $r->nom,
                    'prenoms' => $r->prenoms,
                    'cumul_non_justifie' => (int) $r->cumul_non_justifie,
                    'seuil' => $seuilAlerte,
                ])
                ->values()
                ->all();

            $professeurPrincipalData[] = [
                'classe_id' => $classePp->id,
                'classe_libelle' => $classePp->libelle,
                'effectif' => $effectifPp,
                'bulletins' => [
                    'total' => $totBulletins,
                    'brouillon' => $brouillonB,
                    'valide' => $valideB,
                    'publie' => $publieB,
                    'taux_publication' => $tauxPubB,
                ],
                'eleves_seuil_franchi' => $elevesSeuil,
            ];
        }

        return [
            'enseignant' => [
                'id' => $enseignant->id,
                'nom' => $enseignant->nom,
                'prenoms' => $enseignant->prenoms,
                'specialite' => $enseignant->specialite,
            ],
            'annee_scolaire' => [
                'id' => $annee->id,
                'libelle' => $annee->libelle,
                'est_courante' => (bool) $annee->est_courante,
            ],
            'periode_courante' => $periode ? [
                'id' => $periode->id,
                'libelle' => $periode->libelle,
                'numero' => $periode->numero,
            ] : null,
            'mes_classes' => $mesClasses,
            'evaluations' => [
                'total' => $totalEvals,
                'par_statut' => [
                    'brouillon' => $brouillons,
                    'validee' => $validees,
                    'publiee' => $publiees,
                ],
                'par_classe_matiere' => $parClasseMatiere,
                'saisie_incomplete' => $saisieIncomplete,
            ],
            'moyennes' => $moyennesStats,
            'assiduite' => [
                'absences_recentes' => $absencesRecentes,
                'total_non_justifiees_7j' => $totalNonJustifiees7j,
            ],
            'professeur_principal' => $professeurPrincipalData,
        ];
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
