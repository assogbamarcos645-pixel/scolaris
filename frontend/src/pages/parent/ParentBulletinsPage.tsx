import React, { useState, useEffect } from 'react';
import { useQuery } from '@tanstack/react-query';
import { parentService, ParentDashboardData, BulletinItem } from '../../services/parentService';
import { EnfantSelector } from '../../components/parent/EnfantSelector';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Spinner } from '../../components/ui/Spinner';
import { ErrorState } from '../../components/ui/ErrorState';
import { EmptyState } from '../../components/ui/EmptyState';
import { downloadBlob } from '../../utils/download';
import { useToast } from '../../components/ui/Toast';
import { FileText, Download, Award, CheckCircle } from 'lucide-react';

export const ParentBulletinsPage: React.FC = () => {
  const { data: dashboardData, isLoading: isDashboardLoading } = useQuery<ParentDashboardData>({
    queryKey: ['dashboard-parent'],
    queryFn: () => parentService.getDashboard(),
  });

  const [selectedEnfantId, setSelectedEnfantId] = useState<number | null>(null);
  const [downloadingId, setDownloadingId] = useState<number | null>(null);
  const { error: toastError } = useToast();

  const enfants = dashboardData?.enfants || [];

  useEffect(() => {
    if (enfants.length > 0 && selectedEnfantId === null) {
      setSelectedEnfantId(enfants[0].eleve_id);
    }
  }, [enfants, selectedEnfantId]);

  const currentEnfant = enfants.find((e) => e.eleve_id === selectedEnfantId) || enfants[0];

  // Bulletins publiés de l'enfant
  const {
    data: bulletins = [],
    isLoading: isBulletinsLoading,
    isError,
    error,
    refetch,
  } = useQuery<BulletinItem[]>({
    queryKey: ['bulletins-enfant', selectedEnfantId],
    queryFn: () => parentService.getBulletinsEleve(Number(selectedEnfantId)),
    enabled: Boolean(selectedEnfantId),
  });

  const handleDownload = async (bulletinId: number, periodeLibelle: string) => {
    setDownloadingId(bulletinId);
    try {
      const response = await parentService.telechargerBulletinPdf(bulletinId);
      downloadBlob(
        response,
        `bulletin-${currentEnfant?.matricule || 'eleve'}-${periodeLibelle.replace(/\s+/g, '_')}.pdf`
      );
    } catch (err: any) {
      toastError(err.message || 'Impossible de télécharger le bulletin.');
    } finally {
      setDownloadingId(null);
    }
  };

  if (isDashboardLoading) {
    return (
      <div className="flex justify-center items-center py-24">
        <Spinner size="lg" />
      </div>
    );
  }

  return (
    <div className="space-y-6">
      {/* En-tête */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Bulletins Scolaires Officiels</h2>
          <p className="text-xs text-slate-500 mt-1">
            Consultez et téléchargez les relevés de notes et bulletins publiés pour vos enfants.
          </p>
        </div>
      </div>

      {/* Sélecteur d'enfant */}
      <EnfantSelector
        enfants={enfants}
        selectedEnfantId={selectedEnfantId}
        onSelectEnfant={(id) => setSelectedEnfantId(id)}
      />

      {/* Liste des bulletins */}
      {isBulletinsLoading ? (
        <div className="flex justify-center py-16">
          <Spinner size="lg" />
        </div>
      ) : isError ? (
        <ErrorState
          title="Erreur lors du chargement des bulletins"
          message={(error as any)?.message || 'Impossible de récupérer la liste des bulletins.'}
          onRetry={() => refetch()}
        />
      ) : bulletins.length === 0 ? (
        <EmptyState
          title="Aucun bulletin publié"
          description={`Aucun bulletin périodique ou annuel n'a encore été publié par l'établissement pour ${currentEnfant?.prenoms || 'cet enfant'}.`}
        />
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          {bulletins.map((b) => {
            const estAnnuel = Boolean((b as any).est_annuel || b.type === 'annuel');
            const periodeLibelle =
              b.periode?.libelle || (estAnnuel ? 'Bilan Annuel' : `Période #${b.periode_id ?? b.id}`);
            const snap: any = b.snapshot || {};
            const moyenne =
              snap.moyenne_generale ?? snap.moyenne_annuelle ?? (b as any).moyenne_generale;
            const rang = snap.rang ?? snap.rang_annuel ?? (b as any).rang;

            return (
              <div
                key={b.id}
                className="bg-white border border-slate-200/80 rounded-xl p-5 shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow"
              >
                <div>
                  <div className="flex items-start justify-between gap-2 mb-3">
                    <div className="flex items-center gap-2">
                      <div className="w-10 h-10 rounded-lg bg-primary-50 text-primary-700 flex items-center justify-center font-bold">
                        <FileText className="w-5 h-5" />
                      </div>
                      <div>
                        <h3 className="text-sm font-bold text-slate-900">{periodeLibelle}</h3>
                        <p className="text-xs text-slate-500">
                          {estAnnuel ? 'Synthèse annuelle' : 'Bulletin périodique'}
                        </p>
                      </div>
                    </div>
                    <Badge variant="success">Publié</Badge>
                  </div>

                  <div className="bg-slate-50 rounded-lg p-3 text-xs text-slate-600 space-y-1.5 my-3 border border-slate-100">
                    <div className="flex justify-between items-center">
                      <span>Moyenne générale :</span>
                      <span className={`font-bold text-sm ${
                        (Number(moyenne) || 0) >= 10 ? 'text-emerald-700' : 'text-rose-600'
                      }`}>
                        {moyenne !== undefined && moyenne !== null ? `${Number(moyenne).toFixed(2)} / 20` : '—'}
                      </span>
                    </div>
                    {rang && (
                      <div className="flex justify-between">
                        <span>Rang de classe :</span>
                        <span className="font-semibold text-slate-800">
                          {rang}e {snap.effectif ? `sur ${snap.effectif}` : ''}
                        </span>
                      </div>
                    )}
                    {snap.decision && (
                      <div className="flex justify-between">
                        <span>Appréciation :</span>
                        <span className="text-slate-700 italic">« {snap.decision} »</span>
                      </div>
                    )}
                    {b.publie_le && (
                      <div className="flex justify-between text-[11px] text-slate-400 pt-1 border-t border-slate-200/60">
                        <span>Publié le :</span>
                        <span>{b.publie_le.split('T')[0]}</span>
                      </div>
                    )}
                  </div>
                </div>

                <Button
                  variant="primary"
                  size="sm"
                  onClick={() => handleDownload(b.id, periodeLibelle)}
                  isLoading={downloadingId === b.id}
                  className="w-full mt-2"
                >
                  <Download className="w-3.5 h-3.5" />
                  Télécharger le Bulletin (PDF)
                </Button>
              </div>
            );
          })}
        </div>
      )}
    </div>
  );
};
