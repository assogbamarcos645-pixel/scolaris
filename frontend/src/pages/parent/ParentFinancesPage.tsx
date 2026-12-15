import React, { useState, useEffect } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { Modal } from '../../components/ui/Modal';
import { Input } from '../../components/ui/Input';
import {
  parentService,
  ParentDashboardData,
  SituationFinanciereEleve,
} from '../../services/parentService';
import { EnfantSelector } from '../../components/parent/EnfantSelector';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Spinner } from '../../components/ui/Spinner';
import { ErrorState } from '../../components/ui/ErrorState';
import { EmptyState } from '../../components/ui/EmptyState';
import { formatFCFA } from '../../utils/formatters';
import { downloadBlob } from '../../utils/download';
import { useToast } from '../../components/ui/Toast';
import {
  CreditCard,
  Download,
  CheckCircle,
  Clock,
  AlertTriangle,
  Receipt,
} from 'lucide-react';

export const ParentFinancesPage: React.FC = () => {
  const { data: dashboardData, isLoading: isDashboardLoading } = useQuery<ParentDashboardData>({
    queryKey: ['dashboard-parent'],
    queryFn: () => parentService.getDashboard(),
  });

  const [selectedEnfantId, setSelectedEnfantId] = useState<number | null>(null);
  const [downloadingRecuId, setDownloadingRecuId] = useState<number | null>(null);
  const [momoOpen, setMomoOpen] = useState(false);
  const [momoOperateur, setMomoOperateur] = useState<'mtn_momo' | 'moov_money' | 'celtiis_cash'>('mtn_momo');
  const [momoTelephone, setMomoTelephone] = useState('+229 01 ');
  const [momoMontant, setMomoMontant] = useState('');
  const [momoLoading, setMomoLoading] = useState(false);
  const [momoTx, setMomoTx] = useState<any | null>(null);
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const enfants = dashboardData?.enfants || [];

  useEffect(() => {
    if (enfants.length > 0 && selectedEnfantId === null) {
      setSelectedEnfantId(enfants[0].eleve_id);
    }
  }, [enfants, selectedEnfantId]);

  const currentEnfant = enfants.find((e) => e.eleve_id === selectedEnfantId) || enfants[0];

  // Situation financière de l'élève
  const {
    data: situation,
    isLoading: isSituationLoading,
    isError,
    error,
    refetch,
  } = useQuery<SituationFinanciereEleve>({
    queryKey: ['situation-financiere-enfant', selectedEnfantId],
    queryFn: () => parentService.getSituationFinanciereEleve(Number(selectedEnfantId)),
    enabled: Boolean(selectedEnfantId),
  });

  const handleDownloadRecu = async (paiementId: number, numeroRecu: string) => {
    setDownloadingRecuId(paiementId);
    try {
      const response = await parentService.telechargerRecuPaiementPdf(paiementId);
      downloadBlob(response, `recu-${numeroRecu}.pdf`);
    } catch (err: any) {
      toastError(err.message || 'Impossible de télécharger le reçu.');
    } finally {
      setDownloadingRecuId(null);
    }
  };

  if (isDashboardLoading) {
    return (
      <div className="flex justify-center items-center py-24">
        <Spinner size="lg" />
      </div>
    );
  }

  const totaux = situation?.totaux;
  const tranches = situation?.tranches || [];
  const paiements = situation?.paiements || [];

  return (
    <div className="space-y-6">
      {/* En-tête */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Frais de Scolarité &amp; Paiements</h2>
          <p className="text-xs text-slate-500 mt-1">
            Consultez les échéances de paiement, réglez par Mobile Money et téléchargez vos reçus officiels.
          </p>
        </div>
        {selectedEnfantId && (totaux?.total_solde ?? 0) > 0 && (
          <Button
            size="sm"
            onClick={() => {
              setMomoTx(null);
              setMomoMontant(String(totaux?.total_solde || 25000));
              setMomoOpen(true);
            }}
            className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
          >
            <CreditCard className="w-4 h-4" />
            Payer par Mobile Money
          </Button>
        )}
      </div>

      {/* Sélecteur d'enfant */}
      <EnfantSelector
        enfants={enfants}
        selectedEnfantId={selectedEnfantId}
        onSelectEnfant={(id) => setSelectedEnfantId(id)}
      />

      {/* Cartes totaux financiers */}
      {totaux && (
        <div className="grid grid-cols-1 sm:grid-cols-3 gap-5">
          <div className="p-5 bg-white border border-slate-200/80 rounded-xl shadow-sm">
            <p className="text-xs text-slate-500 font-semibold uppercase tracking-wider">Total Facturé</p>
            <p className="text-2xl font-black text-slate-900 mt-1">{formatFCFA(totaux.total_du)}</p>
            <p className="text-xs text-slate-400 mt-0.5">Pour l'année scolaire</p>
          </div>

          <div className="p-5 bg-white border border-slate-200/80 rounded-xl shadow-sm">
            <p className="text-xs text-slate-500 font-semibold uppercase tracking-wider">Montant Réglé</p>
            <p className="text-2xl font-black text-emerald-700 mt-1">{formatFCFA(totaux.total_paye)}</p>
            <p className="text-xs text-slate-400 mt-0.5">Encaissements validés</p>
          </div>

          <div className="p-5 bg-white border border-slate-200/80 rounded-xl shadow-sm">
            <p className="text-xs text-slate-500 font-semibold uppercase tracking-wider">Reste à Payer</p>
            <p className={`text-2xl font-black mt-1 ${totaux.total_solde > 0 ? 'text-rose-600' : 'text-emerald-700'}`}>
              {formatFCFA(totaux.total_solde)}
            </p>
            <div className="mt-1">
              <Badge variant={totaux.statut === 'a_jour' ? 'success' : 'danger'}>
                {totaux.statut === 'a_jour' ? 'Compte à jour' : 'Solde restant'}
              </Badge>
            </div>
          </div>
        </div>
      )}

      {/* Échéancier des tranches */}
      <Card
        title="Échéancier des Tranches"
        subtitle="Détail des échéances de scolarité et de leur état de règlement."
      >
        {isSituationLoading ? (
          <div className="flex justify-center py-10">
            <Spinner />
          </div>
        ) : isError ? (
          <ErrorState
            title="Erreur de chargement"
            message={(error as any)?.message || 'Impossible de récupérer l\'échéancier.'}
            onRetry={() => refetch()}
          />
        ) : tranches.length === 0 ? (
          <div className="py-6 text-center text-xs text-slate-500">
            Aucun échéancier configuré pour cette classe.
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead className="bg-slate-50 border-b border-slate-200/80 text-slate-600 font-semibold uppercase tracking-wider">
                <tr>
                  <th className="px-4 py-3">Tranche</th>
                  <th className="px-4 py-3">Date Limite</th>
                  <th className="px-4 py-3 text-right">Montant Attendu</th>
                  <th className="px-4 py-3 text-right">Montant Réglé</th>
                  <th className="px-4 py-3 text-right">Reste à Payer</th>
                  <th className="px-4 py-3 text-center">Statut</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {tranches.map((t) => (
                  <tr key={t.id} className="hover:bg-slate-50/70 transition-colors">
                    <td className="px-4 py-3 font-semibold text-slate-900">{t.nom}</td>
                    <td className="px-4 py-3 text-slate-600">{t.date_limite}</td>
                    <td className="px-4 py-3 text-right font-mono font-medium text-slate-700">
                      {formatFCFA(t.montant_attendu)}
                    </td>
                    <td className="px-4 py-3 text-right font-mono font-bold text-emerald-700">
                      {formatFCFA(t.montant_paye)}
                    </td>
                    <td className="px-4 py-3 text-right font-mono font-bold text-slate-900">
                      {formatFCFA(t.solde)}
                    </td>
                    <td className="px-4 py-3 text-center">
                      <Badge
                        variant={
                          t.statut === 'payee'
                            ? 'success'
                            : t.statut === 'partielle'
                            ? 'warning'
                            : 'danger'
                        }
                      >
                        {t.statut === 'payee' ? 'Réglée' : t.statut === 'partielle' ? 'Partielle' : 'En attente'}
                      </Badge>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>

      {/* Historique des paiements & Reçus PDF */}
      <Card
        title="Historique des Règlements & Reçus PDF"
        subtitle="Téléchargez les reçus officiels délivrés par l'établissement pour vos paiements."
      >
        {isSituationLoading ? (
          <div className="flex justify-center py-10">
            <Spinner />
          </div>
        ) : paiements.length === 0 ? (
          <div className="py-6 text-center text-xs text-slate-500">
            Aucun paiement enregistré pour le moment.
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead className="bg-slate-50 border-b border-slate-200/80 text-slate-600 font-semibold uppercase tracking-wider">
                <tr>
                  <th className="px-4 py-3">N° Reçu</th>
                  <th className="px-4 py-3">Date</th>
                  <th className="px-4 py-3">Mode de Paiement</th>
                  <th className="px-4 py-3">Référence</th>
                  <th className="px-4 py-3 text-right">Montant</th>
                  <th className="px-4 py-3 text-center">Reçu PDF</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {paiements.map((p) => (
                  <tr key={p.id} className="hover:bg-slate-50/70 transition-colors">
                    <td className="px-4 py-3 font-mono font-bold text-slate-900">{p.numero_recu}</td>
                    <td className="px-4 py-3 text-slate-600">{p.date_paiement}</td>
                    <td className="px-4 py-3 capitalize text-slate-700">{p.mode_paiement}</td>
                    <td className="px-4 py-3 font-mono text-slate-500">{p.reference_paiement || '—'}</td>
                    <td className="px-4 py-3 text-right font-mono font-black text-emerald-700">
                      {formatFCFA(p.montant)}
                    </td>
                    <td className="px-4 py-3 text-center">
                      <Button
                        variant="outline"
                        size="sm"
                        onClick={() => handleDownloadRecu(p.id, p.numero_recu)}
                        isLoading={downloadingRecuId === p.id}
                        className="text-xs"
                      >
                        <Download className="w-3 h-3" />
                        Reçu PDF
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>

      {/* Modal Paiement Mobile Money (MTN MoMo / Moov Money / Celtiis Cash) */}
      <Modal
        isOpen={momoOpen}
        onClose={() => setMomoOpen(false)}
        title="Paiement Mobile Money (FCFA)"
      >
        {!momoTx ? (
          <form
            onSubmit={async (e) => {
              e.preventDefault();
              if (!selectedEnfantId) return;
              setMomoLoading(true);
              try {
                const res = await api.post('/parent/paiements/mobile-money/initier', {
                  eleve_id: selectedEnfantId,
                  montant_fcfa: Number(momoMontant),
                  operateur: momoOperateur,
                  telephone: momoTelephone.trim(),
                });
                setMomoTx(res.data?.data);
                success(res.data?.message || 'Transaction Mobile Money initiée.');
              } catch (err: any) {
                toastError(err?.message || 'Impossible d\'initier le paiement.');
              } finally {
                setMomoLoading(false);
              }
            }}
            className="space-y-4"
          >
            <div>
              <label className="block text-xs font-semibold mb-1.5">Opérateur Mobile Money *</label>
              <div className="grid grid-cols-3 gap-2">
                {[
                  { id: 'mtn_momo', label: 'MTN MoMo' },
                  { id: 'moov_money', label: 'Moov Money' },
                  { id: 'celtiis_cash', label: 'Celtiis Cash' },
                ].map((op) => (
                  <button
                    key={op.id}
                    type="button"
                    onClick={() => setMomoOperateur(op.id as any)}
                    className={`py-2.5 px-2 rounded-xl text-xs font-bold border transition-colors ${
                      momoOperateur === op.id
                        ? 'bg-[#2329A8] text-white border-[#2329A8]'
                        : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#181b2e] dark:text-[#eef1fb] border-[#e5d8d0] dark:border-[#252d5c]'
                    }`}
                  >
                    {op.label}
                  </button>
                ))}
              </div>
            </div>

            <Input
              label="Numéro Mobile Money (Bénin) *"
              placeholder="+229 01 97 XX XX XX"
              value={momoTelephone}
              onChange={(e) => setMomoTelephone(e.target.value)}
              required
            />

            <Input
              label="Montant à régler (FCFA) *"
              type="number"
              min={500}
              max={5000000}
              step={100}
              value={momoMontant}
              onChange={(e) => setMomoMontant(e.target.value)}
              required
            />

            <div className="flex justify-end gap-2 pt-2">
              <Button type="button" variant="outline" onClick={() => setMomoOpen(false)}>
                Annuler
              </Button>
              <Button type="submit" isLoading={momoLoading}>
                Envoyer la demande de paiement
              </Button>
            </div>
          </form>
        ) : (
          <div className="space-y-4 text-xs">
            <div className="p-4 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] border border-[#e5d8d0] dark:border-[#252d5c] space-y-1.5">
              <div className="flex items-center justify-between">
                <span className="font-semibold text-[#5a607a]">Référence :</span>
                <span className="font-mono font-bold text-[#2329A8] dark:text-[#8aa4ff]">{momoTx.reference}</span>
              </div>
              <div className="flex items-center justify-between">
                <span className="font-semibold text-[#5a607a]">Opérateur :</span>
                <span className="font-semibold">{momoTx.operateur_libelle} ({momoTx.telephone})</span>
              </div>
              <div className="flex items-center justify-between">
                <span className="font-semibold text-[#5a607a]">Montant :</span>
                <span className="font-bold text-[#181b2e] dark:text-white">{formatFCFA(momoTx.montant_fcfa)}</span>
              </div>
              <div className="flex items-center justify-between">
                <span className="font-semibold text-[#5a607a]">Statut :</span>
                <Badge variant={momoTx.statut === 'reussie' ? 'success' : 'warning'}>
                  {momoTx.statut === 'reussie' ? 'Confirmé' : 'En attente de validation téléphone'}
                </Badge>
              </div>
            </div>

            {momoTx.checkout_url && momoTx.statut === 'en_attente' && (
              <a
                href={momoTx.checkout_url}
                target="_blank"
                rel="noopener noreferrer"
                className="block w-full text-center py-2.5 px-4 rounded-lg bg-[#2329A8] hover:bg-[#1a1f82] text-white font-semibold"
              >
                Ouvrir la page de paiement SasPay
              </a>
            )}

            {momoTx.statut === 'en_attente' && momoTx.provider === 'saspay' && (
              <Button
                variant="primary"
                className="w-full"
                isLoading={momoLoading}
                onClick={async () => {
                  setMomoLoading(true);
                  try {
                    const res = await api.get(`/parent/paiements/mobile-money/${momoTx.reference}`);
                    const updated = res.data?.data;
                    setMomoTx(updated);
                    if (updated?.statut === 'reussie') {
                      success('Paiement SasPay confirmé ! Votre reçu PDF est prêt.');
                      queryClient.invalidateQueries({ queryKey: ['situation-financiere-enfant'] });
                      queryClient.invalidateQueries({ queryKey: ['dashboard-parent'] });
                    } else if (updated?.statut === 'echouee' || updated?.statut === 'annulee') {
                      toastError('Le paiement SasPay n\'a pas abouti.');
                    } else {
                      success('Toujours en attente de validation sur votre téléphone.');
                    }
                  } catch (err: any) {
                    toastError(err?.message || 'Impossible de vérifier le statut SasPay.');
                  } finally {
                    setMomoLoading(false);
                  }
                }}
              >
                Vérifier le statut du paiement (SasPay)
              </Button>
            )}

            {momoTx.statut === 'en_attente' && momoTx.provider === 'sandbox' && (
              <Button
                className="w-full bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
                isLoading={momoLoading}
                onClick={async () => {
                  setMomoLoading(true);
                  try {
                    const res = await api.post(`/parent/paiements/mobile-money/${momoTx.reference}/simuler-confirmation`);
                    setMomoTx(res.data?.data);
                    success(res.data?.message || 'Paiement confirmé !');
                    queryClient.invalidateQueries({ queryKey: ['situation-financiere-enfant'] });
                    queryClient.invalidateQueries({ queryKey: ['dashboard-parent'] });
                  } catch (err: any) {
                    toastError(err?.message || 'Erreur lors de la confirmation.');
                  } finally {
                    setMomoLoading(false);
                  }
                }}
              >
                Simuler la validation sur le téléphone (Mode Démo)
              </Button>
            )}

            {momoTx.statut === 'reussie' && momoTx.paiement_id && (
              <Button
                className="w-full"
                onClick={() => handleDownloadRecu(momoTx.paiement_id, momoTx.reference)}
              >
                <Download className="w-4 h-4" />
                Télécharger mon reçu PDF officiel
              </Button>
            )}

            <div className="flex justify-end">
              <Button variant="outline" size="sm" onClick={() => setMomoOpen(false)}>
                Fermer
              </Button>
            </div>
          </div>
        )}
      </Modal>
    </div>
  );
};
