<?php

namespace App\Notifications;

use App\Models\Bulletin;
use App\Models\Eleve;
use App\Models\Periode;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BulletinPublieNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Bulletin $bulletin,
        public Eleve $eleve,
        public ?Periode $periode,
        public string $periodeNom,
        public string|float $moyenneGenerale,
        public string|int $rang,
        public string $lien
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $canauxActifs = $this->bulletin->etablissement?->canaux_notification_actifs ?? ['database', 'mail', 'sms'];

        $canaux = [];

        if (in_array('database', $canauxActifs, true)) {
            $canaux[] = 'database';
        }

        if (in_array('mail', $canauxActifs, true) && ($notifiable->notif_email ?? true) && ! empty($notifiable->email)) {
            $canaux[] = 'mail';
        }

        if (in_array('sms', $canauxActifs, true) && ($notifiable->notif_sms ?? true) && ! empty($notifiable->routeNotificationForSms())) {
            $canaux[] = SmsChannel::class;
        }

        return $canaux;
    }

    /**
     * Get the database representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'bulletin_publie',
            'bulletin_id' => $this->bulletin->id,
            'eleve_id' => $this->eleve->id,
            'eleve_nom' => $this->eleve->nom . ' ' . $this->eleve->prenoms,
            'periode' => $this->periodeNom,
            'moyenne_generale' => (string) $this->moyenneGenerale,
            'rang' => (string) $this->rang,
            'lien' => $this->lien,
            'message' => "Le bulletin de {$this->eleve->prenoms} {$this->eleve->nom} pour la période {$this->periodeNom} est disponible. Moyenne : {$this->moyenneGenerale}/20, Rang : {$this->rang}.",
        ];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Publication du bulletin : {$this->eleve->nom} {$this->eleve->prenoms} ({$this->periodeNom})")
            ->greeting("Bonjour {$notifiable->name},")
            ->line("Le bulletin de notes de votre enfant {$this->eleve->nom} {$this->eleve->prenoms} pour la période {$this->periodeNom} est désormais publié et consultable.")
            ->line("Moyenne générale : {$this->moyenneGenerale}/20")
            ->line("Rang : {$this->rang}")
            ->action('Consulter le bulletin', url($this->lien))
            ->line("Merci pour votre confiance.");
    }

    /**
     * Get the SMS representation of the notification.
     */
    public function toSms(object $notifiable): string
    {
        return "Scolaris: Le bulletin de {$this->eleve->prenoms} ({$this->periodeNom}) est disponible. Moyenne: {$this->moyenneGenerale}/20, Rang: {$this->rang}.";
    }
}
