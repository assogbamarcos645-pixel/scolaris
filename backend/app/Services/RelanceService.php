<?php

namespace App\Services;

use App\Models\AnneeScolaire;
use App\Models\Eleve;
use App\Models\NotificationEnvoi;
use App\Models\User;
use App\Notifications\RelancePaiementNotification;
use Illuminate\Support\Facades\DB;

class RelanceService
{
    public function __construct(
        protected FinanceService $financeService
    ) {}

    /**
     * Envoie ou simule la relance d'un élève spécifique.
     *
     * @return array<string, mixed>
     */
    public function envoyerRelanceEleve(Eleve $eleve, AnneeScolaire $anneeScolaire, bool $dryRun = false): array
    {
        $donnees = $this->financeService->preparerNotificationRelance($eleve, $anneeScolaire);
        $montantRetard = (int) $donnees['montant_retard'];
        $echeances = $donnees['echeances'] ?? [];

        if ($montantRetard <= 0 || empty($echeances)) {
            return [
                'eleve_id' => $eleve->id,
                'statut' => 'ignore',
                'motif' => 'Aucun montant ou échéance en retard.',
                'envoyes' => 0,
            ];
        }

        // Vérification anti-doublon (par défaut 7 jours)
        $delaiJours = (int) config('scolaris.relances.delai_jours', 7);
        $dateLimiteAntiDoublon = now()->subDays($delaiJours);

        $echeancesARelancer = [];
        foreach ($echeances as $ech) {
            $echeanceId = $ech['echeance_id'] ?? null;
            if ($echeanceId) {
                $dejaRelancee = NotificationEnvoi::withoutGlobalScopes()
                    ->where('etablissement_id', $eleve->etablissement_id)
                    ->where('reference_type', 'echeance')
                    ->where('reference_id', $echeanceId)
                    ->where('statut', 'envoye')
                    ->where('created_at', '>=', $dateLimiteAntiDoublon)
                    ->exists();

                if (! $dejaRelancee) {
                    $echeancesARelancer[] = $ech;
                }
            } else {
                $echeancesARelancer[] = $ech;
            }
        }

        if (empty($echeancesARelancer)) {
            return [
                'eleve_id' => $eleve->id,
                'statut' => 'ignore',
                'motif' => "Toutes les échéances en retard ont déjà été relancées il y a moins de {$delaiJours} jours.",
                'envoyes' => 0,
            ];
        }

        // Détermination des destinataires parents (contact principal ou tous les parents ayant un compte)
        $parentLinks = DB::table('eleve_parent')
            ->join('parents', 'parents.id', '=', 'eleve_parent.parent_id')
            ->where('eleve_parent.eleve_id', $eleve->id)
            ->select('parents.id as parent_id', 'parents.user_id', 'parents.telephone', 'parents.email', 'eleve_parent.est_contact_principal')
            ->get();

        $principal = $parentLinks->firstWhere('est_contact_principal', true);
        if ($principal && $principal->user_id) {
            $destinatairesUsers = User::withoutGlobalScopes()->where('id', $principal->user_id)->get();
        } else {
            $userIds = $parentLinks->pluck('user_id')->filter()->unique();
            $destinatairesUsers = User::withoutGlobalScopes()->whereIn('id', $userIds)->get();
        }

        if ($destinatairesUsers->isEmpty()) {
            if (! $dryRun) {
                NotificationEnvoi::create([
                    'etablissement_id' => $eleve->etablissement_id,
                    'notifiable_id' => $eleve->id,
                    'notifiable_type' => Eleve::class,
                    'type' => 'relance_paiement',
                    'canal' => 'tous',
                    'statut' => 'ignore',
                    'erreur' => "Aucun compte utilisateur parent rattaché à cet élève.",
                    'reference_type' => 'eleve',
                    'reference_id' => $eleve->id,
                    'created_at' => now(),
                ]);
            }

            return [
                'eleve_id' => $eleve->id,
                'statut' => 'ignore',
                'motif' => "Aucun compte utilisateur parent n'est rattaché à cet élève.",
                'envoyes' => 0,
            ];
        }

        if ($dryRun) {
            return [
                'eleve_id' => $eleve->id,
                'statut' => 'simule',
                'montant_retard' => $montantRetard,
                'nombre_echeances' => count($echeancesARelancer),
                'destinataires' => $destinatairesUsers->pluck('name')->all(),
                'envoyes' => $destinatairesUsers->count(),
            ];
        }

        $envoisReussis = 0;

        foreach ($destinatairesUsers as $userParent) {
            $notification = new RelancePaiementNotification($eleve, $montantRetard, $echeancesARelancer);
            $userParent->notify($notification);

            // Traçabilité par canal pour chaque échéance relancée
            foreach ($echeancesARelancer as $ech) {
                $echeanceId = $ech['echeance_id'] ?? null;

                // Canal Database
                NotificationEnvoi::create([
                    'etablissement_id' => $eleve->etablissement_id,
                    'notifiable_id' => $userParent->id,
                    'notifiable_type' => User::class,
                    'type' => 'relance_paiement',
                    'canal' => 'database',
                    'statut' => 'envoye',
                    'reference_type' => 'echeance',
                    'reference_id' => $echeanceId,
                    'created_at' => now(),
                ]);

                // Canal Mail
                $statutMail = ($userParent->notif_email && ! empty($userParent->email)) ? 'envoye' : 'ignore';
                $erreurMail = ! $userParent->notif_email ? 'Notifications email désactivées' : (empty($userParent->email) ? 'Adresse email manquante' : null);

                NotificationEnvoi::create([
                    'etablissement_id' => $eleve->etablissement_id,
                    'notifiable_id' => $userParent->id,
                    'notifiable_type' => User::class,
                    'type' => 'relance_paiement',
                    'canal' => 'mail',
                    'statut' => $statutMail,
                    'erreur' => $erreurMail,
                    'reference_type' => 'echeance',
                    'reference_id' => $echeanceId,
                    'created_at' => now(),
                ]);

                // Canal SMS
                $tel = $userParent->routeNotificationForSms();
                $statutSms = ($userParent->notif_sms && ! empty($tel)) ? 'envoye' : 'ignore';
                $erreurSms = ! $userParent->notif_sms ? 'Notifications SMS désactivées' : (empty($tel) ? 'Numéro de téléphone manquant' : null);

                NotificationEnvoi::create([
                    'etablissement_id' => $eleve->etablissement_id,
                    'notifiable_id' => $userParent->id,
                    'notifiable_type' => User::class,
                    'type' => 'relance_paiement',
                    'canal' => 'sms',
                    'statut' => $statutSms,
                    'erreur' => $erreurSms,
                    'reference_type' => 'echeance',
                    'reference_id' => $echeanceId,
                    'created_at' => now(),
                ]);
            }

            $envoisReussis++;
        }

        return [
            'eleve_id' => $eleve->id,
            'statut' => 'envoye',
            'montant_retard' => $montantRetard,
            'echeances_relancees' => count($echeancesARelancer),
            'destinataires' => $destinatairesUsers->count(),
            'envoyes' => $envoisReussis,
        ];
    }

