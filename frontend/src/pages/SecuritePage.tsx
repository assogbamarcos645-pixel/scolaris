import React, { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { api } from '../lib/api';
import { Card } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Badge } from '../components/ui/Badge';
import { Input } from '../components/ui/Input';
import { Spinner } from '../components/ui/Spinner';
import { useToast } from '../components/ui/Toast';
import { ShieldCheck, ShieldOff, KeyRound, Copy, RefreshCw } from 'lucide-react';
import { PushNotificationToggle } from '../components/pwa/PushNotificationToggle';

export const SecuritePage: React.FC = () => {
  const queryClient = useQueryClient();
  const { success, error: toastError } = useToast();

  const [setupData, setSetupData] = useState<{
    secret: string;
    qr_code_svg: string;
  } | null>(null);
  const [confirmCode, setConfirmCode] = useState('');
  const [recoveryCodes, setRecoveryCodes] = useState<string[] | null>(null);
  const [password, setPassword] = useState('');

  // Changement de mot de passe personnel
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [confirmNewPassword, setConfirmNewPassword] = useState('');

  const changePasswordMutation = useMutation({
    mutationFn: async () => {
      const res = await api.post('/password/change', {
        current_password: currentPassword,
        password: newPassword,
        password_confirmation: confirmNewPassword,
      });
      return res.data;
    },
    onSuccess: () => {
      success('Mot de passe mis à jour avec succès.');
      setCurrentPassword('');
      setNewPassword('');
      setConfirmNewPassword('');
    },
    onError: (err: any) => toastError(err?.message || 'Erreur lors du changement de mot de passe.'),
  });

  const { data: status, isLoading } = useQuery({
    queryKey: ['2fa-status'],
    queryFn: async () => {
      const res = await api.get('/2fa/status');
      return res.data as {
        enabled: boolean;
        confirmed_at: string | null;
        recovery_codes_remaining: number;
      };
    },
  });

  const setupMutation = useMutation({
    mutationFn: async () => {
      const res = await api.post('/2fa/setup');
      return res.data;
    },
    onSuccess: (data) => {
      setSetupData({ secret: data.secret, qr_code_svg: data.qr_code_svg });
      setRecoveryCodes(null);
      setConfirmCode('');
    },
    onError: (err: any) => toastError(err?.message || 'Impossible de démarrer la configuration 2FA.'),
  });

  const confirmMutation = useMutation({
    mutationFn: async () => {
      const res = await api.post('/2fa/confirm', { code: confirmCode.trim() });
      return res.data;
    },
    onSuccess: (data) => {
      success('Double authentification activée avec succès.');
      setSetupData(null);
      setConfirmCode('');
      setRecoveryCodes(data.recovery_codes || []);
      queryClient.invalidateQueries({ queryKey: ['2fa-status'] });
    },
    onError: (err: any) => toastError(err?.message || 'Code de vérification invalide.'),
  });

  const disableMutation = useMutation({
    mutationFn: async () => {
      const res = await api.post('/2fa/disable', { password });
      return res.data;
    },
    onSuccess: () => {
      success('Double authentification désactivée.');
      setPassword('');
      setRecoveryCodes(null);
      queryClient.invalidateQueries({ queryKey: ['2fa-status'] });
    },
    onError: (err: any) => toastError(err?.message || 'Mot de passe incorrect.'),
  });

  const regenMutation = useMutation({
    mutationFn: async () => {
      const res = await api.post('/2fa/recovery-codes', { password });
      return res.data;
    },
    onSuccess: (data) => {
      success('Nouveaux codes de secours générés.');
      setPassword('');
      setRecoveryCodes(data.recovery_codes || []);
      queryClient.invalidateQueries({ queryKey: ['2fa-status'] });
    },
    onError: (err: any) => toastError(err?.message || 'Mot de passe incorrect.'),
  });

  const copyRecoveryCodes = () => {
    if (!recoveryCodes) return;
    navigator.clipboard?.writeText(recoveryCodes.join('\n'));
    success('Codes de secours copiés dans le presse-papiers.');
  };

  if (isLoading) {
    return (
      <div className="flex justify-center py-24">
        <Spinner size="lg" label="Chargement des paramètres de sécurité..." />
      </div>
    );
  }

  const enabled = Boolean(status?.enabled);

  return (
    <div className="space-y-6 max-w-2xl">
      <div>
        <h2 className="text-xl font-bold text-slate-900 tracking-tight">
          Sécurité & Double Authentification (2FA)
        </h2>
        <p className="text-xs text-slate-500 mt-1">
          Protégez votre compte avec une application Authenticator (Google Authenticator, Authy, Microsoft Authenticator).
        </p>
      </div>

      <Card>
        <div className="flex items-center justify-between gap-4">
          <div className="flex items-center gap-3">
            <div
              className={`w-11 h-11 rounded-xl flex items-center justify-center ${
                enabled ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'
              }`}
            >
              {enabled ? <ShieldCheck className="w-6 h-6" /> : <ShieldOff className="w-6 h-6" />}
            </div>
            <div>
              <h3 className="text-sm font-bold text-slate-900">Double authentification TOTP</h3>
              <p className="text-xs text-slate-500">
                {enabled
                  ? `Activée — ${status?.recovery_codes_remaining ?? 0} code(s) de secours restant(s).`
                  : 'Actuellement désactivée sur votre compte.'}
              </p>
            </div>
          </div>
          <Badge variant={enabled ? 'success' : 'neutral'}>
            {enabled ? 'Active' : 'Inactive'}
          </Badge>
        </div>

        {!enabled && !setupData && (
          <div className="mt-5 pt-4 border-t border-slate-100">
            <Button onClick={() => setupMutation.mutate()} isLoading={setupMutation.isPending}>
              <ShieldCheck className="w-4 h-4" />
              Activer la double authentification
            </Button>
          </div>
        )}

        {setupData && (
          <div className="mt-5 pt-5 border-t border-slate-100 space-y-4">
            <div className="text-xs text-slate-600 space-y-1">
              <p className="font-semibold text-slate-800">
                1. Scannez ce QR code avec Google Authenticator ou Authy :
              </p>
              <p>Si vous ne pouvez pas scanner, saisissez manuellement la clé secrète ci-dessous.</p>
            </div>

            <div className="flex flex-col sm:flex-row items-center gap-5 p-4 bg-slate-50 rounded-xl border border-slate-200">
              <img
                src={setupData.qr_code_svg}
                alt="QR code 2FA"
                className="w-44 h-44 bg-white p-2 rounded-lg border border-slate-200"
              />
              <div className="space-y-2 text-xs">
                <span className="text-slate-500 block">Clé manuelle (Base32) :</span>
                <code className="block px-3 py-2 bg-white border border-slate-200 rounded-lg font-mono text-slate-900 break-all">
                  {setupData.secret}
                </code>
              </div>
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault();
                confirmMutation.mutate();
              }}
              className="flex flex-col sm:flex-row items-end gap-3"
            >
              <div className="flex-1 w-full">
                <Input
                  label="2. Saisissez le code à 6 chiffres affiché dans l'application"
                  placeholder="123456"
                  value={confirmCode}
                  onChange={(e) => setConfirmCode(e.target.value)}
                  required
                />
              </div>
              <Button type="submit" isLoading={confirmMutation.isPending}>
                Confirmer l'activation
              </Button>
            </form>
          </div>
        )}

        {recoveryCodes && recoveryCodes.length > 0 && (
          <div className="mt-5 p-4 bg-amber-50 border border-amber-200 rounded-xl space-y-3">
            <div className="flex items-center justify-between gap-2">
              <div className="flex items-center gap-2 text-amber-900 text-xs font-bold">
                <KeyRound className="w-4 h-4" />
                <span>Codes de secours (à conserver en lieu sûr — affichés une seule fois)</span>
              </div>
              <Button variant="outline" size="sm" onClick={copyRecoveryCodes}>
                <Copy className="w-3.5 h-3.5" />
                Copier
              </Button>
            </div>
            <div className="grid grid-cols-2 sm:grid-cols-4 gap-2">
              {recoveryCodes.map((c) => (
                <code
                  key={c}
                  className="px-2.5 py-1.5 bg-white border border-amber-200 rounded text-xs font-mono text-center text-slate-900"
                >
                  {c}
                </code>
              ))}
            </div>
          </div>
        )}

        {enabled && (
          <div className="mt-5 pt-5 border-t border-slate-100 space-y-3">
            <Input
              label="Mot de passe actuel (requis pour désactiver ou régénérer les codes)"
              type="password"
              placeholder="••••••••"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
            />
            <div className="flex flex-wrap gap-2">
              <Button
                variant="outline"
                size="sm"
                onClick={() => regenMutation.mutate()}
                isLoading={regenMutation.isPending}
                disabled={!password}
              >
                <RefreshCw className="w-3.5 h-3.5" />
                Régénérer les codes de secours
              </Button>
              <Button
                variant="danger"
                size="sm"
                onClick={() => disableMutation.mutate()}
                isLoading={disableMutation.isPending}
                disabled={!password}
              >
                <ShieldOff className="w-3.5 h-3.5" />
                Désactiver la 2FA
              </Button>
            </div>
          </div>
        )}
      </Card>

      {/* Changement de mot de passe personnel */}
      <Card
        title="Changer mon mot de passe"
        subtitle="Utilisez un mot de passe unique d'au moins 8 caractères pour sécuriser votre compte."
      >
        <form
          onSubmit={(e) => {
            e.preventDefault();
            changePasswordMutation.mutate();
          }}
          className="space-y-4 max-w-md"
        >
          <Input
            label="Mot de passe actuel"
            type="password"
            autoComplete="current-password"
            required
            value={currentPassword}
            onChange={(e) => setCurrentPassword(e.target.value)}
          />
          <Input
            label="Nouveau mot de passe (min. 8 caractères)"
            type="password"
            autoComplete="new-password"
            required
            minLength={8}
            value={newPassword}
            onChange={(e) => setNewPassword(e.target.value)}
          />
          <Input
            label="Confirmer le nouveau mot de passe"
            type="password"
            autoComplete="new-password"
            required
            minLength={8}
            value={confirmNewPassword}
            onChange={(e) => setConfirmNewPassword(e.target.value)}
          />
          <div className="pt-1">
            <Button
              type="submit"
              variant="primary"
              size="sm"
              isLoading={changePasswordMutation.isPending}
              disabled={!currentPassword || newPassword.length < 8 || newPassword !== confirmNewPassword}
            >
              <KeyRound className="w-3.5 h-3.5" />
              Mettre à jour le mot de passe
            </Button>
          </div>
        </form>
      </Card>

      <PushNotificationToggle />
    </div>
  );
};
