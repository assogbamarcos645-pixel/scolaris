import React, { useState, useEffect } from 'react';
import { useQuery } from '@tanstack/react-query';
import { parentService, ParentDashboardData, EnfantSummary } from '../../services/parentService';
import { EnfantSelector } from '../../components/parent/EnfantSelector';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { ErrorState } from '../../components/ui/ErrorState';
import { EmptyState } from '../../components/ui/EmptyState';
import {
  HeroBanner,
  RadialGauge,
  PriorityActionBar,
  PriorityActionItem,
  DashboardSkeleton,
} from '../../components/dashboard/DashboardWidgets';
import { EmploiDuTempsApercuWidget } from '../../components/dashboard/EmploiDuTempsApercuWidget';
import { formatFCFA, formatDate } from '../../utils/formatters';
import { downloadBlob } from '../../utils/download';
import { useToast } from '../../components/ui/Toast';
import {
  FileText,
  CalendarCheck,
  CreditCard,
  Bell,
  Download,
  Clock,
  ArrowRight,
  ClipboardList,
} from 'lucide-react';
import { Link } from 'react-router-dom';

export const ParentDashboardPage: React.FC = () => {
  const { data, isLoading, isError, error, refetch } = useQuery<ParentDashboardData>({
    queryKey: ['dashboard-parent'],
    queryFn: () => parentService.getDashboard(),
  });

  const [selectedEnfantId, setSelectedEnfantId] = useState<number | null>(null);
  const [isDownloading, setIsDownloading] = useState(false);
  const { error: toastError } = useToast();

  const enfants: EnfantSummary[] = data?.enfants || [];

  useEffect(() => {
    if (enfants.length > 0 && selectedEnfantId === null) {
      setSelectedEnfantId(enfants[0].eleve_id);
    }
  }, [enfants, selectedEnfantId]);

  const currentEnfant = enfants.find((e) => e.eleve_id === selectedEnfantId) || enfants[0];

  const { data: faitsEnfant = [] } = useQuery<any[]>({
    queryKey: ['parent-faits-enfant', currentEnfant?.eleve_id],
    queryFn: () =>
      currentEnfant?.eleve_id
        ? parentService.getFaitsEleve(currentEnfant.eleve_id).catch(() => [])
        : Promise.resolve([]),
    enabled: Boolean(currentEnfant?.eleve_id),
  });

  const handleDownloadBulletin = async (bulletinId: number) => {
    setIsDownloading(true);
    try {
      const response = await parentService.telechargerBulletinPdf(bulletinId);
      downloadBlob(response, `bulletin-${currentEnfant?.matricule || 'eleve'}.pdf`);
    } catch (err: any) {
      toastError(err.message || 'Erreur lors du téléchargement du bulletin.');
    } finally {
      setIsDownloading(false);
    }
  };

  if (isLoading) {
    return <DashboardSkeleton label="Chargement de l'espace famille..." />;
  }

  if (isError) {
    return (
      <ErrorState
        title="Erreur lors du chargement de l'espace parent"
        message={(error as any)?.message || 'Impossible de récupérer les informations de suivi scolaire.'}
        onRetry={() => refetch()}
      />
    );
  }

  if (enfants.length === 0) {
    return (
      <EmptyState
        title="Aucun enfant rattaché"
        description="Votre compte parent n'est actuellement associé à aucun élève inscrit dans cet établissement. Veuillez contacter la direction."
      />
    );
  }

  const bulletin = currentEnfant?.dernier_bulletin;
  const absences = currentEnfant?.absences;
  const finances = currentEnfant?.finances;
  const notifications = currentEnfant?.notifications || [];

  const totalDu = finances?.total_du || 0;
  const totalPaye = finances?.total_paye || 0;
  const soldeRestant = finances?.total_solde ?? Math.max(0, totalDu - totalPaye);
  const pctPaye = totalDu > 0 ? Math.min(100, Math.round((totalPaye / totalDu) * 100)) : 100;

  const priorityItems: PriorityActionItem[] = [];
  if (soldeRestant > 0) {
    priorityItems.push({
      id: 'solde-scolarite',
      label: 'Solde de scolarité à régler',
      detail: `Reste à payer : ${formatFCFA(soldeRestant)}`,
      tone: 'warning',
      to: '/parent/finances',
    });
  }
  if ((absences?.nb_absences_non_justifiees || 0) > 0) {
    priorityItems.push({
      id: 'absences-nj',
      label: 'Absences non justifiées',
      detail: `${absences?.nb_retards || 0} retard(s) sur la période`,
      count: absences?.nb_absences_non_justifiees,
      tone: 'danger',
      to: '/parent/assiduite',
    });
  }
  if (bulletin) {
    priorityItems.push({
      id: 'bulletin-dispo',
      label: `Bulletin disponible (${bulletin.periode})`,
      detail: bulletin.moyenne_generale !== null ? `Moyenne : ${Number(bulletin.moyenne_generale).toFixed(2)} / 20` : 'Document PDF officiel',
      tone: 'success',
      to: '/parent/bulletins',
    });
  }

  return (
    <div className="space-y-6">
      {/* En-tête éditorial Espace Famille */}
      <HeroBanner
        badge={data?.periode_courante?.libelle || 'Suivi Scolaire'}
        title={`Espace Famille — ${data?.parent?.prenoms || ''} ${data?.parent?.nom || ''}`.trim()}
        subtitle={
          <span>
            Année scolaire : <strong className="text-[#181b2e] dark:text-white">{data?.annee_scolaire?.libelle || 'En cours'}</strong>
            {' · '}Suivi scolaire, bulletins officiels, assiduité et scolarité FCFA.
          </span>
        }
        actions={
          <Link to="/parent/notifications">
            <Button variant="outline" size="sm" className="relative">
              <Bell className="w-3.5 h-3.5 text-[#EE9B29]" />
              Notifications
              {(data?.notifications_non_lues || 0) > 0 && (
                <span className="ml-1 px-1.5 py-0.5 text-[10px] font-bold bg-[#FF6624] text-white rounded-full">
                  {data?.notifications_non_lues}
                </span>
              )}
            </Button>
          </Link>
        }
      />

      {/* Sélecteur multi-enfants */}
      <EnfantSelector
        enfants={enfants}
        selectedEnfantId={selectedEnfantId}
        onSelectEnfant={(id) => setSelectedEnfantId(id)}
      />

      {/* Points d'attention de l'enfant sélectionné */}
      <PriorityActionBar title="Suivi rapide de l'enfant" items={priorityItems} />

      {/* 3 Cartes Bento Principaux */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
        {/* 1. Dernier Bulletin Publié */}
        <div className="bg-white border border-[#e5d8d0] hover:border-[#355CF5]/50 rounded-2xl overflow-hidden flex flex-col justify-between transition-colors">
          <div className="h-1 w-full bg-[#355CF5]" />
          <div className="p-5 flex-1 flex flex-col justify-between">
            <div>
              <div className="flex items-center justify-between mb-3">
                <span className="text-[11px] font-semibold text-[#5a607a] uppercase tracking-wider">
                  Dernier Bulletin Publié
                </span>
                <FileText className="w-4 h-4 text-[#355CF5]" />
              </div>

              {bulletin ? (
                <div className="space-y-3">
                  <div className="flex items-center justify-between gap-3">
                    <div>
                      <p className="text-xs font-semibold text-[#2329A8]">{bulletin.periode}</p>
                      <p className="font-display text-2xl font-extrabold text-[#181b2e] mt-0.5">
                        {bulletin.moyenne_generale !== null
                          ? `${Number(bulletin.moyenne_generale).toFixed(2)} / 20`
                          : '—'}
                      </p>
                      {bulletin.rang && (
                        <p className="text-xs text-[#5a607a] mt-0.5">
                          Rang : <strong className="text-[#2329A8]">{bulletin.rang}e</strong>
                          {bulletin.effectif ? ` sur ${bulletin.effectif}` : ''}
                        </p>
                      )}
                    </div>
                    {bulletin.moyenne_generale !== null && (
                      <RadialGauge
                        percentage={(Number(bulletin.moyenne_generale) / 20) * 100}
                        size={68}
                        strokeWidth={6}
                        color={Number(bulletin.moyenne_generale) >= 10 ? '#355CF5' : '#FF6624'}
                        valueText={Number(bulletin.moyenne_generale).toFixed(1)}
                      />
                    )}
                  </div>

                  <Button
                    variant="primary"
                    size="sm"
                    onClick={() => handleDownloadBulletin(bulletin.bulletin_id)}
                    isLoading={isDownloading}
                    className="w-full"
                  >
                    <Download className="w-3.5 h-3.5" />
                    Télécharger le PDF
                  </Button>
                </div>
              ) : (
                <div className="py-5 text-center text-xs text-[#5a607a]">
                  Aucun bulletin officiel n'a encore été publié pour le moment.
                </div>
              )}
            </div>

            <div className="pt-3 border-t border-[#F2E7E1] mt-4">
              <Link
                to="/parent/bulletins"
                className="text-xs font-semibold text-[#355CF5] hover:text-[#2329A8] inline-flex items-center gap-1"
              >
                Tous les bulletins
                <ArrowRight className="w-3 h-3" />
              </Link>
            </div>
          </div>
        </div>

        {/* 2. Assiduité & Retards */}
        <div className="bg-white border border-[#e5d8d0] hover:border-[#EE9B29]/60 rounded-2xl overflow-hidden flex flex-col justify-between transition-colors">
          <div className="h-1 w-full bg-[#EE9B29]" />
          <div className="p-5 flex-1 flex flex-col justify-between">
            <div>
              <div className="flex items-center justify-between mb-3">
                <span className="text-[11px] font-semibold text-[#5a607a] uppercase tracking-wider">
                  Assiduité & Ponctualité
                </span>
                <CalendarCheck className="w-4 h-4 text-[#EE9B29]" />
              </div>

              <div className="grid grid-cols-2 gap-3 mt-2">
                <div className="p-3 rounded-xl bg-[#F2E7E1]/70 border border-[#e5d4cb]">
                  <p className="text-[11px] text-[#5a607a]">Absences</p>
                  <p className="font-display text-2xl font-extrabold text-[#2329A8] mt-0.5">
                    {absences?.nb_absences || 0}
                  </p>
                  <p className="text-[11px] text-[#FF6624] font-semibold mt-0.5">
                    {absences?.nb_absences_non_justifiees || 0} injustifiée(s)
                  </p>
                </div>

                <div className="p-3 rounded-xl bg-[#fff6e5] border border-[#EE9B29]/40">
                  <p className="text-[11px] text-[#5a607a]">Retards</p>
                  <p className="font-display text-2xl font-extrabold text-[#9c6006] mt-0.5">
                    {absences?.nb_retards || 0}
                  </p>
                  <p className="text-[11px] text-[#5a607a] mt-0.5">
                    {absences?.total_heures_minutes_retard || '0min'}
                  </p>
                </div>
              </div>
            </div>

            <div className="pt-3 border-t border-[#F2E7E1] mt-4">
              <Link
                to="/parent/assiduite"
                className="text-xs font-semibold text-[#355CF5] hover:text-[#2329A8] inline-flex items-center gap-1"
              >
                Détail de l'assiduité
                <ArrowRight className="w-3 h-3" />
              </Link>
            </div>
          </div>
        </div>

        {/* 3. Situation Financière */}
        <div className="bg-white border border-[#e5d8d0] hover:border-[#FF6624]/50 rounded-2xl overflow-hidden flex flex-col justify-between transition-colors">
          <div className="h-1 w-full bg-[#FF6624]" />
          <div className="p-5 flex-1 flex flex-col justify-between">
            <div>
              <div className="flex items-center justify-between mb-3">
                <span className="text-[11px] font-semibold text-[#5a607a] uppercase tracking-wider">
                  Situation Financière
                </span>
                <CreditCard className="w-4 h-4 text-[#FF6624]" />
              </div>

              <p className="text-xs text-[#5a607a]">Reste à payer</p>
              <p
                className={`font-display text-2xl font-extrabold mt-0.5 ${
                  (finances?.total_solde || 0) > 0 ? 'text-[#FF6624]' : 'text-[#0f8a5f]'
                }`}
              >
                {formatFCFA(finances?.total_solde || 0)}
              </p>

              <div className="w-full h-1.5 rounded-full bg-[#F2E7E1] overflow-hidden mt-3">
                <div
                  className="h-full rounded-full bg-[#355CF5] transition-all duration-500"
                  style={{ width: `${pctPaye}%` }}
                />
              </div>

              <div className="flex items-center justify-between text-xs text-[#5a607a] mt-2">
                <span>
                  Déjà réglé : <strong className="text-[#181b2e]">{formatFCFA(totalPaye)}</strong>
                </span>
                <Badge variant={finances?.statut === 'a_jour' ? 'success' : 'warning'} size="sm">
                  {finances?.statut === 'a_jour' ? 'À jour' : 'En attente'}
                </Badge>
              </div>

              {finances?.prochaine_echeance && (
                <div className="mt-3 bg-[#fff6e5] rounded-xl p-2.5 text-[11px] text-[#9c6006] border border-[#EE9B29]/45 flex items-center gap-2">
                  <Clock className="w-3.5 h-3.5 text-[#EE9B29] shrink-0" />
                  <span>
                    Prochaine échéance :{' '}
                    <strong>
                      {formatFCFA(
                        (finances.prochaine_echeance as any).montant_restant ??
                          (finances.prochaine_echeance as any).montant_total ??
                          finances.prochaine_echeance.montant_fcfa ??
                          0
                      )}
                    </strong>{' '}
                    le{' '}
                    {(finances.prochaine_echeance as any).date_limite ||
                      finances.prochaine_echeance.date ||
                      '—'}
                  </span>
                </div>
              )}
            </div>

            <div className="pt-3 border-t border-[#F2E7E1] mt-4">
              <Link
                to="/parent/finances"
                className="text-xs font-semibold text-[#355CF5] hover:text-[#2329A8] inline-flex items-center gap-1"
              >
                Échéancier & reçus
                <ArrowRight className="w-3 h-3" />
              </Link>
            </div>
          </div>
        </div>
      </div>

      {/* Notifications + Évolution des moyennes */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <Card
          title="Notifications & Communications"
          subtitle="Dernières alertes envoyées par l'école pour cet enfant."
        >
          {notifications.length === 0 ? (
            <div className="py-6 text-center text-xs text-[#5a607a]">
              Aucune notification récente pour {currentEnfant?.prenoms}.
            </div>
          ) : (
            <div className="divide-y divide-[#F2E7E1]">
              {notifications.map((notif) => (
                <div key={notif.id} className="py-3 flex items-start gap-3 text-xs">
                  <div className="w-8 h-8 rounded-xl bg-[#eef2ff] text-[#355CF5] flex items-center justify-center shrink-0 mt-0.5">
                    <Bell className="w-4 h-4" />
                  </div>
                  <div className="flex-1">
                    <p className="font-semibold text-[#181b2e]">{notif.message}</p>
                    <p className="text-[11px] text-[#5a607a] mt-0.5">{notif.created_at}</p>
                  </div>
                  {!notif.lu && (
                    <span className="w-2 h-2 rounded-full bg-[#FF6624] shrink-0 mt-2" />
                  )}
                </div>
              ))}
            </div>
          )}
        </Card>

        <Card
          title="Évolution Périodique des Moyennes"
          subtitle="Progression générale au fil de l'année scolaire."
        >
          {!currentEnfant?.evolution_moyennes || currentEnfant.evolution_moyennes.length === 0 ? (
            <div className="py-6 text-center text-xs text-[#5a607a]">
              Les moyennes d'évolution apparaîtront au fur et à mesure des publications périodiques de bulletins.
            </div>
          ) : (
            <div className="space-y-3">
              {currentEnfant.evolution_moyennes.map((m, idx) => {
                const pct = Math.min(100, (Number(m.moyenne) / 20) * 100);
                return (
                  <div
                    key={idx}
                    className="p-3 bg-[#faf6f3] border border-[#e5d8d0] rounded-xl space-y-1.5"
                  >
                    <div className="flex items-center justify-between">
                      <div>
                        <span className="text-xs font-bold text-[#2329A8]">{m.periode}</span>
                        {m.rang && (
                          <span className="text-[11px] text-[#5a607a] ml-2">
                            Rang : {m.rang}e
                          </span>
                        )}
                      </div>
                      <span
                        className={`font-display text-base font-extrabold ${
                          m.moyenne >= 10 ? 'text-[#355CF5]' : 'text-[#FF6624]'
                        }`}
                      >
                        {Number(m.moyenne).toFixed(2)} / 20
                      </span>
                    </div>
                    <div className="w-full h-1.5 rounded-full bg-[#F2E7E1] overflow-hidden">
                      <div
                        className={`h-full rounded-full ${
                          m.moyenne >= 10 ? 'bg-[#355CF5]' : 'bg-[#FF6624]'
                        }`}
                        style={{ width: `${pct}%` }}
                      />
                    </div>
                  </div>
                );
              })}
            </div>
          )}
        </Card>
      </div>

      {/* Emploi du temps de l'enfant sélectionné */}
      {currentEnfant?.eleve_id && (
        <EmploiDuTempsApercuWidget
          eleveId={currentEnfant.eleve_id}
          titre={`Emploi du temps de ${currentEnfant.prenoms}`}
          sousTitre={
            currentEnfant.classe?.libelle
              ? `Classe ${currentEnfant.classe.libelle}`
              : undefined
          }
          lienComplet="/parent/emploi-du-temps"
        />
      )}

      {/* Faits actuels partagés par l'établissement */}
      <Card
        title="Faits Actuels & Suivi de l'Apprenant"
        subtitle="Observations pédagogiques, félicitations, incidents ou informations de santé partagés par l'établissement."
        action={<ClipboardList className="w-4 h-4 text-[#355CF5]" />}
      >
        {faitsEnfant.length === 0 ? (
          <div className="py-5 text-center text-xs text-[#5a607a]">
            Aucun fait ou observation particulière signalé pour {currentEnfant?.prenoms}.
          </div>
        ) : (
          <div className="divide-y divide-[#F2E7E1]">
            {faitsEnfant.map((f: any) => (
              <div
                key={f.id}
                className="py-3 flex flex-col sm:flex-row sm:items-start justify-between gap-2 text-xs"
              >
                <div className="space-y-1">
                  <div className="flex flex-wrap items-center gap-2">
                    <Badge
                      variant={
                        f.type === 'felicitation'
                          ? 'success'
                          : f.type === 'discipline' || f.gravite === 'urgent'
                          ? 'danger'
                          : f.gravite === 'attention'
                          ? 'warning'
                          : 'info'
                      }
                      size="sm"
                    >
                      {f.type}
                    </Badge>
                    <span className="font-bold text-[#181b2e]">{f.titre}</span>
                  </div>
                  <p className="text-[#5a607a] leading-relaxed">{f.description}</p>
                </div>
                <div className="text-[11px] text-[#5a607a] shrink-0 sm:text-right">
                  <div>{formatDate(f.date_fait)}</div>
                  {f.auteur?.name && <div>Par {f.auteur.name}</div>}
                </div>
              </div>
            ))}
          </div>
        )}
      </Card>
    </div>
  );
};
