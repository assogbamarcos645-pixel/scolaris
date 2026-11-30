import React, { useState, useEffect } from 'react';
import { useQuery } from '@tanstack/react-query';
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
  const { error: toastError } = useToast();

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
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Frais de Scolarité & Paiements</h2>
          <p className="text-xs text-slate-500 mt-1">
            Consultez les échéances de paiement, le reste à payer et téléchargez vos reçus officiels.
          </p>
        </div>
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
    </div>
  );
};
