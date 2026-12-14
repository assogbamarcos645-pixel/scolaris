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

  const rawResultats = resultats as any;
  const elevesList: any[] = Array.isArray(rawResultats?.eleves) ? rawResultats.eleves : [];
  const matieresList: any[] = Array.isArray(rawResultats?.matieres)
    ? rawResultats.matieres
    : (Array.isArray(elevesList[0]?.matieres)
        ? elevesList[0].matieres.map((m: any) => ({
            id: m.matiere_id ?? m.id,
            code: m.code,
            libelle: m.libelle,
            coefficient: m.coefficient,
          }))
        : []);

  const statsRaw = rawResultats?.statistiques;
  const effectifTotal = rawResultats?.effectif ?? statsRaw?.effectif ?? elevesList.length;
  const admisCount =
    statsRaw?.admis ??
    elevesList.filter((e: any) => e.moyenne !== null && Number(e.moyenne) >= 10).length;
  const tauxReussite =
    statsRaw?.taux_reussite ??
    (effectifTotal > 0 ? Math.round((admisCount / effectifTotal) * 10000) / 100 : 0);
  const moyenneGenerale = statsRaw?.moyenne_classe ?? statsRaw?.moyenne_generale ?? null;
  const meilleureMoyenne = statsRaw?.plus_forte_moyenne ?? statsRaw?.meilleure_moyenne ?? null;
  const plusFaibleMoyenne = statsRaw?.plus_faible_moyenne ?? null;

  const selectedClasseObj = classesDisponibles.find((c: any) => String(c.id) === selectedClasseId);
  const selectedSessionObj = sessions.find((s: any) => String(s.id) === selectedSessionId);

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
                  {s.nom || s.libelle} {s.date_debut ? `(${s.date_debut})` : ''}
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
          {statsRaw && (
            <div className="grid grid-cols-2 sm:grid-cols-4 gap-4">
              <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm">
                <p className="text-xs text-slate-500 uppercase tracking-wider font-medium">Taux de Réussite</p>
                <p className="text-xl font-bold text-slate-900 mt-1">{tauxReussite}%</p>
                <p className="text-[11px] text-slate-400 mt-0.5">{admisCount} admis / {effectifTotal}</p>
              </div>

              <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm">
                <p className="text-xs text-slate-500 uppercase tracking-wider font-medium">Moyenne Générale</p>
                <p className="text-xl font-bold text-slate-900 mt-1">
                  {moyenneGenerale !== null ? `${Number(moyenneGenerale).toFixed(2)} / 20` : '—'}
                </p>
                <p className="text-[11px] text-slate-400 mt-0.5">Sur la classe entière</p>
              </div>

              <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm">
                <p className="text-xs text-slate-500 uppercase tracking-wider font-medium">Meilleure Moyenne</p>
                <p className="text-xl font-bold text-emerald-700 mt-1">
                  {meilleureMoyenne !== null ? `${Number(meilleureMoyenne).toFixed(2)} / 20` : '—'}
                </p>
                <p className="text-[11px] text-slate-400 mt-0.5">1er de classe</p>
              </div>

              <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm">
                <p className="text-xs text-slate-500 uppercase tracking-wider font-medium">Plus Faible Moyenne</p>
                <p className="text-xl font-bold text-rose-600 mt-1">
                  {plusFaibleMoyenne !== null ? `${Number(plusFaibleMoyenne).toFixed(2)} / 20` : '—'}
                </p>
                <p className="text-[11px] text-slate-400 mt-0.5">Dernier de classe</p>
              </div>
            </div>
          )}

          {/* Tableau détaillé des élèves */}
          <div className="bg-white border border-slate-200/80 rounded-xl shadow-sm overflow-hidden">
            <div className="p-4 border-b border-slate-100 flex items-center justify-between">
              <h3 className="text-sm font-bold text-slate-800">
                Classement & Relevé : {rawResultats.classe?.libelle || selectedClasseObj?.libelle || 'Classe'} — {rawResultats.session?.nom || rawResultats.session?.libelle || selectedSessionObj?.nom || selectedSessionObj?.libelle || 'Session'}
              </h3>
              <span className="text-xs text-slate-500">
                Coeff. Total : {elevesList[0]?.total_coefficients || matieresList.reduce((acc, m) => acc + Number(m.coefficient || 0), 0) || '—'}
              </span>
            </div>

            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs">
                <thead className="bg-slate-50 border-b border-slate-200/80 text-slate-600 font-semibold uppercase tracking-wider">
                  <tr>
                    <th className="px-3 py-3 w-12 text-center">Rang</th>
                    <th className="px-3 py-3">Matricule</th>
                    <th className="px-3 py-3">Élève</th>
                    {matieresList.map((m) => (
                      <th key={m.id} className="px-3 py-3 text-center">
                        <div>{m.code}</div>
                        <span className="text-[10px] text-slate-400 font-normal">c.{m.coefficient}</span>
                      </th>
                    ))}
                    <th className="px-3 py-3 text-right">Moyenne</th>
                    <th className="px-3 py-3 text-center">Mention</th>
                    <th className="px-3 py-3 text-center">Statut</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {elevesList.map((e: any, idx: number) => {
                    const el = e.eleve ?? e;
                    const eleveId = el.id ?? e.eleve_id ?? idx;
                    const moyenneVal = e.moyenne !== null && e.moyenne !== undefined ? Number(e.moyenne) : null;
                    const statutVal = e.statut || (moyenneVal !== null && moyenneVal >= 10 ? 'admis' : 'ajourne');
                    return (
                      <tr key={eleveId} className="hover:bg-slate-50/70 transition-colors">
                        <td className="px-3 py-2.5 text-center font-bold text-slate-700">
                          {e.rang ?? '—'}
                        </td>
                        <td className="px-3 py-2.5 font-mono text-slate-600">{el.matricule || '—'}</td>
                        <td className="px-3 py-2.5 font-semibold text-slate-900">
                          {el.nom} {el.prenoms}
                        </td>
                        {matieresList.map((m) => {
                          const score = e.notes?.[m.code]
                            ?? (Array.isArray(e.matieres)
                              ? e.matieres.find((em: any) => (em.matiere_id ?? em.id) === m.id || em.code === m.code)
                              : null);
                          return (
                            <td key={m.id} className="px-3 py-2.5 text-center font-mono">
                              {score ? (
                                score.absent ? (
                                  <span className="text-amber-600 font-semibold text-[10px]">ABS</span>
                                ) : score.note !== null && score.note !== undefined ? (
                                  <span
                                    className={
                                      Number(score.note) >= 10 ? 'text-slate-800' : 'text-rose-600 font-semibold'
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
                        <td className="px-3 py-2.5 text-right font-mono font-bold text-slate-900">
                          <span className={moyenneVal !== null && moyenneVal >= 10 ? 'text-emerald-700' : 'text-rose-600'}>
                            {moyenneVal !== null ? `${moyenneVal.toFixed(2)} / 20` : '—'}
                          </span>
                        </td>
                        <td className="px-3 py-2.5 text-center text-slate-600">
                          {e.mention || '—'}
                        </td>
                        <td className="px-3 py-2.5 text-center">
                          <Badge variant={statutVal === 'admis' ? 'success' : 'danger'}>
                            {String(statutVal).toUpperCase()}
                          </Badge>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
