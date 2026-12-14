import React, { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { enseignantService } from '../../services/enseignantService';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Spinner } from '../../components/ui/Spinner';
import { ErrorState } from '../../components/ui/ErrorState';
import { EmptyState } from '../../components/ui/EmptyState';
import {
  BookOpen,
  Award,
  CalendarCheck,
  AlertTriangle,
  RefreshCw,
  Clock,
  ArrowRight,
  UserCheck,
  FileText,
} from 'lucide-react';
import { Link } from 'react-router-dom';

export const EnseignantDashboardPage: React.FC = () => {
  const [selectedPeriodeId, setSelectedPeriodeId] = useState<number | undefined>(undefined);

  const { data, isLoading, isError, error, refetch, isFetching } = useQuery({
    queryKey: ['dashboard-enseignant', selectedPeriodeId],
    queryFn: () => enseignantService.getDashboard(undefined, selectedPeriodeId),
  });

  if (isLoading) {
    return (
      <div className="flex justify-center items-center py-20">
        <Spinner size="lg" />
      </div>
    );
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

  return (
    <div className="space-y-6">
      {/* En-tête */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">
            Espace Enseignant — {enseignant?.prenoms} {enseignant?.nom}
          </h2>
          <p className="text-xs text-slate-500 mt-1">
            Année scolaire : <span className="font-semibold text-slate-700">{annee_scolaire?.libelle || 'En cours'}</span>
            {periode_courante && (
              <span className="ml-2 inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-primary-50 text-primary-700 border border-primary-200">
                {periode_courante.libelle}
              </span>
            )}
            {enseignant?.specialite && (
              <span className="ml-2 text-slate-400">· Spécialité : {enseignant.specialite}</span>
            )}
          </p>
        </div>

        <div className="flex items-center gap-2">
          <Button
            variant="outline"
            size="sm"
            onClick={() => refetch()}
            isLoading={isFetching}
          >
            <RefreshCw className="w-3.5 h-3.5" />
            Actualiser
          </Button>
          <Link to="/enseignant/notes">
            <Button variant="primary" size="sm">
              <Award className="w-3.5 h-3.5" />
              Saisie des Notes
            </Button>
          </Link>
        </div>
      </div>

      {/* Cartes KPIs rapides */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {/* KPI 1 : Mes Classes */}
        <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm flex items-center gap-4">
          <div className="w-12 h-12 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
            <BookOpen className="w-6 h-6" />
          </div>
          <div>
            <p className="text-xs font-medium text-slate-500 uppercase tracking-wider">Mes Classes / Matières</p>
            <p className="text-xl font-bold text-slate-900 mt-0.5">{mes_classes.length}</p>
            <p className="text-[11px] text-slate-400 mt-0.5">
              Affectations actives
            </p>
          </div>
        </div>

        {/* KPI 2 : Évaluations */}
        <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm flex items-center gap-4">
          <div className="w-12 h-12 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
            <FileText className="w-6 h-6" />
          </div>
          <div>
            <p className="text-xs font-medium text-slate-500 uppercase tracking-wider">Évaluations</p>
            <p className="text-xl font-bold text-slate-900 mt-0.5">{evaluations?.total || 0}</p>
            <p className="text-[11px] text-slate-400 mt-0.5">
              {evaluations?.par_statut?.publiee || 0} publiée(s) · {evaluations?.par_statut?.brouillon || 0} brouillon(s)
            </p>
          </div>
        </div>

        {/* KPI 3 : Saisies incomplètes */}
        <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm flex items-center gap-4">
          <div className={`w-12 h-12 rounded-lg flex items-center justify-center shrink-0 ${
            (evaluations?.saisie_incomplete?.length || 0) > 0 ? 'bg-amber-50 text-amber-600' : 'bg-slate-50 text-slate-400'
          }`}>
            <AlertTriangle className="w-6 h-6" />
          </div>
          <div>
            <p className="text-xs font-medium text-slate-500 uppercase tracking-wider">Notes en attente</p>
            <p className="text-xl font-bold text-slate-900 mt-0.5">
              {evaluations?.saisie_incomplete?.length || 0}
            </p>
            <p className="text-[11px] text-slate-400 mt-0.5">
              Évaluation(s) incomplète(s)
            </p>
          </div>
        </div>

        {/* KPI 4 : Absences récentes (7j) */}
        <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm flex items-center gap-4">
          <div className="w-12 h-12 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
            <CalendarCheck className="w-6 h-6" />
          </div>
          <div>
            <p className="text-xs font-medium text-slate-500 uppercase tracking-wider">Absences injustifiées (7j)</p>
            <p className="text-xl font-bold text-slate-900 mt-0.5">
              {assiduite?.total_non_justifiees_7j || 0}
            </p>
            <p className="text-[11px] text-slate-400 mt-0.5">
              Dans vos classes
            </p>
          </div>
        </div>
      </div>

      {/* Rôle Professeur Principal (si applicable) */}
      {professeur_principal && professeur_principal.length > 0 && (
        <div className="bg-amber-50/70 border border-amber-200 rounded-xl p-4">
          <div className="flex items-center gap-2 mb-2">
            <UserCheck className="w-5 h-5 text-amber-700" />
            <h3 className="text-sm font-bold text-amber-900">
              Professeur Principal — {professeur_principal.map((p: any) => p.classe_libelle || p.classe?.libelle).join(', ')}
            </h3>
          </div>
          <p className="text-xs text-amber-800 leading-relaxed">
            Vous êtes désigné professeur principal pour cette année. Vous assurez la coordination pédagogique, le suivi de l'assiduité globale et le contrôle des bulletins de notes.
          </p>
        </div>
      )}

      {/* Mes classes & Moyennes */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* Mes Classes */}
        <Card
          title="Mes Classes et Matières Affectées"
          subtitle="Liste des cours dispensés pour l'année en cours."
        >
          {mes_classes.length === 0 ? (
            <EmptyState
              title="Aucune affectation active"
              description="Vous n'avez pas encore d'affectation de classe ou matière pour l'année courante."
            />
          ) : (
            <div className="divide-y divide-slate-100">
              {mes_classes.map((item: any, idx: number) => {
                const classeId = item.classe_id ?? item.classe?.id;
                const classeLibelle = item.classe_libelle ?? item.classe?.libelle;
                const matieresStr = Array.isArray(item.matieres) && item.matieres.length > 0
                  ? item.matieres.map((m: any) => `${m.libelle} (${m.code})`).join(', ')
                  : item.matiere
                    ? `${item.matiere.libelle} (${item.matiere.code})`
                    : '—';
                return (
                  <div key={classeId ?? idx} className="py-3 flex items-center justify-between">
                    <div>
                      <div className="flex items-center gap-2">
                        <span className="text-sm font-semibold text-slate-800">
                          {classeLibelle}
                        </span>
                        {item.est_professeur_principal && (
                          <Badge variant="warning">Professeur Principal</Badge>
                        )}
                      </div>
                      <p className="text-xs text-slate-500 mt-0.5">
                        Matière(s) : <span className="font-medium text-slate-700">{matieresStr}</span>
                      </p>
                    </div>
                    <div className="flex items-center gap-3">
                      <span className="text-xs font-semibold text-slate-600 bg-slate-100 px-2.5 py-1 rounded-md">
                        {item.effectif || 0} élève(s)
                      </span>
                      <Link
                        to={`/enseignant/appel?classe_id=${classeId ?? ''}`}
                        className="text-xs text-primary-600 hover:text-primary-700 font-medium inline-flex items-center gap-1"
                      >
                        Faire l'appel
                        <ArrowRight className="w-3 h-3" />
                      </Link>
                    </div>
                  </div>
                );
              })}
            </div>
          )}
        </Card>

        {/* Moyennes de classe */}
        <Card
          title="Moyennes & Taux de Réussite"
          subtitle="Performance académique sur la période courante."
        >
          {moyennes.length === 0 ? (
            <EmptyState
              title="Aucune note calculée"
              description="Les moyennes apparaîtront dès que les évaluations seront renseignées."
            />
          ) : (
            <div className="space-y-3">
              {moyennes.map((m: any, idx: number) => (
                <div key={idx} className="p-3 bg-slate-50 border border-slate-200/60 rounded-lg">
                  <div className="flex items-center justify-between mb-1">
                    <span className="text-sm font-semibold text-slate-800">
                      {m.classe_libelle || m.classe?.libelle} — {m.matiere_libelle || m.matiere?.libelle}
                    </span>
                    <span className={`text-sm font-bold ${
                      (m.moyenne_classe || 0) >= 10 ? 'text-emerald-700' : 'text-rose-600'
                    }`}>
                      {m.moyenne_classe !== null ? `${Number(m.moyenne_classe).toFixed(2)} / 20` : '—'}
                    </span>
                  </div>
                  <div className="flex items-center justify-between text-xs text-slate-500">
                    <span>Taux de réussite : <strong className="text-slate-700">{m.taux_reussite || 0}%</strong></span>
                    <span>Effectif évalué : {m.effectif_evalue || 0}</span>
                  </div>
                </div>
              ))}
            </div>
          )}
        </Card>
      </div>

      {/* Alertes saisies incomplètes & Assiduité */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* Évaluations avec saisie incomplète */}
        <Card
          title="Évaluations en Attente de Saisie"
          subtitle="Évaluations enregistrées pour lesquelles des élèves n'ont pas encore de note."
        >
          {(!evaluations?.saisie_incomplete || evaluations.saisie_incomplete.length === 0) ? (
            <div className="py-6 text-center text-xs text-slate-500">
              Toutes vos évaluations sont intégralement renseignées.
            </div>
          ) : (
            <div className="divide-y divide-slate-100">
              {evaluations.saisie_incomplete.map((ev: any, idx: number) => {
                const evalId = ev.evaluation_id ?? ev.id;
                const classeLibelle = ev.classe_libelle ?? ev.classe?.libelle;
                const matiereLibelle = ev.matiere_libelle ?? ev.matiere?.libelle;
                const titre = ev.libelle || ev.titre || `${ev.type} - ${classeLibelle}`;
                return (
                  <div key={evalId ?? idx} className="py-3 flex items-center justify-between">
                    <div>
                      <div className="flex items-center gap-2">
                        <span className="text-sm font-semibold text-slate-800">{titre}</span>
                        <Badge variant="warning">{ev.type}</Badge>
                      </div>
                      <p className="text-xs text-slate-500 mt-0.5">
                        {classeLibelle} · {matiereLibelle} {ev.date_evaluation ? `· Date : ${ev.date_evaluation}` : ''}
                      </p>
                    </div>
                    <div className="flex items-center gap-2">
                      <span className="text-xs font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200">
                        {ev.notes_manquantes || 0} note(s) manquante(s)
                      </span>
                      <Link to={`/enseignant/notes?evaluation_id=${evalId ?? ''}`}>
                        <Button variant="outline" size="sm">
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

        {/* Assiduité récente */}
        <Card
          title="Absences Récentes Injustifiées (7 derniers jours)"
          subtitle="Suivi de la présence de vos élèves dans vos classes."
        >
          {(!assiduite?.absences_recentes || assiduite.absences_recentes.length === 0) ? (
            <div className="py-6 text-center text-xs text-slate-500">
              Aucune absence injustifiée signalée sur les 7 derniers jours.
            </div>
          ) : (
            <div className="divide-y divide-slate-100">
              {assiduite.absences_recentes.map((abs: any, idx: number) => (
                <div key={idx} className="py-2.5 flex items-center justify-between text-xs">
                  <div>
                    <span className="font-semibold text-slate-800">
                      {abs.eleve_nom || abs.eleve?.nom} {abs.eleve_prenoms || abs.eleve?.prenoms}
                    </span>
                    <span className="text-slate-500 ml-2">({abs.classe_libelle || abs.classe?.libelle})</span>
                    <p className="text-[11px] text-slate-400 mt-0.5">
                      Date : {abs.date} {abs.matiere ? `· Cours : ${abs.matiere.libelle}` : ''}
                    </p>
                  </div>
                  <Badge variant="danger">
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
