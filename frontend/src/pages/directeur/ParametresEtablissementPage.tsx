import React, { useState, useEffect, useRef } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { directeurService } from '../../services/directeurService';
import { SauvegardesExportCard } from '../../components/directeur/SauvegardesExportCard';
import { api } from '../../lib/api';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Spinner } from '../../components/ui/Spinner';
import { ErrorState } from '../../components/ui/ErrorState';
import { useToast } from '../../components/ui/Toast';
import { Mail, MessageSquare, Upload, Trash2, Shield } from 'lucide-react';

export const ParametresEtablissementPage: React.FC = () => {
  const [seuilAbsences, setSeuilAbsences] = useState<number>(3);
  const [delaiRelance, setDelaiRelance] = useState<number>(7);
  const [canalEmail, setCanalEmail] = useState<boolean>(true);
  const [canalSms, setCanalSms] = useState<boolean>(true);
  const [logoUrl, setLogoUrl] = useState<string | null>(null);
  const [cachetUrl, setCachetUrl] = useState<string | null>(null);
  const [signatureUrl, setSignatureUrl] = useState<string | null>(null);
  const [signataireNom, setSignataireNom] = useState<string>('');
  const [isUploadingLogo, setIsUploadingLogo] = useState<boolean>(false);
  const [isUploadingStamp, setIsUploadingStamp] = useState<boolean>(false);
  const [isSaving, setIsSaving] = useState<boolean>(false);
  const fileInputRef = useRef<HTMLInputElement | null>(null);
  const cachetInputRef = useRef<HTMLInputElement | null>(null);
  const signatureInputRef = useRef<HTMLInputElement | null>(null);

  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const { data, isLoading, isError, refetch } = useQuery({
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
      if (data.logo_url !== undefined) {
        setLogoUrl(data.logo_url);
      }
      if (data.cachet_url !== undefined) {
        setCachetUrl(data.cachet_url);
      }
      if (data.signature_url !== undefined) {
        setSignatureUrl(data.signature_url);
      }
      if (data.signataire_nom !== undefined && data.signataire_nom !== null) {
        setSignataireNom(data.signataire_nom);
      }
    }
  }, [data]);

  const handleUploadLogo = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;
    if (file.size > 512 * 1024) {
      toastError('Le fichier ne doit pas dépasser 512 Ko.');
      return;
    }
    setIsUploadingLogo(true);
    try {
      const res = await directeurService.uploadLogoEtablissement(file);
      setLogoUrl(res.logo_url || null);
      success('Logo officiel de l\'établissement mis à jour.');
      queryClient.invalidateQueries({ queryKey: ['parametres-etablissement'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors du téléversement du logo.');
    } finally {
      setIsUploadingLogo(false);
      if (fileInputRef.current) fileInputRef.current.value = '';
    }
  };

  const handleDeleteLogo = async () => {
    setIsUploadingLogo(true);
    try {
      await directeurService.deleteLogoEtablissement();
      setLogoUrl(null);
      success('Logo supprimé.');
      queryClient.invalidateQueries({ queryKey: ['parametres-etablissement'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la suppression du logo.');
    } finally {
      setIsUploadingLogo(false);
    }
  };

  const handleUploadAsset = async (kind: 'cachet' | 'signature', e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;
    if (file.size > 512 * 1024) {
      toastError('Le fichier ne doit pas dépasser 512 Ko.');
      return;
    }
    setIsUploadingStamp(true);
    try {
      const formData = new FormData();
      formData.append(kind, file);
      if (kind === 'signature' && signataireNom.trim()) {
        formData.append('signataire_nom', signataireNom.trim());
      }
      const res = await api.post(`/etablissement/${kind}`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      if (kind === 'cachet') setCachetUrl(res.data?.data?.cachet_url || null);
      else setSignatureUrl(res.data?.data?.signature_url || null);
      success(res.data?.message || 'Image enregistrée.');
      queryClient.invalidateQueries({ queryKey: ['parametres-etablissement'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors du téléversement.');
    } finally {
      setIsUploadingStamp(false);
      e.target.value = '';
    }
  };

  const handleDeleteAsset = async (kind: 'cachet' | 'signature') => {
    setIsUploadingStamp(true);
    try {
      await api.delete(`/etablissement/${kind}`);
      if (kind === 'cachet') setCachetUrl(null);
      else setSignatureUrl(null);
      success(kind === 'cachet' ? 'Cachet supprimé.' : 'Signature supprimée.');
      queryClient.invalidateQueries({ queryKey: ['parametres-etablissement'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la suppression.');
    } finally {
      setIsUploadingStamp(false);
    }
  };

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

  if (isLoading) {
    return (
      <div className="flex justify-center py-24">
        <Spinner size="lg" label="Chargement des paramètres de l'établissement..." />
      </div>
    );
  }

  if (isError) {
    return (
      <ErrorState
        message="Impossible de charger les paramètres de l'établissement."
        onRetry={() => refetch()}
      />
    );
  }

  return (
    <div className="space-y-6">
      <div>
        <h2 className="font-display text-xl font-bold text-[#2329A8] tracking-tight">
          Paramètres de l&apos;Établissement
        </h2>
        <p className="text-xs text-[#5a607a] mt-1">
          Configuration du logo officiel, des seuils d&apos;absentéisme, délais de relance et canaux d&apos;alerte.
        </p>
      </div>

      <div className="max-w-2xl space-y-6">
        <Card
          title="Logo / Insigne Officiel de l'Établissement"
          subtitle="Affiché automatiquement sur tous les documents imprimés : bulletins, certificats, attestations, cartes scolaires, reçus et rapports."
        >
          <div className="flex flex-col sm:flex-row items-start sm:items-center gap-5">
            <div className="w-20 h-20 rounded-xl border border-[#e5d8d0] bg-[#faf6f3] flex items-center justify-center overflow-hidden flex-shrink-0">
              {logoUrl ? (
                <img src={logoUrl} alt="Logo de l'établissement" className="w-full h-full object-contain p-1.5" />
              ) : (
                <Shield className="w-8 h-8 text-slate-300" />
              )}
            </div>
            <div className="space-y-2.5 flex-1">
              <p className="text-xs text-slate-600 leading-relaxed">
                Importez l'écusson ou le logo de votre collège (PNG, JPG, WEBP ou SVG, 512 Ko max). Fond transparent recommandé.
              </p>
              <div className="flex flex-wrap items-center gap-2">
                <input
                  ref={fileInputRef}
                  type="file"
                  accept="image/png,image/jpeg,image/webp,image/svg+xml"
                  onChange={handleUploadLogo}
                  className="hidden"
                />
                <Button
                  type="button"
                  variant="primary"
                  size="sm"
                  isLoading={isUploadingLogo}
                  onClick={() => fileInputRef.current?.click()}
                >
                  <Upload className="w-3.5 h-3.5" />
                  {logoUrl ? 'Remplacer le logo' : 'Importer un logo'}
                </Button>
                {logoUrl && (
                  <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={isUploadingLogo}
                    onClick={handleDeleteLogo}
                  >
                    <Trash2 className="w-3.5 h-3.5 text-red-600" />
                    Supprimer
                  </Button>
                )}
              </div>
            </div>
          </div>
        </Card>

        <Card
          title="Cachet officiel & Signature numérisée (PDF)"
          subtitle="Apposés automatiquement sur les bulletins de notes et documents officiels."
        >
          <div className="space-y-4">
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">
                Nom du Chef d&apos;Établissement signataire
              </label>
              <input
                type="text"
                value={signataireNom}
                onChange={(e) => setSignataireNom(e.target.value)}
                placeholder="Ex. M. Jean-Paul KOUADIO, Proviseur"
                className="w-full px-3 py-2 text-xs bg-white border border-[#d6c8bf] rounded-lg"
              />
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div className="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
                <p className="text-xs font-bold text-[#2329A8]">Cachet de l&apos;établissement</p>
                <div className="h-16 rounded-lg bg-white border border-slate-200 flex items-center justify-center p-2">
                  {cachetUrl ? (
                    <img src={cachetUrl} alt="Cachet" className="max-h-14 object-contain" />
                  ) : (
                    <span className="text-[11px] text-slate-400">Aucun cachet</span>
                  )}
                </div>
                <div className="flex gap-2">
                  <input
                    ref={cachetInputRef}
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    onChange={(e) => handleUploadAsset('cachet', e)}
                    className="hidden"
                  />
                  <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    isLoading={isUploadingStamp}
                    onClick={() => cachetInputRef.current?.click()}
                  >
                    <Upload className="w-3.5 h-3.5" />
                    {cachetUrl ? 'Remplacer' : 'Importer'}
                  </Button>
                  {cachetUrl && (
                    <Button
                      type="button"
                      size="sm"
                      variant="ghost"
                      onClick={() => handleDeleteAsset('cachet')}
                    >
                      <Trash2 className="w-3.5 h-3.5 text-red-600" />
                    </Button>
                  )}
                </div>
              </div>

              <div className="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
                <p className="text-xs font-bold text-[#2329A8]">Signature numérisée</p>
                <div className="h-16 rounded-lg bg-white border border-slate-200 flex items-center justify-center p-2">
                  {signatureUrl ? (
                    <img src={signatureUrl} alt="Signature" className="max-h-14 object-contain" />
                  ) : (
                    <span className="text-[11px] text-slate-400">Aucune signature</span>
                  )}
                </div>
                <div className="flex gap-2">
                  <input
                    ref={signatureInputRef}
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    onChange={(e) => handleUploadAsset('signature', e)}
                    className="hidden"
                  />
                  <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    isLoading={isUploadingStamp}
                    onClick={() => signatureInputRef.current?.click()}
                  >
                    <Upload className="w-3.5 h-3.5" />
                    {signatureUrl ? 'Remplacer' : 'Importer'}
                  </Button>
                  {signatureUrl && (
                    <Button
                      type="button"
                      size="sm"
                      variant="ghost"
                      onClick={() => handleDeleteAsset('signature')}
                    >
                      <Trash2 className="w-3.5 h-3.5 text-red-600" />
                    </Button>
                  )}
                </div>
              </div>
            </div>
          </div>
        </Card>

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
                  max={50}
                  value={seuilAbsences}
                  onChange={(e) => setSeuilAbsences(Number(e.target.value) || 1)}
                  className="w-24 px-3 py-2 text-sm bg-white border border-[#d6c8bf] rounded-lg"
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
                  max={90}
                  value={delaiRelance}
                  onChange={(e) => setDelaiRelance(Number(e.target.value) || 1)}
                  className="w-24 px-3 py-2 text-sm bg-white border border-[#d6c8bf] rounded-lg"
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

        <SauvegardesExportCard />
      </div>
    </div>
  );
};
