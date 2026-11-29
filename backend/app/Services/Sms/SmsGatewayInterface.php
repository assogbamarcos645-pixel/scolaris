<?php

namespace App\Services\Sms;

interface SmsGatewayInterface
{
    /**
     * Envoie un SMS au numéro de téléphone spécifié.
     *
     * @param  string  $to  Numéro de téléphone du destinataire
     * @param  string  $message  Contenu texte du SMS
     * @return bool Vrai si l'envoi est un succès, faux sinon
     */
    public function send(string $to, string $message): bool;
}
