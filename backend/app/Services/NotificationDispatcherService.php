<?php

namespace App\Services;

use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\NotificationEnvoi;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class NotificationDispatcherService
{
    /**
     * Envoie une notification aux parents d'un élève et trace chaque canal dans notification_envois.
     *
     * @return array{destinataires: int, envoyes: int, statut: string}
     */
    public function notifierParents(
        Eleve $eleve,
        Notification $notification,
        string $type,
        ?string $referenceType = null,
        ?int $referenceId = null
    ): array {
        $etablissement = Etablissement::withoutGlobalScopes()->find($eleve->etablissement_id);
        $canauxActifs = $etablissement?->canaux_notification_actifs ?? ['database', 'mail', 'sms'];

        // Recherche des parents rattachés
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
            NotificationEnvoi::create([
                'etablissement_id' => $eleve->etablissement_id,
                'notifiable_id' => $eleve->id,
                'notifiable_type' => Eleve::class,
                'type' => $type,
                'canal' => 'tous',
                'statut' => 'ignore',
                'erreur' => 'Aucun compte utilisateur parent rattaché à cet élève.',
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'created_at' => now(),
            ]);

            return [
                'destinataires' => 0,
                'envoyes' => 0,
                'statut' => 'ignore',
            ];
        }

        $envoisReussis = 0;

        foreach ($destinatairesUsers as $userParent) {
            $userParent->notify($notification);

            // Traçabilité Database
            $statutDb = in_array('database', $canauxActifs, true) ? 'envoye' : 'ignore';
            $erreurDb = $statutDb === 'ignore' ? 'Canal base de données désactivé par l\'établissement' : null;
            NotificationEnvoi::create([
                'etablissement_id' => $eleve->etablissement_id,
                'notifiable_id' => $userParent->id,
                'notifiable_type' => User::class,
                'type' => $type,
                'canal' => 'database',
                'statut' => $statutDb,
                'erreur' => $erreurDb,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'created_at' => now(),
            ]);

            // Traçabilité Mail
            if (! in_array('mail', $canauxActifs, true)) {
                $statutMail = 'ignore';
                $erreurMail = 'Canal email désactivé par l\'établissement';
            } elseif (! ($userParent->notif_email ?? true)) {
                $statutMail = 'ignore';
                $erreurMail = 'Notifications email désactivées';
            } elseif (empty($userParent->email)) {
                $statutMail = 'ignore';
                $erreurMail = 'Adresse email manquante';
            } else {
                $statutMail = 'envoye';
                $erreurMail = null;
            }

            NotificationEnvoi::create([
                'etablissement_id' => $eleve->etablissement_id,
                'notifiable_id' => $userParent->id,
                'notifiable_type' => User::class,
                'type' => $type,
                'canal' => 'mail',
                'statut' => $statutMail,
                'erreur' => $erreurMail,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'created_at' => now(),
            ]);

            // Traçabilité SMS
            $tel = $userParent->routeNotificationForSms();
            if (! in_array('sms', $canauxActifs, true)) {
                $statutSms = 'ignore';
                $erreurSms = 'Canal SMS désactivé par l\'établissement';
            } elseif (! ($userParent->notif_sms ?? true)) {
                $statutSms = 'ignore';
                $erreurSms = 'Notifications SMS désactivées';
            } elseif (empty($tel)) {
                $statutSms = 'ignore';
                $erreurSms = 'Numéro de téléphone manquant';
            } else {
                $statutSms = 'envoye';
                $erreurSms = null;
            }

            NotificationEnvoi::create([
                'etablissement_id' => $eleve->etablissement_id,
                'notifiable_id' => $userParent->id,
                'notifiable_type' => User::class,
                'type' => $type,
                'canal' => 'sms',
                'statut' => $statutSms,
                'erreur' => $erreurSms,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'created_at' => now(),
            ]);

            $envoisReussis++;
        }

        return [
            'destinataires' => $destinatairesUsers->count(),
            'envoyes' => $envoisReussis,
            'statut' => 'envoye',
        ];
    }
}
