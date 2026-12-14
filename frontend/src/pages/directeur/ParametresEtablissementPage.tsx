import React, { useState, useEffect } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { directeurService } from '../../services/directeurService';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Input } from '../../components/ui/Input';
import { Badge } from '../../components/ui/Badge';
import { useToast } from '../../components/ui/Toast';
import { Settings, Bell, Clock, Mail, MessageSquare, ShieldCheck } from 'lucide-react';

export const ParametresEtablissementPage: React.FC = () => {
  const [seuilAbsences, setSeuilAbsences] = useState<number>(3);
  const [delaiRelance, setDelaiRelance] = useState<number>(7);
  const [canalEmail, setCanalEmail] = useState<boolean>(true);
  const [canalSms, setCanalSms] = useState<boolean>(true);
  const [isSaving, setIsSaving] = useState<boolean>(false);

  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const { data, isLoading } = useQuery({
    queryKey: ['parametres-etablissement'],
    queryFn: () => directeurService.getParametresEtablissement(),
  });

  useEffect(() => {
    if (data) {
      if (data.seuil_absences_notification !== undefined) {
        setSeuilAbsences(Number(data.seuil_absences_notification));
      }
      if (data.delai_relances_jours !== undefined) {
        setDelaiRelance(Number(data.delai_relances_jours));
      }
      if (Array.isArray(data.canaux_notification_actifs)) {
        setCanalEmail(data.canaux_notification_actifs.includes('mail'));
        setCanalSms(data.canaux_notification_actifs.includes('sms'));
      }
    }
  }, [data]);

  const handleSave = async () => {
    setIsSaving(true);
    try {
      const canaux: string[] = ['database'];
      if (canalEmail) canaux.push('mail');
      if (canalSms) canaux.push('sms');

      await directeurService.updateParametresEtablissement({
        seuil_absences_notification: seuilAbsences,
        delai_relances_jours: delaiRelance,
        canaux_notification_actifs: canaux,
      });
      success('Paramètres de l\'établissement mis à jour.');
      queryClient.invalidateQueries({ queryKey: ['parametres-etablissement'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la mise à jour des paramètres.');
    } finally {
      setIsSaving(false);
    }
  };

  return (
    <div className="space-y-6">
      <div>
        <h2 className="text-xl font-bold text-slate-900 tracking-tight">Paramètres de l'Établissement</h2>
        <p className="text-xs text-slate-500 mt-1">
          Configuration des seuils d'absentéisme, délais de relance de paiement et canaux d'alerte.
        </p>
      </div>

      <div className="max-w-2xl space-y-6">
        <Card title="Alertes d'Assiduité & Absentéisme">
          <div className="space-y-4">
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">
                Seuil d'absences non justifiées déclenchant une alerte parent
              </label>
              <div className="flex items-center gap-3">
                <input
                  type="number"
                  min={1}
                  max={20}
                  value={seuilAbsences}
                  onChange={(e) => setSeuilAbsences(Number(e.target.value) || 1)}
                  className="w-24 px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                />
                <span className="text-xs text-slate-500">absences dans la période</span>
              </div>
              <p className="text-[11px] text-slate-400 mt-1">
                Dès que ce nombre d'absences injustifiées est atteint, une notification prioritaire est transmise aux tuteurs légaux.
              </p>
            </div>
          </div>
        </Card>

        <Card title="Relances Financières Automatiques">
          <div className="space-y-4">
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">
                Délai de grâce avant relance d'échéance dépassée
              </label>
              <div className="flex items-center gap-3">
                <input
                  type="number"
                  min={1}
                  max={30}
                  value={delaiRelance}
                  onChange={(e) => setDelaiRelance(Number(e.target.value) || 1)}
                  className="w-24 px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                />
                <span className="text-xs text-slate-500">jours après la date limite</span>
              </div>
            </div>
          </div>
        </Card>

        <Card title="Canaux de Notification">
          <div className="space-y-3">
            <div className="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200">
              <div className="flex items-center gap-3">
                <Mail className="w-5 h-5 text-blue-600" />
                <div>
                  <span className="text-xs font-semibold text-slate-800 block">Notifications par E-mail</span>
                  <span className="text-[11px] text-slate-500">Envoi des bulletins et relevés de paiement</span>
                </div>
              </div>
              <input
                type="checkbox"
                checked={canalEmail}
                onChange={(e) => setCanalEmail(e.target.checked)}
                className="w-4 h-4 rounded text-primary-600"
              />
            </div>

            <div className="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200">
              <div className="flex items-center gap-3">
                <MessageSquare className="w-5 h-5 text-emerald-600" />
                <div>
                  <span className="text-xs font-semibold text-slate-800 block">Notifications par SMS</span>
                  <span className="text-[11px] text-slate-500">Alertes urgentes d'absence et relances d'impayés</span>
                </div>
              </div>
              <input
                type="checkbox"
                checked={canalSms}
                onChange={(e) => setCanalSms(e.target.checked)}
                className="w-4 h-4 rounded text-primary-600"
              />
            </div>
          </div>
        </Card>

        <div className="flex justify-end pt-2">
          <Button variant="primary" size="md" onClick={handleSave} isLoading={isSaving}>
            Enregistrer les modifications
          </Button>
        </div>
      </div>
    </div>
  );
};
