<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

class LogSmsGateway implements SmsGatewayInterface
{
    /**
     * Envoie un SMS en l'écrivant dans les logs applicatifs (aucun coût externe).
     */
    public function send(string $to, string $message): bool
    {
        Log::info("[SMS SCOLARIS] Envoi à {$to} : {$message}");

        return true;
    }
}
