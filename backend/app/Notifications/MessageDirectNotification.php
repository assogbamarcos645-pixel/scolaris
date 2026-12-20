<?php

namespace App\Notifications;

use App\Models\MessageDirect;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MessageDirectNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly MessageDirect $messageDirect,
        private readonly string $expediteurNom,
        private readonly string $expediteurRole
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'message_direct',
            'titre' => 'Nouveau message : ' . $this->messageDirect->objet,
            'message' => sprintf(
                '%s (%s) vous a envoyé un message : %s',
                $this->expediteurNom,
                $this->expediteurRole,
                mb_substr($this->messageDirect->contenu, 0, 140)
            ),
            'message_direct_id' => $this->messageDirect->id,
            'expediteur_id' => $this->messageDirect->expediteur_id,
            'eleve_id' => $this->messageDirect->eleve_id,
        ];
    }
}
