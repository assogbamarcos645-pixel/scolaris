<?php

namespace App\Notifications;

use App\Models\Eleve;
use App\Models\Etablissement;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AbsenceNonJustifieeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Eleve $eleve,
        public string $dateAbsence,
        public int $cumul,
        public int $seuil,
        public string $periodeNom
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $etablissement = Etablissement::withoutGlobalScopes()->find($this->eleve->etablissement_id);
        $canauxActifs = $etablissement?->canaux_notification_actifs ?? ['database', 'mail', 'sms'];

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
            'type' => 'absence_non_justifiee',
            'eleve_id' => $this->eleve->id,
            'eleve_nom' => $this->eleve->nom . ' ' . $this->eleve->prenoms,
            'date' => $this->dateAbsence,
            'cumul' => $this->cumul,
            'seuil' => $this->seuil,
            'periode' => $this->periodeNom,
            'message' => "Alerte : {$this->eleve->prenoms} {$this->eleve->nom} a atteint un cumul de {$this->cumul} absence(s) non justifiée(s) pour la période {$this->periodeNom} (date de la dernière absence : {$this->dateAbsence}).",
        ];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Alerte assiduité : absences non justifiées - {$this->eleve->nom} {$this->eleve->prenoms}")
            ->greeting("Bonjour {$notifiable->name},")
            ->line("Nous vous informons que votre enfant {$this->eleve->nom} {$this->eleve->prenoms} a atteint un cumul de {$this->cumul} absence(s) non justifiée(s) pour la période {$this->periodeNom}.")
            ->line("Dernière absence constatée le : {$this->dateAbsence}.")
            ->line("Seuil d'alerte de l'établissement : {$this->seuil} absences.")
            ->line("Veuillez prendre contact avec l'administration de l'établissement ou fournir un justificatif dans les plus brefs délais.")
            ->line("Merci de votre collaboration pour le suivi scolaire de votre enfant.");
    }

    /**
     * Get the SMS representation of the notification.
     */
    public function toSms(object $notifiable): string
    {
        return "Scolaris: Alerte absences pour {$this->eleve->prenoms}. Cumul de {$this->cumul} absences non justifiees atteint le {$this->dateAbsence}. Contactez l'etablissement.";
    }
}
