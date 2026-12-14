import React, { useState, useEffect } from 'react';
import { useQuery } from '@tanstack/react-query';
import { parentService, ParentDashboardData, EnfantSummary } from '../../services/parentService';
import { EnfantSelector } from '../../components/parent/EnfantSelector';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Spinner } from '../../components/ui/Spinner';
import { ErrorState } from '../../components/ui/ErrorState';
import { EmptyState } from '../../components/ui/EmptyState';
import { formatFCFA, formatDate } from '../../utils/formatters';
import { downloadBlob } from '../../utils/download';
import { useToast } from '../../components/ui/Toast';
import {
  FileText,
  CalendarCheck,
  CreditCard,
  Bell,
  Download,
  AlertCircle,
  TrendingUp,
  Clock,
  ArrowRight,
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

  // Sélectionner le premier enfant par défaut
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
    return (
      <div className="flex justify-center items-center py-24">
        <Spinner size="lg" />
      </div>
    );
  }

  if (isError) {
    return (
      <ErrorState
        title="Erreur lors du chargement de l'espace parent"
        message={(error as any)?.message || 'Impossible de récupérer les informations de vos enfants.'}
        onRetry={() => refetch()}
      />
    );
  }

  if (enfants.length === 0) {
    return (
      <EmptyState
        title="Aucun enfant rattaché"
        description="Votre compte parent n'est actuellement rattaché à aucun élève actif. Veuillez contacter la direction de l'établissement scolaire."
      />
    );
  }

  const dernierBulletin = currentEnfant?.dernier_bulletin;
  const absences = currentEnfant?.absences;
  const finances = currentEnfant?.finances;
  const notifications = currentEnfant?.notifications || [];

  return (
    <div className="space-y-6">
      {/* En-tête de bienvenue */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">
            Espace Famille — {data?.parent?.prenoms} {data?.parent?.nom}
          </h2>
          <p className="text-xs text-slate-500 mt-1">
            Suivi scolaire et financier de vos enfants inscrits pour l'année scolaire {data?.annee_scolaire?.libelle || 'en cours'}.
          </p>
        </div>

        {data?.notifications_non_lues && data.notifications_non_lues > 0 ? (
          <Link to="/parent/notifications">
            <span className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
              <Bell className="w-3.5 h-3.5" />
              {data.notifications_non_lues} notification(s) non lue(s)
            </span>
          </Link>
        ) : null}
      </div>

      {/* Sélecteur d'enfant */}
      <EnfantSelector
        enfants={enfants}
        selectedEnfantId={selectedEnfantId}
        onSelectEnfant={(id) => setSelectedEnfantId(id)}
      />

      {/* Cartes KPIs spécifiques à l'enfant sélectionné */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        {/* KPI 1 : Dernier Bulletin */}
        <div className="bg-white border border-slate-200/80 rounded-xl p-5 shadow-sm flex flex-col justify-between">
          <div>
            <div className="flex items-center justify-between mb-2">
              <span className="text-xs font-semibold text-slate-500 uppercase tracking-wider">
                Dernier Bulletin ({dernierBulletin?.periode || 'En attente'})
              </span>
              <FileText className="w-5 h-5 text-primary-600" />
            </div>

            {dernierBulletin ? (
              <div className="mt-2 space-y-1">
                <div className="flex items-baseline gap-2">
                  <span className={`text-2xl font-black ${
                    (dernierBulletin.moyenne_generale || 0) >= 10 ? 'text-emerald-700' : 'text-rose-600'
                  }`}>
                    {dernierBulletin.moyenne_generale !== null ? `${Number(dernierBulletin.moyenne_generale).toFixed(2)} / 20` : '—'}
                  </span>
                  {dernierBulletin.rang && (
                    <span className="text-xs font-semibold text-slate-500">
                      Rang : {dernierBulletin.rang}e {dernierBulletin.effectif ? `sur ${dernierBulletin.effectif}` : ''}
                    </span>
                  )}
                </div>
                {dernierBulletin.decision && (
                  <p className="text-xs text-slate-600 italic">
                    Mention : « {dernierBulletin.decision} »
                  </p>
                )}
              </div>
            ) : (
              <p className="text-xs text-slate-400 mt-2">
                Aucun bulletin officiel n'a encore été publié pour cet élève.
              </p>
            )}
          </div>

          <div className="pt-4 border-t border-slate-100 mt-4 flex items-center justify-between">
            <Link
              to="/parent/bulletins"
              className="text-xs font-semibold text-primary-600 hover:text-primary-700 inline-flex items-center gap-1"
            >
              Tous les bulletins
              <ArrowRight className="w-3 h-3" />
            </Link>
            {dernierBulletin && (
              <Button
                variant="outline"
                size="sm"
                onClick={() => handleDownloadBulletin(dernierBulletin.bulletin_id)}
                isLoading={isDownloading}
                className="text-xs"
              >
                <Download className="w-3 h-3" />
                PDF
              </Button>
            )}
          </div>
        </div>

        {/* KPI 2 : Assiduité & Absences */}
        <div className="bg-white border border-slate-200/80 rounded-xl p-5 shadow-sm flex flex-col justify-between">
          <div>
            <div className="flex items-center justify-between mb-2">
              <span className="text-xs font-semibold text-slate-500 uppercase tracking-wider">
                Assiduité (Période courante)
              </span>
              <CalendarCheck className="w-5 h-5 text-amber-600" />
            </div>

            <div className="mt-2 space-y-2 text-xs">
              <div className="flex justify-between items-center">
                <span className="text-slate-600">Absences injustifiées :</span>
                <span className={`font-bold ${
                  (absences?.nb_absences_non_justifiees || 0) > 0 ? 'text-rose-600' : 'text-emerald-700'
                }`}>
                  {absences?.nb_absences_non_justifiees || 0}
                </span>
              </div>
              <div className="flex justify-between items-center">
                <span className="text-slate-600">Absences justifiées :</span>
                <span className="font-semibold text-slate-800">{absences?.nb_absences_justifiees || 0}</span>
              </div>
              <div className="flex justify-between items-center">
                <span className="text-slate-600">Retards cumulés :</span>
                <span className="font-semibold text-slate-800">
                  {absences?.nb_retards || 0} ({absences?.total_heures_minutes_retard || '0h'})
                </span>
              </div>
            </div>
          </div>

          <div className="pt-4 border-t border-slate-100 mt-4">
            <Link
              to="/parent/assiduite"
              className="text-xs font-semibold text-primary-600 hover:text-primary-700 inline-flex items-center gap-1"
            >
              Historique des absences
              <ArrowRight className="w-3 h-3" />
            </Link>
          </div>
        </div>

        {/* KPI 3 : Frais Scolaires & Reste à Payer */}
        <div className="bg-white border border-slate-200/80 rounded-xl p-5 shadow-sm flex flex-col justify-between">
          <div>
            <div className="flex items-center justify-between mb-2">
              <span className="text-xs font-semibold text-slate-500 uppercase tracking-wider">
                Situation Financière
              </span>
              <CreditCard className="w-5 h-5 text-emerald-600" />
            </div>

            <div className="mt-2">
              <p className="text-xs text-slate-500">Reste à payer</p>
              <p className={`text-2xl font-black mt-0.5 ${
                (finances?.total_solde || 0) > 0 ? 'text-rose-600' : 'text-emerald-700'
              }`}>
                {formatFCFA(finances?.total_solde || 0)}
              </p>
              <div className="flex items-center justify-between text-xs text-slate-500 mt-2">
                <span>Déjà réglé : <strong>{formatFCFA(finances?.total_paye || 0)}</strong></span>
                <Badge variant={finances?.statut === 'a_jour' ? 'success' : 'warning'}>
                  {finances?.statut === 'a_jour' ? 'À jour' : 'En attente'}
                </Badge>
              </div>

              {finances?.prochaine_echeance && (
                <div className="mt-3 bg-amber-50 rounded-lg p-2 text-[11px] text-amber-800 border border-amber-200 flex items-center gap-2">
                  <Clock className="w-3.5 h-3.5 text-amber-600 shrink-0" />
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
                    le {(finances.prochaine_echeance as any).date_limite || finances.prochaine_echeance.date || '—'}
                  </span>
                </div>
              )}
            </div>
          </div>

          <div className="pt-4 border-t border-slate-100 mt-4">
            <Link
              to="/parent/finances"
              className="text-xs font-semibold text-primary-600 hover:text-primary-700 inline-flex items-center gap-1"
            >
              Échéancier & reçus
              <ArrowRight className="w-3 h-3" />
            </Link>
          </div>
        </div>
      </div>

      {/* Alertes & Notifications Récentes */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <Card
          title="Notifications & Communications"
          subtitle="Dernières alertes envoyées par l'école pour cet enfant."
        >
          {notifications.length === 0 ? (
            <div className="py-6 text-center text-xs text-slate-400">
              Aucune notification récente pour {currentEnfant?.prenoms}.
            </div>
          ) : (
            <div className="divide-y divide-slate-100">
              {notifications.map((notif) => (
                <div key={notif.id} className="py-3 flex items-start gap-3 text-xs">
                  <div className="w-8 h-8 rounded-full bg-primary-50 text-primary-600 flex items-center justify-center shrink-0 mt-0.5">
                    <Bell className="w-4 h-4" />
                  </div>
                  <div className="flex-1">
                    <p className="font-semibold text-slate-800">{notif.message}</p>
                    <p className="text-[11px] text-slate-400 mt-0.5">{notif.created_at}</p>
                  </div>
                  {!notif.lu && (
                    <span className="w-2 h-2 rounded-full bg-primary-600 shrink-0 mt-2" />
                  )}
                </div>
              ))}
            </div>
          )}
        </Card>

        {/* Évolution académique */}
        <Card
          title="Évolution Périodique des Moyennes"
          subtitle="Progression générale au fil de l'année scolaire."
        >
          {(!currentEnfant?.evolution_moyennes || currentEnfant.evolution_moyennes.length === 0) ? (
            <div className="py-6 text-center text-xs text-slate-400">
              Les moyennes d'évolution apparaîtront au fur et à mesure des publications périodiques de bulletins.
            </div>
          ) : (
            <div className="space-y-3">
              {currentEnfant.evolution_moyennes.map((m, idx) => (
                <div key={idx} className="p-3 bg-slate-50 border border-slate-200/60 rounded-lg flex items-center justify-between">
                  <div>
                    <span className="text-xs font-bold text-slate-800">{m.periode}</span>
                    {m.rang && (
                      <p className="text-[11px] text-slate-500">Rang : {m.rang}e de la classe</p>
                    )}
                  </div>
                  <span className={`text-base font-black ${
                    m.moyenne >= 10 ? 'text-emerald-700' : 'text-rose-600'
                  }`}>
                    {Number(m.moyenne).toFixed(2)} / 20
                  </span>
                </div>
              ))}
            </div>
          )}
        </Card>
      </div>

      {/* Faits actuels & Observations partagées par l'établissement */}
      <Card
        title="Faits Actuels & Suivi de l'Apprenant"
        subtitle="Observations pédagogiques, félicitations, incidents ou informations de santé partagés par l'établissement."
      >
        {faitsEnfant.length === 0 ? (
          <div className="py-5 text-center text-xs text-slate-400">
            Aucun fait ou observation particulière signalé pour {currentEnfant?.prenoms}.
          </div>
        ) : (
          <div className="divide-y divide-slate-100">
            {faitsEnfant.map((f: any) => (
              <div key={f.id} className="py-3 flex flex-col sm:flex-row sm:items-start justify-between gap-2 text-xs">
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
                    <span className="font-bold text-slate-900">{f.titre}</span>
                  </div>
                  <p className="text-slate-600 leading-relaxed">{f.description}</p>
                </div>
                <div className="text-[11px] text-slate-400 shrink-0 sm:text-right">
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
