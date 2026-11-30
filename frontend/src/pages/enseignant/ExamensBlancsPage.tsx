import React, { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import {
  enseignantService,
  Affectation,
  ExamenBlancResultatsClasse,
} from '../../services/enseignantService';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Spinner } from '../../components/ui/Spinner';
import { ErrorState } from '../../components/ui/ErrorState';
import { EmptyState } from '../../components/ui/EmptyState';
import {
  FileText,
  Award,
  Users,
  CheckCircle,
  XCircle,
  TrendingUp,
} from 'lucide-react';

export const ExamensBlancsPage: React.FC = () => {
  const [selectedClasseId, setSelectedClasseId] = useState<string>('');
  const [selectedSessionId, setSelectedSessionId] = useState<string>('');

  // Affectations de l'enseignant pour identifier ses classes
  const { data: affectations = [] } = useQuery<Affectation[]>({
    queryKey: ['mes-affectations'],
    queryFn: () => enseignantService.getMesAffectations(),
  });

  // Sessions examens blancs
  const { data: sessions = [] } = useQuery({
    queryKey: ['sessions-examens-blancs'],
    queryFn: () => enseignantService.getSessionsExamensBlancs(),
  });

  // Résultats de la session pour la classe sélectionnée
  const {
    data: resultats,
    isLoading,
    isError,
    error,
    refetch,
  } = useQuery<ExamenBlancResultatsClasse>({
    queryKey: ['resultats-examen-blanc', selectedClasseId, selectedSessionId],
    queryFn: () =>
      enseignantService.getResultatsExamenBlancClasse(
        Number(selectedClasseId),
        Number(selectedSessionId)
      ),
    enabled: Boolean(selectedClasseId && selectedSessionId),
  });

  // Classes de l'enseignant
  const classesDisponibles = Array.from(new Set(affectations.map((a) => a.classe_id))).map(
    (classeId) => affectations.find((a) => a.classe_id === classeId)?.classe
  ).filter(Boolean);

  const stats = resultats?.statistiques;

  return (
    <div className="space-y-6">
      {/* En-tête */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Résultats des Examens Blancs</h2>
          <p className="text-xs text-slate-500 mt-1">
            Consultez les notes par matière, moyennes, rangs et taux de réussite de vos classes d'examen.
          </p>
        </div>
      </div>

      {/* Sélecteurs de Classe et Session */}
      <Card>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Classe</label>
            <select
              value={selectedClasseId}
              onChange={(e) => setSelectedClasseId(e.target.value)}
              className="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Sélectionner une classe...</option>
              {classesDisponibles.map((c: any) => (
                <option key={c.id} value={c.id}>
                  {c.libelle}
                </option>
              ))}
            </select>
          </div>

          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Session d'Examen Blanc</label>
            <select
              value={selectedSessionId}
              onChange={(e) => setSelectedSessionId(e.target.value)}
              className="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Sélectionner une session...</option>
              {sessions.map((s: any) => (
                <option key={s.id} value={s.id}>
                  {s.libelle} ({s.date_debut})
                </option>
              ))}
            </select>
          </div>
        </div>
      </Card>

      {/* Affichage des données */}
      {!selectedClasseId || !selectedSessionId ? (
        <EmptyState
          title="Sélectionnez les paramètres"
          description="Choisissez une classe et une session d'examen blanc pour visualiser le relevé complet."
        />
      ) : isLoading ? (
        <div className="flex justify-center py-16">
          <Spinner size="lg" />
        </div>
      ) : isError ? (
        <ErrorState
          title="Résultats non disponibles"
          message={(error as any)?.message || 'Impossible de charger les résultats de cette session pour cette classe.'}
          onRetry={() => refetch()}
        />
      ) : !resultats || !resultats.eleves || resultats.eleves.length === 0 ? (
        <EmptyState
          title="Aucun résultat pour cette session"
          description="Aucune note d'examen blanc n'a encore été saisie ou validée pour cette combinaison."
        />
      ) : (
        <div className="space-y-6">
          {/* Cartes statistiques */}
          {stats && (
            <div className="grid grid-cols-2 sm:grid-cols-4 gap-4">
              <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm">
                <p className="text-xs text-slate-500 uppercase tracking-wider font-medium">Taux de Réussite</p>
                <p className="text-xl font-bold text-slate-900 mt-1">{stats.taux_reussite}%</p>
                <p className="text-[11px] text-slate-400 mt-0.5">{stats.admis} admis / {stats.effectif}</p>
              </div>

              <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm">
                <p className="text-xs text-slate-500 uppercase tracking-wider font-medium">Moyenne Générale</p>
                <p className="text-xl font-bold text-slate-900 mt-1">{Number(stats.moyenne_generale).toFixed(2)} / 20</p>
                <p className="text-[11px] text-slate-400 mt-0.5">Sur la classe entière</p>
              </div>

              <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm">
                <p className="text-xs text-slate-500 uppercase tracking-wider font-medium">Meilleure Moyenne</p>
                <p className="text-xl font-bold text-emerald-700 mt-1">{Number(stats.meilleure_moyenne).toFixed(2)} / 20</p>
                <p className="text-[11px] text-slate-400 mt-0.5">1er de classe</p>
              </div>

              <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm">
                <p className="text-xs text-slate-500 uppercase tracking-wider font-medium">Plus Faible Moyenne</p>
                <p className="text-xl font-bold text-rose-600 mt-1">{Number(stats.plus_faible_moyenne).toFixed(2)} / 20</p>
                <p className="text-[11px] text-slate-400 mt-0.5">Dernier de classe</p>
              </div>
            </div>
          )}

          {/* Tableau détaillé des élèves */}
          <div className="bg-white border border-slate-200/80 rounded-xl shadow-sm overflow-hidden">
            <div className="p-4 border-b border-slate-100 flex items-center justify-between">
              <h3 className="text-sm font-bold text-slate-800">
                Classement & Relevé : {resultats.classe?.libelle} — {resultats.session?.libelle}
              </h3>
              <span className="text-xs text-slate-500">
                Coeff. Total : {resultats.eleves[0]?.total_coefficients || '—'}
              </span>
            </div>

            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs">
                <thead className="bg-slate-50 border-b border-slate-200/80 text-slate-600 font-semibold uppercase tracking-wider">
                  <tr>
                    <th className="px-3 py-3 w-12 text-center">Rang</th>
                    <th className="px-3 py-3">Matricule</th>
                    <th className="px-3 py-3">Élève</th>
                    {resultats.matieres.map((m) => (
                      <th key={m.id} className="px-3 py-3 text-center">
                        <div>{m.code}</div>
                        <span className="text-[10px] text-slate-400 font-normal">c.{m.coefficient}</span>
                      </th>
                    ))}
                    <th className="px-3 py-3 text-right">Total Pts</th>
                    <th className="px-3 py-3 text-right">Moyenne</th>
                    <th className="px-3 py-3 text-center">Mention</th>
                    <th className="px-3 py-3 text-center">Statut</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {resultats.eleves.map((e) => (
                    <tr key={e.eleve_id} className="hover:bg-slate-50/70 transition-colors">
                      <td className="px-3 py-2.5 text-center font-bold text-slate-700">
                        {e.rang}
                      </td>
                      <td className="px-3 py-2.5 font-mono text-slate-600">{e.matricule}</td>
                      <td className="px-3 py-2.5 font-semibold text-slate-900">
                        {e.nom} {e.prenoms}
                      </td>
                      {resultats.matieres.map((m) => {
                        const score = e.notes[m.code];
                        return (
                          <td key={m.id} className="px-3 py-2.5 text-center font-mono">
                            {score ? (
                              score.absent ? (
                                <span className="text-amber-600 font-semibold text-[10px]">ABS</span>
                              ) : score.note !== null ? (
                                <span
                                  className={
                                    score.note >= 10 ? 'text-slate-800' : 'text-rose-600 font-semibold'
                                  }
                                >
                                  {Number(score.note).toFixed(2)}
                                </span>
                              ) : (
                                <span className="text-slate-300">—</span>
                              )
                            ) : (
                              <span className="text-slate-300">—</span>
                            )}
                          </td>
                        );
                      })}
                      <td className="px-3 py-2.5 text-right font-mono font-medium text-slate-700">
                        {e.total_points !== null ? Number(e.total_points).toFixed(2) : '—'}
                      </td>
                      <td className="px-3 py-2.5 text-right font-mono font-bold text-slate-900">
                        <span className={e.moyenne >= 10 ? 'text-emerald-700' : 'text-rose-600'}>
                          {e.moyenne !== null ? `${Number(e.moyenne).toFixed(2)} / 20` : '—'}
                        </span>
                      </td>
                      <td className="px-3 py-2.5 text-center text-slate-600">
                        {e.mention || '—'}
                      </td>
                      <td className="px-3 py-2.5 text-center">
                        <Badge variant={e.statut === 'admis' ? 'success' : 'danger'}>
                          {e.statut.toUpperCase()}
                        </Badge>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
