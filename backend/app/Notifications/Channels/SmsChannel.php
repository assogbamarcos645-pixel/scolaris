<?php

namespace App\Notifications\Channels;

use App\Services\Sms\SmsGatewayInterface;
use Illuminate\Notifications\Notification;

class SmsChannel
{
    public function __construct(
        protected SmsGatewayInterface $smsGateway
    ) {}

    /**
     * Envoie la notification par SMS via la passerelle configurée.
     */
    public function send(mixed $notifiable, Notification $notification): ?bool
    {
        if (! method_exists($notification, 'toSms')) {
            return null;
        }

        $message = $notification->toSms($notifiable);
        if (! $message) {
            return null;
        }

        $to = method_exists($notifiable, 'routeNotificationForSms')
            ? $notifiable->routeNotificationForSms($notification)
            : ($notifiable->telephone ?? $notifiable->phone ?? null);

        if (! $to && method_exists($notifiable, 'parent')) {
            $to = $notifiable->parent?->telephone;
        }

        if (! $to) {
            return false;
        }

        return $this->smsGateway->send($to, $message);
    }
}
