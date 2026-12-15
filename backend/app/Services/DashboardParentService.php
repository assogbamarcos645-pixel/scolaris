<?php

namespace App\Services;

use App\Enums\StatutBulletin;
use App\Enums\StatutInscription;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Eleve;
use App\Models\Frais;
use App\Models\ParentEleve;
use App\Models\Periode;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class DashboardParentService
{
    public function __construct(
        protected FinanceService $financeService,
        protected AbsenceService $absenceService,
        protected BulletinService $bulletinService
    ) {}

    /**
     * Génère l'ensemble des données du tableau de bord d'un parent d'élève.
     *
     * @return array<string, mixed>
     */
    public function tableauDeBord(ParentEleve $parent): array
    {
        $etablissementId = (int) $parent->etablissement_id;
        $annee = $this->resoudreAnneeCourante($etablissementId);
        $periode = $annee?->periodes()->orderBy('numero')->first();

        $enfants = $parent->eleves()
            ->with(['inscriptions' => function ($q) use ($annee): void {
                if ($annee) {
                    $q->where('annee_scolaire_id', $annee->id)
                        ->where('statut', StatutInscription::ACTIVE->value);
                }
            }, 'inscriptions.classe.niveau'])
            ->get();

        $user = $parent->user;
        $userNotifications = $user ? $user->notifications()->latest()->limit(50)->get() : collect();
        $notificationsNonLues = $user ? $user->unreadNotifications()->count() : 0;

        // Préchargement en lot des bulletins publiés pour l'évolution des moyennes de tous les enfants
        $enfantIds = $enfants->pluck('id')->all();
        $bulletinsPubliesParEleve = $enfantIds !== []
            ? Bulletin::withoutGlobalScopes()
                ->whereIn('eleve_id', $enfantIds)
                ->where('statut', StatutBulletin::PUBLIE->value)
                ->whereNull('deleted_at')
                ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
                ->with('periode')
                ->orderBy('periode_id')
                ->orderBy('id')
                ->get()
                ->groupBy('eleve_id')
            : collect();

        $enfantsData = [];
        foreach ($enfants as $eleve) {
            $inscription = $eleve->inscriptions->first();
            $classe = $inscription?->classe;

            // 1. Dernier bulletin PUBLIÉ uniquement (les brouillons et validés sont strictement invisibles)
            $dernierBulletin = Bulletin::withoutGlobalScopes()
                ->where('eleve_id', $eleve->id)
                ->where('statut', StatutBulletin::PUBLIE->value)
                ->whereNull('deleted_at')
                ->orderByDesc('publie_le')
                ->orderByDesc('id')
                ->with('periode')
                ->first();

            $bulletinData = null;
            if ($dernierBulletin) {
                $snapshot = $dernierBulletin->snapshot ?? [];
                $bulletinData = [
                    'bulletin_id' => $dernierBulletin->id,
                    'periode' => $dernierBulletin->periode?->libelle ?? 'Annuel',
                    'moyenne_generale' => isset($snapshot['moyenne_generale'])
                        ? (float) $snapshot['moyenne_generale']
                        : (isset($snapshot['moyenne_annuelle']) ? (float) $snapshot['moyenne_annuelle'] : null),
                    'rang' => $snapshot['rang'] ?? $snapshot['rang_annuel'] ?? null,
                    'effectif' => $snapshot['effectif'] ?? null,
                    'decision' => $dernierBulletin->decision ?? ($snapshot['decision'] ?? null),
                    'lien_pdf' => "/api/bulletins/{$dernierBulletin->id}/pdf",
                    'publie_le' => $dernierBulletin->publie_le?->format('Y-m-d H:i:s'),
                ];
            }

            // 2. Cumul d'absences sur la période courante
            $absencesData = [
                'nb_absences' => 0,
                'nb_absences_justifiees' => 0,
                'nb_absences_non_justifiees' => 0,
                'nb_retards' => 0,
                'total_heures_minutes_retard' => '0h 00min',
            ];

            if ($periode) {
                $totauxAbs = $this->absenceService->totauxEleve($eleve, $periode);
                $absencesData = [
                    'nb_absences' => (int) $totauxAbs['nb_absences'],
                    'nb_absences_justifiees' => (int) $totauxAbs['nb_absences_justifiees'],
                    'nb_absences_non_justifiees' => (int) $totauxAbs['nb_absences_non_justifiees'],
                    'nb_retards' => (int) $totauxAbs['nb_retards'],
                    'total_heures_minutes_retard' => $totauxAbs['total_heures_minutes_retard'],
                ];
            }

            // 3. Situation financière & prochaine échéance
            $financesData = [
                'total_du' => 0,
                'total_paye' => 0,
                'total_solde' => 0,
                'statut' => 'a_jour',
                'prochaine_echeance' => null,
            ];

            if ($annee) {
                $sit = $this->financeService->situationEleve($eleve, $annee);
                $tot = $sit['totaux'] ?? [];

                $prochaineEcheance = $this->determinerProchaineEcheance($eleve, $annee);

                $financesData = [
                    'total_du' => (int) ($tot['total_attendu'] ?? $tot['total_du'] ?? 0),
                    'total_paye' => (int) ($tot['total_paye'] ?? 0),
                    'total_solde' => (int) ($tot['total_solde'] ?? 0),
                    'statut' => $tot['statut'] ?? 'a_jour',
                    'prochaine_echeance' => $prochaineEcheance,
                ];
            }

            // 4. Dernières notifications (5) pour cet enfant
            $notificationsEnfant = $userNotifications->filter(function ($n) use ($eleve) {
                $data = $n->data ?? [];

                return isset($data['eleve_id']) && (int) $data['eleve_id'] === (int) $eleve->id;
            })->take(5)->map(fn ($n) => [
                'id' => $n->id,
                'type' => $n->data['type'] ?? 'notification',
                'message' => $n->data['message'] ?? '',
                'lu' => $n->read_at !== null,
                'created_at' => $n->created_at?->format('Y-m-d H:i:s'),
            ])->values()->all();

            $enfantsData[] = [
                'eleve_id' => $eleve->id,
                'matricule' => $eleve->matricule,
                'nom' => $eleve->nom,
                'prenoms' => $eleve->prenoms,
                'sexe' => $eleve->sexe?->value ?? $eleve->sexe,
                'date_naissance' => $eleve->date_naissance?->format('Y-m-d'),
                'photo_url' => $eleve->photoDataUri()
                    ?? ($eleve->photo_path ? Storage::disk(config('filesystems.default', 'public'))->url($eleve->photo_path) : null),
                'classe' => $classe ? [
                    'classe_id' => $classe->id,
                    'libelle' => $classe->libelle,
                    'niveau' => $classe->niveau?->libelle,
                ] : null,
                'dernier_bulletin' => $bulletinData,
                'absences' => $absencesData,
                'finances' => $financesData,
                'evolution_moyennes' => ($bulletinsPubliesParEleve->get($eleve->id) ?? collect())
                    ->filter(fn ($b) => isset(($b->snapshot ?? [])['moyenne_generale']))
                    ->map(fn ($b) => [
                        'periode' => $b->periode?->libelle ?? 'Annuel',
                        'moyenne' => (float) $b->snapshot['moyenne_generale'],
                        'rang' => $b->snapshot['rang'] ?? null,
                    ])
                    ->values()
                    ->all(),
                'notifications' => $notificationsEnfant,
            ];
        }

        return [
            'parent' => [
                'id' => $parent->id,
                'nom' => $parent->nom,
                'prenoms' => $parent->prenoms,
                'telephone' => $parent->telephone,
                'email' => $parent->email,
            ],
            'annee_scolaire' => $annee ? [
                'id' => $annee->id,
                'libelle' => $annee->libelle,
                'est_courante' => (bool) $annee->est_courante,
            ] : null,
            'periode_courante' => $periode ? [
                'id' => $periode->id,
                'libelle' => $periode->libelle,
                'numero' => $periode->numero,
            ] : null,
            'notifications_non_lues' => $notificationsNonLues,
            'enfants' => $enfantsData,
        ];
    }

    /**
     * Retourne le détail d'un enfant et l'évolution de ses moyennes pour le graphique.
     *
     * @return array<string, mixed>
     */
    public function detailEnfant(ParentEleve $parent, Eleve $eleve): array
    {
        // 1. Vérification stricte que l'élève est rattaché à ce parent
        $estRattache = $parent->eleves()->where('eleves.id', $eleve->id)->exists();
        if (! $estRattache) {
            abort(404, "Élève introuvable ou non rattaché à ce compte parent.");
        }

        $etablissementId = (int) $parent->etablissement_id;
        $annee = $this->resoudreAnneeCourante($etablissementId);
        $periodeCourante = $annee?->periodes()->orderBy('numero')->first();

        $inscription = $eleve->inscriptions()
            ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->where('statut', StatutInscription::ACTIVE->value)
            ->with(['classe.niveau'])
            ->first();

        $classe = $inscription?->classe;

        // 2. Évolution des moyennes par période (pour graphique)
        $evolutionMoyennes = [];
        $periodes = $annee ? $annee->periodes()->orderBy('numero')->get() : collect();

        foreach ($periodes as $p) {
            $bulletin = Bulletin::withoutGlobalScopes()
                ->where('eleve_id', $eleve->id)
                ->where('periode_id', $p->id)
                ->where('statut', StatutBulletin::PUBLIE->value)
                ->whereNull('deleted_at')
                ->first();

            if ($bulletin) {
                $snap = $bulletin->snapshot ?? [];
                $stats = $snap['statistiques'] ?? [];

                $evolutionMoyennes[] = [
                    'periode_id' => $p->id,
                    'periode_libelle' => $p->libelle,
                    'periode_numero' => $p->numero,
                    'moyenne_generale' => isset($snap['moyenne_generale']) ? (float) $snap['moyenne_generale'] : null,
                    'rang' => $snap['rang'] ?? null,
                    'moyenne_classe' => isset($stats['moyenne_classe']) ? (float) $stats['moyenne_classe'] : null,
                    'plus_forte_moyenne' => isset($stats['plus_forte_moyenne']) ? (float) $stats['plus_forte_moyenne'] : null,
                    'plus_faible_moyenne' => isset($stats['plus_faible_moyenne']) ? (float) $stats['plus_faible_moyenne'] : null,
                    'statut' => 'publie',
                    'lien_pdf' => "/api/bulletins/{$bulletin->id}/pdf",
                ];
            } else {
                // Aucun bulletin publié : aucune donnée divulguée
                $evolutionMoyennes[] = [
                    'periode_id' => $p->id,
                    'periode_libelle' => $p->libelle,
                    'periode_numero' => $p->numero,
                    'moyenne_generale' => null,
                    'rang' => null,
                    'moyenne_classe' => null,
                    'plus_forte_moyenne' => null,
                    'plus_faible_moyenne' => null,
                    'statut' => 'non_disponible',
                    'lien_pdf' => null,
                ];
            }
        }

        // Bulletin annuel s'il est publié
        if ($annee) {
            $bulletinAnnuel = Bulletin::withoutGlobalScopes()
                ->where('eleve_id', $eleve->id)
                ->where('annee_scolaire_id', $annee->id)
                ->whereNull('periode_id')
                ->where('statut', StatutBulletin::PUBLIE->value)
                ->whereNull('deleted_at')
                ->first();

            if ($bulletinAnnuel) {
                $snapAnnuel = $bulletinAnnuel->snapshot ?? [];
                $statsAnnuel = $snapAnnuel['statistiques'] ?? [];

                $evolutionMoyennes[] = [
                    'periode_id' => null,
                    'periode_libelle' => 'Bilan Annuel',
                    'periode_numero' => 999,
                    'moyenne_generale' => isset($snapAnnuel['moyenne_generale'])
                        ? (float) $snapAnnuel['moyenne_generale']
                        : (isset($snapAnnuel['moyenne_annuelle']) ? (float) $snapAnnuel['moyenne_annuelle'] : null),
                    'rang' => $snapAnnuel['rang'] ?? $snapAnnuel['rang_annuel'] ?? null,
                    'moyenne_classe' => isset($statsAnnuel['moyenne_classe']) ? (float) $statsAnnuel['moyenne_classe'] : null,
                    'plus_forte_moyenne' => isset($statsAnnuel['plus_forte_moyenne']) ? (float) $statsAnnuel['plus_forte_moyenne'] : null,
                    'plus_faible_moyenne' => isset($statsAnnuel['plus_faible_moyenne']) ? (float) $statsAnnuel['plus_faible_moyenne'] : null,
                    'statut' => 'publie',
                    'lien_pdf' => "/api/bulletins/{$bulletinAnnuel->id}/pdf",
                ];
            }
        }

        // 3. Absences
        $absencesData = [
            'nb_absences' => 0,
            'nb_absences_justifiees' => 0,
            'nb_absences_non_justifiees' => 0,
            'nb_retards' => 0,
            'total_heures_minutes_retard' => '0h 00min',
        ];

        if ($periodeCourante) {
            $totaux = $this->absenceService->totauxEleve($eleve, $periodeCourante);
            $absencesData = [
                'nb_absences' => (int) $totaux['nb_absences'],
                'nb_absences_justifiees' => (int) $totaux['nb_absences_justifiees'],
                'nb_absences_non_justifiees' => (int) $totaux['nb_absences_non_justifiees'],
                'nb_retards' => (int) $totaux['nb_retards'],
                'total_heures_minutes_retard' => $totaux['total_heures_minutes_retard'],
            ];
        }

        // 4. Finances
        $finances = [
            'total_du' => 0,
            'total_paye' => 0,
            'total_solde' => 0,
            'statut' => 'a_jour',
            'prochaine_echeance' => null,
        ];

        if ($annee) {
            $sitFin = $this->financeService->situationEleve($eleve, $annee);
            $totFin = $sitFin['totaux'] ?? [];

            $finances = [
                'total_du' => (int) ($totFin['total_attendu'] ?? $totFin['total_du'] ?? 0),
                'total_paye' => (int) ($totFin['total_paye'] ?? 0),
                'total_solde' => (int) ($totFin['total_solde'] ?? 0),
                'statut' => $totFin['statut'] ?? 'a_jour',
                'prochaine_echeance' => $this->determinerProchaineEcheance($eleve, $annee),
            ];
        }

        return [
            'eleve' => [
                'id' => $eleve->id,
                'matricule' => $eleve->matricule,
                'nom' => $eleve->nom,
                'prenoms' => $eleve->prenoms,
                'sexe' => $eleve->sexe?->value ?? $eleve->sexe,
                'date_naissance' => $eleve->date_naissance?->format('Y-m-d'),
                'photo_url' => $eleve->photoDataUri()
                    ?? ($eleve->photo_path ? Storage::disk(config('filesystems.default', 'public'))->url($eleve->photo_path) : null),
                'classe' => $classe ? [
                    'classe_id' => $classe->id,
                    'libelle' => $classe->libelle,
                    'niveau' => $classe->niveau?->libelle,
                ] : null,
            ],
            'annee_scolaire' => $annee ? [
                'id' => $annee->id,
                'libelle' => $annee->libelle,
            ] : null,
            'evolution_moyennes' => $evolutionMoyennes,
            'absences' => $absencesData,
            'finances' => $finances,
        ];
    }

    /**
     * Détermine la prochaine échéance due ou en cours de paiement pour l'élève.
     *
     * @return array<string, mixed>|null
     */
    protected function determinerProchaineEcheance(Eleve $eleve, AnneeScolaire $annee): ?array
    {
        $inscription = $eleve->inscriptions()
            ->where('annee_scolaire_id', $annee->id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->with(['classe.niveau'])
            ->first();

        $niveauId = $inscription?->classe?->niveau_id;

        $fraisApplicables = Frais::withoutGlobalScopes()
            ->where('etablissement_id', $eleve->etablissement_id)
            ->where('annee_scolaire_id', $annee->id)
            ->where(function ($query) use ($niveauId): void {
                $query->whereNull('niveau_id');
                if ($niveauId) {
                    $query->orWhere('niveau_id', $niveauId);
                }
            })
            ->with(['echeances' => fn ($q) => $q->orderBy('date_limite')->orderBy('ordre')])
            ->get();

        $now = now()->startOfDay();
        $prochaine = null;

        foreach ($fraisApplicables as $frais) {
            $remises = (int) $eleve->remises()
                ->where('frais_id', $frais->id)
                ->where('annee_scolaire_id', $annee->id)
                ->sum('montant');

            $paye = (int) $eleve->paiements()
                ->where('frais_id', $frais->id)
                ->where('annee_scolaire_id', $annee->id)
                ->where('statut', 'valide')
                ->sum('montant');

            $credit = $remises + $paye;

            foreach ($frais->echeances as $ech) {
                $montant = (int) $ech->montant;
                $couvert = min($credit, $montant);
                $credit -= $couvert;
                $reste = $montant - $couvert;

                if ($reste > 0) {
                    $dateLimite = Carbon::parse($ech->date_limite)->startOfDay();
                    $echData = [
                        'echeance_id' => $ech->id,
                        'frais_id' => $frais->id,
                        'frais_libelle' => $frais->libelle,
                        'libelle' => $ech->libelle,
                        'montant_total' => $montant,
                        'montant_restant' => $reste,
                        'date_limite' => $ech->date_limite->format('Y-m-d'),
                        'est_en_retard' => $dateLimite->lt($now),
                    ];

                    // On retient la première échéance non soldée
                    if ($prochaine === null || Carbon::parse($echData['date_limite'])->lt(Carbon::parse($prochaine['date_limite']))) {
                        $prochaine = $echData;
                    }
                }
            }
        }

        return $prochaine;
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
