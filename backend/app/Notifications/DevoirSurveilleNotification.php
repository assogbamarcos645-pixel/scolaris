<?php

namespace App\Notifications;

use App\Enums\TypeEvaluation;
use App\Models\Eleve;
use App\Models\Evaluation;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DevoirSurveilleNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Evaluation $evaluation,
        public Eleve $eleve,
        public string $periodeNom,
        public string $matiereNom,
        public string $classeNom,
        public int $numeroDevoir,
        public string $dateFormatee
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $canauxActifs = $this->evaluation->etablissement?->canaux_notification_actifs ?? ['database', 'mail', 'sms'];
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

    protected function libelleEpreuve(): string
    {
        if ($this->evaluation->type === TypeEvaluation::COMPOSITION) {
            return "Composition ({$this->periodeNom})";
        }

        $rang = $this->numeroDevoir === 1 ? '1er devoir surveillé' : "{$this->numeroDevoir}e devoir surveillé";

        return "{$rang} ({$this->periodeNom})";
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $epreuve = $this->libelleEpreuve();
        $titre = $this->evaluation->titre ? " — {$this->evaluation->titre}" : '';

        return [
            'type' => 'devoir_surveille',
            'evaluation_id' => $this->evaluation->id,
            'eleve_id' => $this->eleve->id,
            'eleve_nom' => trim($this->eleve->nom.' '.$this->eleve->prenoms),
            'classe' => $this->classeNom,
            'matiere' => $this->matiereNom,
            'periode' => $this->periodeNom,
            'date_evaluation' => $this->dateFormatee,
            'lien' => '/parent/emploi-du-temps',
            'message' => "{$epreuve} en {$this->matiereNom}{$titre} programmé le {$this->dateFormatee} pour {$this->eleve->prenoms} {$this->eleve->nom} ({$this->classeNom}).",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $epreuve = $this->libelleEpreuve();

        return (new MailMessage)
            ->subject("Avis de {$epreuve} : {$this->matiereNom} ({$this->classeNom})")
            ->greeting("Bonjour {$notifiable->name},")
            ->line("Nous vous informons qu'un {$epreuve} de {$this->matiereNom} est programmé le {$this->dateFormatee} pour votre enfant {$this->eleve->prenoms} {$this->eleve->nom} ({$this->classeNom}).")
            ->action('Consulter le suivi scolaire', url('/parent/notifications'))
            ->line('Merci de veiller à sa bonne préparation.');
    }

    public function toSms(object $notifiable): string
    {
        $epreuve = $this->libelleEpreuve();

        return "Scolaris: {$epreuve} de {$this->matiereNom} prevu le {$this->dateFormatee} pour {$this->eleve->prenoms} ({$this->classeNom}).";
    }
}
