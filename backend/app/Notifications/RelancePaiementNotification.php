<?php

namespace App\Notifications;

use App\Models\Eleve;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RelancePaiementNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int, array<string, mixed>>  $echeances
     */
    public function __construct(
        public Eleve $eleve,
        public int $montantRetard,
        public array $echeances
    ) {}

    /**
     * Détermine les canaux de transmission pour ce destinataire en fonction de ses préférences.
     *
     * @return array<int, string>
     */
    public function via(mixed $notifiable): array
    {
        $canaux = ['database'];

        if ($notifiable instanceof User) {
            if ($notifiable->notif_email && ! empty($notifiable->email)) {
                $canaux[] = 'mail';
            }

            if ($notifiable->notif_sms && ! empty($notifiable->routeNotificationForSms())) {
                $canaux[] = SmsChannel::class;
            }
        }

        return $canaux;
    }

    /**
     * Données enregistrées pour le canal Database (in-app).
     *
     * @return array<string, mixed>
     */
    public function toDatabase(mixed $notifiable): array
    {
        return [
            'type' => 'relance_paiement',
            'eleve_id' => $this->eleve->id,
            'eleve_nom' => $this->eleve->nom . ' ' . $this->eleve->prenoms,
            'montant_retard' => $this->montantRetard,
            'nombre_echeances' => count($this->echeances),
            'echeances' => $this->echeances,
            'message' => "Rappel : Un montant en retard de " . number_format($this->montantRetard, 0, ',', ' ') . " FCFA est constaté pour l'élève {$this->eleve->nom} {$this->eleve->prenoms}.",
        ];
    }

    /**
     * Contenu du message pour le canal Mail.
     */
    public function toMail(mixed $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Rappel de règlement des frais scolaires - {$this->eleve->nom} {$this->eleve->prenoms}")
            ->greeting("Bonjour {$notifiable->name},")
            ->line("Sauf erreur ou omission de notre part, un montant en retard de " . number_format($this->montantRetard, 0, ',', ' ') . " FCFA est actuellement constaté pour la scolarité de l'élève {$this->eleve->nom} {$this->eleve->prenoms}.")
            ->line("Détail des échéances échues non régularisées :");

        foreach ($this->echeances as $ech) {
            $libelle = $ech['libelle'] ?? 'Échéance';
            $frais = $ech['frais_libelle'] ?? 'Frais';
            $restant = number_format($ech['montant_restant'] ?? $ech['montant'] ?? 0, 0, ',', ' ');
            $dateLimite = $ech['date_limite'] ?? '';
            $mail->line("• {$frais} ({$libelle}) : {$restant} FCFA (date limite dépassée : {$dateLimite})");
        }

        return $mail->line("Nous vous remercions de bien vouloir vous rapprocher du service de l'intendance ou de la caisse pour régulariser cette situation.")
            ->salutation("Cordialement, La Direction de l'Établissement");
    }

    /**
     * Contenu du SMS pour le canal custom SmsChannel.
     */
    public function toSms(mixed $notifiable): string
    {
        $montantFormatte = number_format($this->montantRetard, 0, ',', ' ');

        return "Scolaris: Rappel de paiement pour {$this->eleve->nom} {$this->eleve->prenoms}. Montant en retard: {$montantFormatte} FCFA. Merci de vous rapprocher de la caisse de l'école.";
    }
}
