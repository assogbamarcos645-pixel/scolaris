import React, { useState, useMemo } from 'react';
import { useQuery } from '@tanstack/react-query';
import { enseignantService } from '../../services/enseignantService';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { ErrorState } from '../../components/ui/ErrorState';
import { EmptyState } from '../../components/ui/EmptyState';
import {
  HeroBanner,
  FuturisticKpiTile,
  RadialGauge,
  PriorityActionBar,
  PriorityActionItem,
  DashboardSkeleton,
} from '../../components/dashboard/DashboardWidgets';
import {
  BookOpen,
  Award,
  CalendarCheck,
  AlertTriangle,
  RefreshCw,
  ArrowRight,
  UserCheck,
  FileText,
  ClipboardCheck,
} from 'lucide-react';
import { Link } from 'react-router-dom';

export const EnseignantDashboardPage: React.FC = () => {
  const [selectedPeriodeId] = useState<number | undefined>(undefined);
  const [classeFilter, setClasseFilter] = useState<string>('all');

  const { data, isLoading, isError, error, refetch, isFetching } = useQuery({
    queryKey: ['dashboard-enseignant', selectedPeriodeId],
    queryFn: () => enseignantService.getDashboard(undefined, selectedPeriodeId),
  });

  const {
    enseignant,
    annee_scolaire,
    periode_courante,
    mes_classes = [],
    evaluations,
    moyennes = [],
    assiduite,
    professeur_principal = [],
  } = data || {};

  const filteredMoyennes = useMemo(() => {
    if (classeFilter === 'all') return moyennes;
    return moyennes.filter(
      (m: any) => String(m.classe_id ?? m.classe?.id ?? m.classe_libelle) === classeFilter
    );
  }, [moyennes, classeFilter]);

  const moyenneGlobaleProf = useMemo(() => {
    const valides = moyennes
      .map((m: any) => m.moyenne_classe)
      .filter((v: any) => v !== null && v !== undefined && !Number.isNaN(Number(v)));
    if (valides.length === 0) return null;
    return valides.reduce((acc: number, v: any) => acc + Number(v), 0) / valides.length;
  }, [moyennes]);

  if (isLoading) {
    return <DashboardSkeleton label="Chargement de votre espace enseignant..." />;
  }

  if (isError) {
    return (
      <ErrorState
        title="Erreur lors du chargement du tableau de bord"
        message={(error as any)?.message || 'Impossible de récupérer les indicateurs enseignant.'}
        onRetry={() => refetch()}
      />
    );
  }

  const totalEvaluations = evaluations?.total || 0;
  const evalPubliees = evaluations?.par_statut?.publiee || 0;
  const pctPubliees = totalEvaluations > 0 ? Math.round((evalPubliees / totalEvaluations) * 100) : 0;
  const incompleteCount = evaluations?.incompletes?.length || 0;
  const brouillonCount = evaluations?.par_statut?.brouillon || 0;
  const absencesRecentesCount = assiduite?.absences_non_justifiees_7j ?? assiduite?.total_7j ?? 0;

  const priorityItems: PriorityActionItem[] = [];
  if (incompleteCount > 0) {
    priorityItems.push({
      id: 'notes-manquantes',
      label: 'Évaluations avec notes manquantes',
      detail: 'Complétez la saisie avant validation',
      count: incompleteCount,
      tone: 'danger',
      to: '/enseignant/notes',
    });
  }
  if (brouillonCount > 0) {
    priorityItems.push({
      id: 'eval-brouillon',
      label: 'Évaluations en brouillon à publier',
      detail: `${evalPubliees} déjà publiée(s)`,
      count: brouillonCount,
      tone: 'warning',
      to: '/enseignant/evaluations',
    });
  }
  if (absencesRecentesCount > 0) {
    priorityItems.push({
      id: 'absences-7j',
      label: 'Absences récentes (7 derniers jours)',
      detail: 'Consulter ou compléter l\'appel de classe',
      count: absencesRecentesCount,
      tone: 'info',
      to: '/enseignant/appel',
    });
  }

  return (
    <div className="space-y-6">
      {/* En-tête éditorial Cockpit Enseignant */}
      <HeroBanner
        badge={periode_courante?.libelle || 'Espace Pédagogique'}
        title={`Espace Enseignant — ${enseignant?.prenoms || ''} ${enseignant?.nom || ''}`.trim()}
        subtitle={
          <span>
            Année scolaire : <strong className="text-[#181b2e] dark:text-white">{annee_scolaire?.libelle || 'En cours'}</strong>
            {enseignant?.specialite ? ` · Spécialité : ${enseignant.specialite}` : ''}
          </span>
        }
        actions={
          <>
            <Button
              variant="outline"
              size="sm"
              onClick={() => refetch()}
              isLoading={isFetching}
            >
              <RefreshCw className="w-3.5 h-3.5" />
              Actualiser
            </Button>
            <Link to="/enseignant/appel">
              <Button variant="outline" size="sm">
                <ClipboardCheck className="w-3.5 h-3.5" />
                Appel de classe
              </Button>
            </Link>
            <Link to="/enseignant/notes">
              <Button
                variant="primary"
                size="sm"
                className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
              >
                <Award className="w-3.5 h-3.5" />
                Saisie des Notes
              </Button>
            </Link>
          </>
        }
      />

      {/* Cockpit Opérationnel Enseignant */}
      <PriorityActionBar items={priorityItems} />

      {/* Bandeau Professeur Principal */}
      {professeur_principal && professeur_principal.length > 0 && (
        <div className="bg-[#fff6e5] border border-[#EE9B29]/50 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div className="flex items-start gap-3">
            <div className="w-10 h-10 rounded-xl bg-[#EE9B29]/20 text-[#9c6006] flex items-center justify-center shrink-0">
              <UserCheck className="w-5 h-5" />
            </div>
            <div>
              <h3 className="text-sm font-bold text-[#2329A8]">
                Professeur Principal —{' '}
                {professeur_principal.map((p: any) => p.classe_libelle || p.classe?.libelle).join(', ')}
              </h3>
              <p className="text-xs text-[#5a607a] mt-0.5">
                Coordination pédagogique, suivi de l'assiduité globale et validation des bulletins de votre classe.
              </p>
            </div>
          </div>
          <Badge variant="warning">Titulaire de classe</Badge>
        </div>
      )}

      {/* Grille Bento KPI */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <FuturisticKpiTile
          label="Mes Classes / Matières"
          value={mes_classes.length}
          icon={<BookOpen className="w-5 h-5" />}
          accent="blue"
          subtext="Affectations actives cette année"
        />

        <FuturisticKpiTile
          label="Évaluations"
          value={totalEvaluations}
          icon={<FileText className="w-5 h-5" />}
          accent="indigo"
          progress={pctPubliees}
          subtext={`${evalPubliees} publiée(s) · ${evaluations?.par_statut?.brouillon || 0} brouillon(s)`}
        />

        <FuturisticKpiTile
          label="Notes en attente"
          value={evaluations?.saisie_incomplete?.length || 0}
          icon={<AlertTriangle className="w-5 h-5" />}
          accent="gold"
          subtext="Évaluation(s) incomplète(s)"
        />

        <FuturisticKpiTile
          label="Absences injustifiées (7j)"
          value={assiduite?.total_non_justifiees_7j || 0}
          icon={<CalendarCheck className="w-5 h-5" />}
          accent="orange"
          subtext="Signalées dans vos classes"
        />
      </div>

      {/* Mes Classes + Performance par classe */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <Card
          title="Mes Classes et Matières Affectées"
          subtitle="Accès rapide à l'appel et au suivi de vos classes."
        >
          {mes_classes.length === 0 ? (
            <EmptyState
              title="Aucune affectation active"
              description="Vous n'avez pas encore d'affectation de classe ou matière pour l'année courante."
            />
          ) : (
            <div className="divide-y divide-[#F2E7E1]">
              {mes_classes.map((item: any, idx: number) => {
                const classeId = item.classe_id ?? item.classe?.id;
                const classeLibelle = item.classe_libelle ?? item.classe?.libelle;
                const matieresStr =
                  Array.isArray(item.matieres) && item.matieres.length > 0
                    ? item.matieres.map((m: any) => `${m.libelle} (${m.code})`).join(', ')
                    : item.matiere
                    ? `${item.matiere.libelle} (${item.matiere.code})`
                    : '—';
                return (
                  <div key={classeId ?? idx} className="py-3.5 flex items-center justify-between gap-3">
                    <div className="min-w-0">
                      <div className="flex items-center gap-2">
                        <span className="font-display text-sm font-bold text-[#2329A8]">
                          {classeLibelle}
                        </span>
                        {item.est_professeur_principal && (
                          <Badge variant="warning" size="sm">PP</Badge>
                        )}
                      </div>
                      <p className="text-xs text-[#5a607a] mt-0.5 truncate">
                        Matière(s) : <span className="font-medium text-[#181b2e]">{matieresStr}</span>
                      </p>
                    </div>
                    <div className="flex items-center gap-2.5 shrink-0">
                      <span className="text-xs font-semibold text-[#2329A8] bg-[#F2E7E1] px-2.5 py-1 rounded-lg">
                        {item.effectif || 0} élève(s)
                      </span>
                      <Link
                        to={`/enseignant/appel?classe_id=${classeId ?? ''}`}
                        className="text-xs text-[#355CF5] hover:text-[#2329A8] font-semibold inline-flex items-center gap-1"
                      >
                        Appel
                        <ArrowRight className="w-3 h-3" />
                      </Link>
                    </div>
                  </div>
                );
              })}
            </div>
          )}
        </Card>

        <Card
          title="Moyennes & Taux de Réussite"
          subtitle="Performance académique sur la période courante."
          action={
            mes_classes.length > 1 ? (
              <select
                value={classeFilter}
                onChange={(e) => setClasseFilter(e.target.value)}
                className="text-xs px-2.5 py-1.5 rounded-lg border border-[#dccbc2] bg-white text-[#181b2e]"
              >
                <option value="all">Toutes mes classes</option>
                {mes_classes.map((c: any, i: number) => {
                  const id = String(c.classe_id ?? c.classe?.id ?? c.classe_libelle ?? i);
                  return (
                    <option key={id} value={id}>
                      {c.classe_libelle ?? c.classe?.libelle}
                    </option>
                  );
                })}
              </select>
            ) : undefined
          }
        >
          {filteredMoyennes.length === 0 ? (
            <EmptyState
              title="Aucune note calculée"
              description="Les moyennes apparaîtront dès que les évaluations seront renseignées."
            />
          ) : (
            <div className="space-y-4">
              {moyenneGlobaleProf !== null && (
                <div className="flex items-center justify-between p-3.5 rounded-xl bg-[#F2E7E1]/70 border border-[#e5d4cb]">
                  <div>
                    <p className="text-[11px] font-semibold uppercase tracking-wider text-[#5a607a]">
                      Moyenne globale de vos cours
                    </p>
                    <p className="font-display text-xl font-extrabold text-[#2329A8] mt-0.5">
                      {moyenneGlobaleProf.toFixed(2)} / 20
                    </p>
                  </div>
                  <RadialGauge
                    percentage={(moyenneGlobaleProf / 20) * 100}
                    size={64}
                    strokeWidth={6}
                    color={moyenneGlobaleProf >= 10 ? '#355CF5' : '#FF6624'}
                    valueText={moyenneGlobaleProf.toFixed(1)}
                  />
                </div>
              )}

              <div className="space-y-2.5">
                {filteredMoyennes.map((m: any, idx: number) => {
                  const moy = m.moyenne_classe !== null ? Number(m.moyenne_classe) : null;
                  const pct = moy !== null ? Math.min(100, (moy / 20) * 100) : 0;
                  return (
                    <div
                      key={idx}
                      className="p-3 bg-white border border-[#e5d8d0] rounded-xl space-y-2"
                    >
                      <div className="flex items-center justify-between">
                        <span className="text-xs font-bold text-[#181b2e]">
                          {m.classe_libelle || m.classe?.libelle} — {m.matiere_libelle || m.matiere?.libelle}
                        </span>
                        <span
                          className={`font-display text-sm font-extrabold ${
                            (moy ?? 0) >= 10 ? 'text-[#355CF5]' : 'text-[#FF6624]'
                          }`}
                        >
                          {moy !== null ? `${moy.toFixed(2)} / 20` : '—'}
                        </span>
                      </div>
                      <div className="w-full h-1.5 rounded-full bg-[#F2E7E1] overflow-hidden">
                        <div
                          className={`h-full rounded-full ${
                            (moy ?? 0) >= 10 ? 'bg-[#355CF5]' : 'bg-[#FF6624]'
                          }`}
                          style={{ width: `${pct}%` }}
                        />
                      </div>
                      <div className="flex items-center justify-between text-[11px] text-[#5a607a]">
                        <span>
                          Taux de réussite : <strong className="text-[#181b2e]">{m.taux_reussite || 0}%</strong>
                        </span>
                        <span>Effectif évalué : {m.effectif_evalue || 0}</span>
                      </div>
                    </div>
                  );
                })}
              </div>
            </div>
          )}
        </Card>
      </div>

      {/* Saisies incomplètes + Absences récentes */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <Card
          title="Évaluations en Attente de Saisie"
          subtitle="Évaluations enregistrées pour lesquelles des élèves n'ont pas encore de note."
        >
          {!evaluations?.saisie_incomplete || evaluations.saisie_incomplete.length === 0 ? (
            <div className="py-6 text-center text-xs text-[#5a607a]">
              Toutes vos évaluations sont intégralement renseignées.
            </div>
          ) : (
            <div className="divide-y divide-[#F2E7E1]">
              {evaluations.saisie_incomplete.map((ev: any, idx: number) => {
                const evalId = ev.evaluation_id ?? ev.id;
                const classeLibelle = ev.classe_libelle ?? ev.classe?.libelle;
                const matiereLibelle = ev.matiere_libelle ?? ev.matiere?.libelle;
                const titre = ev.libelle || ev.titre || `${ev.type} - ${classeLibelle}`;
                return (
                  <div key={evalId ?? idx} className="py-3 flex items-center justify-between gap-2">
                    <div>
                      <div className="flex items-center gap-2">
                        <span className="text-sm font-semibold text-[#181b2e]">{titre}</span>
                        <Badge variant="warning" size="sm">{ev.type}</Badge>
                      </div>
                      <p className="text-xs text-[#5a607a] mt-0.5">
                        {classeLibelle} · {matiereLibelle}{' '}
                        {ev.date_evaluation ? `· Date : ${ev.date_evaluation}` : ''}
                      </p>
                    </div>
                    <div className="flex items-center gap-2 shrink-0">
                      <Badge variant="danger" size="sm">
                        {ev.notes_manquantes || 0} manquante(s)
                      </Badge>
                      <Link to={`/enseignant/notes?evaluation_id=${evalId ?? ''}`}>
                        <Button variant="primary" size="sm">
                          Saisir
                        </Button>
                      </Link>
                    </div>
                  </div>
                );
              })}
            </div>
          )}
        </Card>

        <Card
          title="Absences Récentes Injustifiées (7 derniers jours)"
          subtitle="Suivi de la présence de vos élèves dans vos classes."
        >
          {!assiduite?.absences_recentes || assiduite.absences_recentes.length === 0 ? (
            <div className="py-6 text-center text-xs text-[#5a607a]">
              Aucune absence injustifiée signalée sur les 7 derniers jours.
            </div>
          ) : (
            <div className="divide-y divide-[#F2E7E1]">
              {assiduite.absences_recentes.map((abs: any, idx: number) => (
                <div key={idx} className="py-2.5 flex items-center justify-between text-xs">
                  <div>
                    <span className="font-semibold text-[#181b2e]">
                      {abs.eleve_nom || abs.eleve?.nom} {abs.eleve_prenoms || abs.eleve?.prenoms}
                    </span>
                    <span className="text-[#5a607a] ml-2">
                      ({abs.classe_libelle || abs.classe?.libelle})
                    </span>
                    <p className="text-[11px] text-[#5a607a] mt-0.5">
                      Date : {abs.date} {abs.matiere ? `· Cours : ${abs.matiere.libelle}` : ''}
                    </p>
                  </div>
                  <Badge variant="danger" size="sm">
                    {abs.type === 'retard' ? `Retard (${abs.duree_minutes || 0} min)` : 'Absent'}
                  </Badge>
                </div>
              ))}
            </div>
          )}
        </Card>
      </div>
    </div>
  );
};