    /**
     * Envoie les relances en masse pour tous les impayés filtrés d'un établissement.
     *
     * @param  array<string, mixed>  $filtres
     * @return array<string, mixed>
     */
    public function envoyerRelancesEnMasse(AnneeScolaire $anneeScolaire, array $filtres, bool $dryRun, int $etablissementId): array
    {
        $impayes = $this->financeService->impayes($anneeScolaire, $filtres, $etablissementId);
        $elevesEnRetard = $impayes['eleves'] ?? [];

        $totalTraites = 0;
        $totalEnvoyes = 0;
        $totalIgnores = 0;
        $details = [];

        foreach ($elevesEnRetard as $item) {
            $eleveId = $item['eleve']['id'] ?? null;
            if (! $eleveId) {
                continue;
            }

            /** @var Eleve|null $eleve */
            $eleve = Eleve::withoutGlobalScopes()->find($eleveId);
            if (! $eleve) {
                continue;
            }

            $totalTraites++;
            $resultat = $this->envoyerRelanceEleve($eleve, $anneeScolaire, $dryRun);
            $details[] = $resultat;

            if ($resultat['statut'] === 'envoye' || $resultat['statut'] === 'simule') {
                $totalEnvoyes++;
            } else {
                $totalIgnores++;
            }
        }

        return [
            'dry_run' => $dryRun,
            'total_impayes_detectes' => count($elevesEnRetard),
            'total_traites' => $totalTraites,
            'total_envoyes' => $totalEnvoyes,
            'total_ignores' => $totalIgnores,
            'details' => $details,
        ];
    }
}
