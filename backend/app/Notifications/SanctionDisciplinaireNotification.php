<?php

namespace App\Notifications;

use App\Models\Eleve;
use App\Models\FaitEleve;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SanctionDisciplinaireNotification extends Notification
{
    use Queueable;

    private const SANCTION_LABELS = [
        'avertissement' => 'Avertissement',
        'blame' => 'Blâme',
        'convocation_parent' => 'Convocation des parents',
        'retenue' => 'Retenue / Travail d\'intérêt scolaire',
        'exclusion_temporaire' => 'Exclusion temporaire',
        'conseil_discipline' => 'Passage en Conseil de discipline',
    ];

    public function __construct(
        private readonly FaitEleve $fait,
        private readonly Eleve $eleve,
        private readonly string $etablissementNom
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if (! empty($notifiable->email)) {
            $channels[] = 'mail';
        }
        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $sanctionLabel = self::SANCTION_LABELS[$this->fait->type_sanction ?? ''] ?? 'Notification disciplinaire';
        $eleveNom = trim($this->eleve->prenoms . ' ' . $this->eleve->nom);

        $mail = (new MailMessage())
            ->subject("[{$this->etablissementNom}] {$sanctionLabel} — {$eleveNom}")
            ->greeting("Bonjour {$notifiable->name},")
            ->line("Une mesure disciplinaire a été enregistrée pour votre enfant {$eleveNom} le {$this->fait->date_fait?->format('d/m/Y')}.")
            ->line("Nature de la mesure : {$sanctionLabel}")
            ->line("Objet : {$this->fait->titre}")
            ->line("Motif : {$this->fait->description}");

        if ($this->fait->decision_prise) {
            $mail->line("Décision / suite attendue : {$this->fait->decision_prise}");
        }

        return $mail->line("Vous pouvez consulter le suivi complet depuis votre espace Parent Scolaris.");
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $sanctionLabel = self::SANCTION_LABELS[$this->fait->type_sanction ?? ''] ?? 'Suivi disciplinaire';
        $eleveNom = trim($this->eleve->prenoms . ' ' . $this->eleve->nom);

        return [
            'type' => 'sanction_disciplinaire',
            'titre' => "{$sanctionLabel} — {$eleveNom}",
            'message' => sprintf(
                '%s (%s) : %s%s',
                $this->fait->titre,
                $this->fait->date_fait?->format('d/m/Y') ?? '',
                mb_substr($this->fait->description, 0, 140),
                $this->fait->decision_prise ? ' — Décision : ' . $this->fait->decision_prise : ''
            ),
            'fait_id' => $this->fait->id,
            'eleve_id' => $this->eleve->id,
            'type_sanction' => $this->fait->type_sanction,
            'gravite' => $this->fait->gravite,
        ];
    }
}
