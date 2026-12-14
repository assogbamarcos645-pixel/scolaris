<?php

namespace App\Services;

use App\Enums\StatutInscription;
use App\Enums\StatutPaiement;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Frais;
use App\Models\Inscription;
use App\Models\Paiement;
use App\Models\Remise;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FinanceService
{
    /**
     * Calcule la situation financière détaillée d'un élève pour une année scolaire donnée.
     *
     * @return array<string, mixed>
     */
    public function situationEleve(Eleve $eleve, ?AnneeScolaire $anneeScolaire = null, ?string $dateReference = null): array
    {
        $etablissementId = (int) $eleve->etablissement_id;

        if (! $anneeScolaire) {
            /** @var AnneeScolaire|null $anneeCourante */
            $anneeCourante = AnneeScolaire::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->where('est_courante', true)
                ->first();
            $anneeScolaire = $anneeCourante;
        }

        if (! $anneeScolaire) {
            return [
                'eleve' => [
                    'id' => $eleve->id,
                    'matricule' => $eleve->matricule,
                    'nom' => $eleve->nom,
                    'prenoms' => $eleve->prenoms,
                ],
                'classe' => null,
                'frais' => [],
                'totaux' => [
                    'total_du' => 0,
                    'total_remises' => 0,
                    'total_attendu' => 0,
                    'total_paye' => 0,
                    'total_solde' => 0,
                    'total_retard' => 0,
                    'statut' => 'a_jour',
                    'echeances_en_retard' => [],
                ],
            ];
        }

        $dateRef = $dateReference ? Carbon::parse($dateReference)->startOfDay() : now()->startOfDay();

        // Inscription active de l'élève
        $inscription = Inscription::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->where('annee_scolaire_id', $anneeScolaire->id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->with(['classe.niveau'])
            ->first();

        $classe = $inscription?->classe;
        $niveauId = $classe?->niveau_id;

        // Récupération des frais applicables (frais généraux sans niveau + frais spécifiques au niveau)
        $fraisApplicables = Frais::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('annee_scolaire_id', $anneeScolaire->id)
            ->where(function ($query) use ($niveauId): void {
                $query->whereNull('niveau_id');
                if ($niveauId) {
                    $query->orWhere('niveau_id', $niveauId);
                }
            })
            ->with(['echeances' => fn ($q) => $q->orderBy('ordre')])
            ->orderBy('id')
            ->get();

        $fraisIds = $fraisApplicables->pluck('id')->all();

        $remisesParFrais = $fraisIds !== []
            ? Remise::withoutGlobalScopes()
                ->where('eleve_id', $eleve->id)
                ->where('annee_scolaire_id', $anneeScolaire->id)
                ->whereIn('frais_id', $fraisIds)
                ->select('frais_id', DB::raw('SUM(montant) as total'))
                ->groupBy('frais_id')
                ->pluck('total', 'frais_id')
                ->all()
            : [];

        $paiementsParFrais = $fraisIds !== []
            ? Paiement::withoutGlobalScopes()
                ->where('eleve_id', $eleve->id)
                ->where('annee_scolaire_id', $anneeScolaire->id)
                ->where('statut', StatutPaiement::VALIDE->value)
                ->whereIn('frais_id', $fraisIds)
                ->select('frais_id', DB::raw('SUM(montant) as total'))
                ->groupBy('frais_id')
                ->pluck('total', 'frais_id')
                ->all()
            : [];

        return $this->construireSituationEleve(
            $eleve,
            $classe,
            $anneeScolaire,
            $fraisApplicables,
            $remisesParFrais,
            $paiementsParFrais,
            $dateRef
        );
    }

    /**
     * Calcule la situation financière en mémoire à partir de données préchargées (zéro N+1).
     *
     * @param  Collection<int, Frais>  $fraisApplicables
     * @param  array<int, int|string>  $remisesParFrais
     * @param  array<int, int|string>  $paiementsParFrais
     * @return array<string, mixed>
     */
    private function construireSituationEleve(
        Eleve $eleve,
        ?Classe $classe,
        AnneeScolaire $anneeScolaire,
        Collection $fraisApplicables,
        array $remisesParFrais,
        array $paiementsParFrais,
        Carbon $dateRef
    ): array {
        $fraisDetails = [];
        $totalDu = 0;
        $totalRemises = 0;
        $totalAttendu = 0;
        $totalPaye = 0;
        $totalSolde = 0;
        $totalRetard = 0;
        $toutesEcheancesRetard = [];

        foreach ($fraisApplicables as $frais) {
            $montantInitial = (int) $frais->montant;
            $remisesSurFrais = (int) ($remisesParFrais[$frais->id] ?? 0);
            $paiementsValides = (int) ($paiementsParFrais[$frais->id] ?? 0);

            $netAttendu = max($montantInitial - $remisesSurFrais, 0);
            $solde = max($netAttendu - $paiementsValides, 0);

            // Statut de ce frais
            if ($solde === 0) {
                $statutFrais = 'a_jour';
            } elseif ($paiementsValides > 0) {
                $statutFrais = 'partiel';
            } else {
                $statutFrais = 'impaye';
            }

            // Calcul des échéances en retard par imputation dans l'ordre croissant
            $creditDisponible = $remisesSurFrais + $paiementsValides;
            $echeancesEnRetardFrais = [];
            $retardFrais = 0;

            if ($frais->echeances->isNotEmpty()) {
                foreach ($frais->echeances as $echeance) {
                    $montantEcheance = (int) $echeance->montant;
                    $couvert = min($creditDisponible, $montantEcheance);
                    $creditDisponible -= $couvert;
                    $resteEcheance = $montantEcheance - $couvert;

                    $dateLimite = Carbon::parse($echeance->date_limite)->startOfDay();
                    $estEchue = $dateLimite->lt($dateRef);

                    if ($resteEcheance > 0 && $estEchue) {
                        $retardFrais += $resteEcheance;
                        $echeanceItem = [
                            'echeance_id' => $echeance->id,
                            'frais_libelle' => $frais->libelle,
                            'libelle' => $echeance->libelle,
                            'montant' => $montantEcheance,
                            'date_limite' => $echeance->date_limite->format('Y-m-d'),
                            'montant_couvert' => $couvert,
                            'montant_restant' => $resteEcheance,
                        ];
                        $echeancesEnRetardFrais[] = $echeanceItem;
                        $toutesEcheancesRetard[] = $echeanceItem;
                    }
                }
            }

            $totalDu += $montantInitial;
            $totalRemises += $remisesSurFrais;
            $totalAttendu += $netAttendu;
            $totalPaye += $paiementsValides;
            $totalSolde += $solde;
            $totalRetard += $retardFrais;

            $fraisDetails[] = [
                'frais_id' => $frais->id,
                'libelle' => $frais->libelle,
                'type' => $frais->type->value,
                'obligatoire' => (bool) $frais->obligatoire,
                'montant_du' => $montantInitial,
                'remises' => $remisesSurFrais,
                'net_attendu' => $netAttendu,
                'total_paye' => $paiementsValides,
                'solde' => $solde,
                'statut' => $statutFrais,
                'montant_retard' => $retardFrais,
                'echeances_en_retard' => $echeancesEnRetardFrais,
            ];
        }

        // Statut global de l'élève
        if ($totalSolde === 0) {
            $statutGlobal = 'a_jour';
        } elseif ($totalPaye > 0) {
            $statutGlobal = 'partiel';
        } else {
            $statutGlobal = 'impaye';
        }

        return [
            'eleve' => [
                'id' => $eleve->id,
                'matricule' => $eleve->matricule,
                'nom' => $eleve->nom,
                'prenoms' => $eleve->prenoms,
            ],
            'classe' => $classe ? [
                'id' => $classe->id,
                'libelle' => $classe->libelle,
            ] : null,
            'annee_scolaire' => [
                'id' => $anneeScolaire->id,
                'libelle' => $anneeScolaire->libelle,
            ],
            'frais' => $fraisDetails,
            'totaux' => [
                'total_du' => $totalDu,
                'total_remises' => $totalRemises,
                'total_attendu' => $totalAttendu,
                'total_paye' => $totalPaye,
                'total_solde' => $totalSolde,
                'total_retard' => $totalRetard,
                'statut' => $statutGlobal,
                'echeances_en_retard' => $toutesEcheancesRetard,
            ],
        ];
    }

    /**
     * Calcule la situation financière en lot pour une collection d'inscriptions (3 requêtes SQL constantes).
     *
     * @param  Collection<int, Inscription>  $inscriptions
     * @return list<array<string, mixed>>
     */
    private function calculerSituationsEnLot(
        Collection $inscriptions,
        AnneeScolaire $anneeScolaire,
        int $etablissementId,
        ?string $dateReference = null
    ): array {
        if ($inscriptions->isEmpty()) {
            return [];
        }

        $dateRef = $dateReference ? Carbon::parse($dateReference)->startOfDay() : now()->startOfDay();
        $eleveIds = $inscriptions->pluck('eleve_id')->unique()->values()->all();

        $tousFrais = Frais::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('annee_scolaire_id', $anneeScolaire->id)
            ->with(['echeances' => fn ($q) => $q->orderBy('ordre')])
            ->orderBy('id')
            ->get();

        $fraisGeneraux = $tousFrais->whereNull('niveau_id')->values();
        $fraisParNiveau = $tousFrais->whereNotNull('niveau_id')->groupBy('niveau_id');

        $remisesRows = Remise::withoutGlobalScopes()
            ->where('annee_scolaire_id', $anneeScolaire->id)
            ->whereIn('eleve_id', $eleveIds)
            ->select('eleve_id', 'frais_id', DB::raw('SUM(montant) as total'))
            ->groupBy('eleve_id', 'frais_id')
            ->get();

        $remisesMap = [];
        foreach ($remisesRows as $row) {
            $remisesMap[(int) $row->eleve_id][(int) $row->frais_id] = (int) $row->total;
        }

        $paiementsRows = Paiement::withoutGlobalScopes()
            ->where('annee_scolaire_id', $anneeScolaire->id)
            ->where('statut', StatutPaiement::VALIDE->value)
            ->whereIn('eleve_id', $eleveIds)
            ->select('eleve_id', 'frais_id', DB::raw('SUM(montant) as total'))
            ->groupBy('eleve_id', 'frais_id')
            ->get();

        $paiementsMap = [];
        foreach ($paiementsRows as $row) {
            $paiementsMap[(int) $row->eleve_id][(int) $row->frais_id] = (int) $row->total;
        }

        $resultats = [];
        foreach ($inscriptions as $inscription) {
            if (! $inscription->eleve) {
                continue;
            }
            $classe = $inscription->classe;
            $niveauId = $classe?->niveau_id;

            $fraisApplicables = $niveauId && $fraisParNiveau->has($niveauId)
                ? $fraisGeneraux->merge($fraisParNiveau->get($niveauId))->sortBy('id')->values()
                : $fraisGeneraux;

            $resultats[] = $this->construireSituationEleve(
                $inscription->eleve,
                $classe,
                $anneeScolaire,
                $fraisApplicables,
                $remisesMap[(int) $inscription->eleve_id] ?? [],
                $paiementsMap[(int) $inscription->eleve_id] ?? [],
                $dateRef
            );
        }

        return $resultats;
    }

    /**
     * Calcule la situation financière agrégée pour tous les élèves inscrits d'une classe.
     *
     * @return array<string, mixed>
     */
    public function situationClasse(Classe $classe, ?AnneeScolaire $anneeScolaire = null, ?string $dateReference = null): array
    {
        $anneeScolaire = $anneeScolaire ?? $classe->anneeScolaire;

        $inscriptions = Inscription::withoutGlobalScopes()
            ->where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $anneeScolaire->id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->with(['eleve', 'classe.niveau'])
            ->get();

        $situationsEleves = $this->calculerSituationsEnLot(
            $inscriptions,
            $anneeScolaire,
            (int) $classe->etablissement_id,
            $dateReference
        );

        $totalAttendu = 0;
        $totalEncaisse = 0;
        $totalSolde = 0;
        $totalRetard = 0;

        foreach ($situationsEleves as $situation) {
            $totalAttendu += $situation['totaux']['total_attendu'];
            $totalEncaisse += $situation['totaux']['total_paye'];
            $totalSolde += $situation['totaux']['total_solde'];
            $totalRetard += $situation['totaux']['total_retard'];
        }

        $tauxRecouvrement = $totalAttendu > 0
            ? round(($totalEncaisse / $totalAttendu) * 100, 2)
            : 100.00;

        return [
            'classe' => [
                'id' => $classe->id,
                'libelle' => $classe->libelle,
            ],
            'annee_scolaire' => [
                'id' => $anneeScolaire->id,
                'libelle' => $anneeScolaire->libelle,
            ],
            'effectif' => $inscriptions->count(),
            'total_attendu' => $totalAttendu,
            'total_encaisse' => $totalEncaisse,
            'total_solde' => $totalSolde,
            'total_retard' => $totalRetard,
            'taux_recouvrement' => $tauxRecouvrement,
            'eleves' => $situationsEleves,
        ];
    }

    /**
     * Liste des élèves ayant des échéances en retard de paiement pour une année scolaire.
     *
     * @param  array<string, mixed>  $filtres  (classe_id, niveau_id, date)
     * @return array<string, mixed>
     */
    public function impayes(AnneeScolaire $anneeScolaire, array $filtres, int $etablissementId): array
    {
        $dateRef = ! empty($filtres['date']) ? $filtres['date'] : null;

        $inscriptionsQuery = Inscription::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('annee_scolaire_id', $anneeScolaire->id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->with(['eleve', 'classe.niveau']);

        if (! empty($filtres['classe_id'])) {
            $inscriptionsQuery->where('classe_id', (int) $filtres['classe_id']);
        }

        if (! empty($filtres['niveau_id'])) {
            $inscriptionsQuery->whereHas('classe', function ($q) use ($filtres): void {
                $q->where('niveau_id', (int) $filtres['niveau_id']);
            });
        }

        $inscriptions = $inscriptionsQuery->get();

        $situations = $this->calculerSituationsEnLot($inscriptions, $anneeScolaire, $etablissementId, $dateRef);

        $elevesEnRetard = [];
        $montantTotalRetard = 0;
        $soldeTotalImpaye = 0;

        foreach ($situations as $situation) {
            // Filtrer les élèves qui ont effectivement un retard d'échéance
            if ($situation['totaux']['total_retard'] > 0) {
                $montantTotalRetard += $situation['totaux']['total_retard'];
                $soldeTotalImpaye += $situation['totaux']['total_solde'];

                $elevesEnRetard[] = [
                    'eleve' => $situation['eleve'],
                    'classe' => $situation['classe'],
                    'total_attendu' => $situation['totaux']['total_attendu'],
                    'total_paye' => $situation['totaux']['total_paye'],
                    'solde' => $situation['totaux']['total_solde'],
                    'montant_retard' => $situation['totaux']['total_retard'],
                    'echeances_en_retard' => $situation['totaux']['echeances_en_retard'],
                ];
            }
        }

        return [
            'annee_scolaire' => [
                'id' => $anneeScolaire->id,
                'libelle' => $anneeScolaire->libelle,
            ],
            'date_reference' => $dateRef ?? now()->toDateString(),
            'nombre_eleves_en_retard' => count($elevesEnRetard),
            'montant_total_retard' => $montantTotalRetard,
            'solde_total_impaye' => $soldeTotalImpaye,
            'eleves' => $elevesEnRetard,
        ];
    }

    /**
     * Génère le journal de caisse des encaissements sur une période donnée.
     *
     * @return array<string, mixed>
     */
    public function journalCaisse(int $etablissementId, string $dateDebut, string $dateFin, ?string $mode = null): array
    {
        $queryValides = Paiement::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('statut', StatutPaiement::VALIDE->value)
            ->whereBetween('date_paiement', [$dateDebut, $dateFin])
            ->with(['eleve', 'frais', 'echeance', 'recuPar'])
            ->orderBy('date_paiement')
            ->orderBy('id');

        if ($mode) {
            $queryValides->where('mode', $mode);
        }

        $paiementsValides = $queryValides->get();

        // Paiements annulés sur la même période pour traçabilité
        $queryAnnules = Paiement::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('statut', StatutPaiement::ANNULE->value)
            ->whereBetween('date_paiement', [$dateDebut, $dateFin]);

        if ($mode) {
            $queryAnnules->where('mode', $mode);
        }

        $paiementsAnnules = $queryAnnules->get();

        // Groupement par jour et par mode
        $parJour = [];
        $totauxParMode = [
            'especes' => 0,
            'mobile_money' => 0,
            'virement' => 0,
            'cheque' => 0,
        ];
        $totalGeneralEncaisse = 0;

        foreach ($paiementsValides as $p) {
            $date = $p->date_paiement->format('Y-m-d');
            $modeStr = $p->mode->value;
            $montant = (int) $p->montant;

            if (! isset($parJour[$date])) {
                $parJour[$date] = [
                    'date' => $date,
                    'total' => 0,
                    'par_mode' => [
                        'especes' => 0,
                        'mobile_money' => 0,
                        'virement' => 0,
                        'cheque' => 0,
                    ],
                    'paiements' => [],
                ];
            }

            $parJour[$date]['total'] += $montant;
            $parJour[$date]['par_mode'][$modeStr] = ($parJour[$date]['par_mode'][$modeStr] ?? 0) + $montant;
            $parJour[$date]['paiements'][] = [
                'id' => $p->id,
                'numero_recu' => $p->numero_recu,
                'date_paiement' => $date,
                'eleve' => [
                    'id' => $p->eleve?->id,
                    'matricule' => $p->eleve?->matricule,
                    'nom_complet' => trim(($p->eleve?->nom ?? '') . ' ' . ($p->eleve?->prenoms ?? '')),
                ],
                'frais' => $p->frais?->libelle,
                'echeance' => $p->echeance?->libelle,
                'montant' => $montant,
                'mode' => $modeStr,
                'reference' => $p->reference,
                'recu_par' => $p->recuPar?->name,
            ];

            $totauxParMode[$modeStr] = ($totauxParMode[$modeStr] ?? 0) + $montant;
            $totalGeneralEncaisse += $montant;
        }

        $nombreAnnulations = $paiementsAnnules->count();
        $montantTotalAnnule = (int) $paiementsAnnules->sum('montant');

        return [
            'periode' => [
                'date_debut' => $dateDebut,
                'date_fin' => $dateFin,
                'mode_filtre' => $mode,
            ],
            'total_encaisse' => $totalGeneralEncaisse,
            'totaux_par_mode' => $totauxParMode,
            'nombre_paiements' => $paiementsValides->count(),
            'nombre_annulations' => $nombreAnnulations,
            'montant_annulations' => $montantTotalAnnule,
            'jours' => array_values($parJour),
        ];
    }

    /**
     * Point d'extension pour les notifications de relance d'impayés
     * (Prévu pour la phase Documents & Notifications).
     *
     * @return array<string, mixed>
     */
    public function preparerNotificationRelance(Eleve $eleve, AnneeScolaire $anneeScolaire): array
    {
        $situation = $this->situationEleve($eleve, $anneeScolaire);
        $totalRetard = $situation['totaux']['total_retard'];

        return [
            'eleve_id' => $eleve->id,
            'montant_retard' => $totalRetard,
            'echeances' => $situation['totaux']['echeances_en_retard'],
            'message_modele' => "Rappel Scolaris : L'élève {$eleve->nom} {$eleve->prenoms} a un montant impayé en retard de " . number_format($totalRetard, 0, ',', ' ') . " FCFA.",
        ];
    }

    /**
     * Génère l'attestation de situation financière de l'élève en PDF.
     */
    public function genererPdfSituationEleve(Eleve $eleve, ?AnneeScolaire $anneeScolaire = null): Response
    {
        $situation = $this->situationEleve($eleve, $anneeScolaire);
        $etablissement = $eleve->etablissement;

        $pdf = Pdf::loadView('pdf.situation_eleve', [
            'eleve' => $eleve,
            'situation' => $situation,
            'etablissement' => $etablissement,
        ])->setPaper('a4', 'portrait');

        $nomFichier = 'situation_' . ($eleve->matricule ?: $eleve->id) . '.pdf';

        return new Response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nomFichier . '"',
        ]);
    }

    /**
     * Génère le journal de caisse en PDF.
     */
    public function genererPdfJournalCaisse(Etablissement $etablissement, string $dateDebut, string $dateFin, ?string $mode = null): Response
    {
        $journal = $this->journalCaisse($etablissement->id, $dateDebut, $dateFin, $mode);

        $pdf = Pdf::loadView('pdf.journal_caisse', [
            'etablissement' => $etablissement,
            'journal' => $journal,
        ])->setPaper('a4', 'landscape');

        $nomFichier = 'journal_caisse_' . str_replace('-', '', $dateDebut) . '_' . str_replace('-', '', $dateFin) . '.pdf';

        return new Response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nomFichier . '"',
        ]);
    }
}
