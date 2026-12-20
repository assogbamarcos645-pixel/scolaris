import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { Card } from '../ui/Card';
import { Button } from '../ui/Button';
import { Badge } from '../ui/Badge';
import { useToast } from '../ui/Toast';
import { Bell, BellOff, Smartphone } from 'lucide-react';

function urlBase64ToUint8Array(base64String: string): Uint8Array<ArrayBuffer> {
  const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
  const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
  const rawData = window.atob(base64);
  const buffer = new ArrayBuffer(rawData.length);
  const outputArray = new Uint8Array(buffer);
  for (let i = 0; i < rawData.length; ++i) {
    outputArray[i] = rawData.charCodeAt(i);
  }
  return outputArray;
}

export const PushNotificationToggle: React.FC = () => {
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();
  const [busy, setBusy] = useState(false);

  const isSupported =
    typeof window !== 'undefined' &&
    'Notification' in window &&
    'serviceWorker' in navigator;

  const { data: pushConfig } = useQuery({
    queryKey: ['push-config'],
    queryFn: async () => (await api.get('/push/config')).data,
  });

  const subscribed = Boolean(pushConfig?.subscribed);

  const handleSubscribe = async () => {
    if (!isSupported) {
      toastError('Votre navigateur ne prend pas en charge les notifications Push PWA.');
      return;
    }

    setBusy(true);
    try {
      const permission = await Notification.requestPermission();
      if (permission !== 'granted') {
        toastError('Autorisation refusée dans le navigateur.');
        return;
      }

      const registration = await navigator.serviceWorker.ready;
      let endpoint = `pwa-local://${window.location.origin}/${Date.now()}`;
      let keys: { p256dh?: string; auth?: string } = {};

      if ('PushManager' in window && pushConfig?.vapid_public_key) {
        const existing = await registration.pushManager.getSubscription();
        const sub =
          existing ||
          (await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(pushConfig.vapid_public_key),
          }));
        const json = sub.toJSON();
        if (json.endpoint) endpoint = json.endpoint;
        if (json.keys) {
          keys = { p256dh: json.keys.p256dh, auth: json.keys.auth };
        }
      }

      await api.post('/push/subscribe', { endpoint, keys });
      success('Notifications Push activées sur cet appareil.');
      queryClient.invalidateQueries({ queryKey: ['push-config'] });
    } catch (err: any) {
      toastError(err?.message || 'Impossible d\'activer les notifications push.');
    } finally {
      setBusy(false);
    }
  };

  const handleUnsubscribe = async () => {
    setBusy(true);
    try {
      let endpoint: string | undefined;
      if (isSupported && 'PushManager' in window) {
        const registration = await navigator.serviceWorker.ready;
        const sub = await registration.pushManager.getSubscription();
        if (sub) {
          endpoint = sub.endpoint;
          await sub.unsubscribe();
        }
      }
      await api.post('/push/unsubscribe', endpoint ? { endpoint } : {});
      success('Notifications Push désactivées.');
      queryClient.invalidateQueries({ queryKey: ['push-config'] });
    } catch (err: any) {
      toastError(err?.message || 'Impossible de désactiver les notifications push.');
    } finally {
      setBusy(false);
    }
  };

  return (
    <Card
      title="Notifications Push (PWA & Mobile)"
      subtitle="Recevez instantanément les alertes (absences, devoirs surveillés, sanctions, messages directs) même lorsque l'application est fermée."
    >
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div className="flex items-start gap-3">
          <div className="w-10 h-10 rounded-xl bg-[#2329A8]/10 dark:bg-[#355CF5]/20 flex items-center justify-center shrink-0">
            <Smartphone className="w-5 h-5 text-[#2329A8] dark:text-[#8aa4ff]" />
          </div>
          <div className="space-y-1">
            <div className="flex items-center gap-2 flex-wrap">
              <span className="text-sm font-bold text-[#181b2e] dark:text-white">
                Statut sur cet appareil
              </span>
              <Badge variant={subscribed ? 'success' : 'neutral'} size="sm">
                {subscribed ? 'Activées' : 'Non activées'}
              </Badge>
            </div>
            <p className="text-xs text-[#5a607a] dark:text-[#9aa3c7]">
              {!isSupported
                ? 'Votre navigateur actuel ne supporte pas le Service Worker Push.'
                : subscribed
                  ? `${pushConfig?.subscriptions_count || 1} appareil(s) abonné(s) pour votre compte.`
                  : 'Cliquez sur le bouton ci-contre pour autoriser les notifications navigateur/PWA.'}
            </p>
          </div>
        </div>

        <div className="shrink-0">
          {subscribed ? (
            <Button variant="outline" size="sm" isLoading={busy} onClick={handleUnsubscribe}>
              <BellOff className="w-4 h-4" />
              Désactiver
            </Button>
          ) : (
            <Button
              size="sm"
              isLoading={busy}
              disabled={!isSupported}
              onClick={handleSubscribe}
              className="bg-[#2329A8] hover:bg-[#1b2085] text-white border-none"
            >
              <Bell className="w-4 h-4" />
              Activer les notifications Push
            </Button>
          )}
        </div>
      </div>
    </Card>
  );
};
