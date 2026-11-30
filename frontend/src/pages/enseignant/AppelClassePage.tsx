import React, { useState, useEffect } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useSearchParams } from 'react-router-dom';
import {
  enseignantService,
  Affectation,
} from '../../services/enseignantService';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Input } from '../../components/ui/Input';
import { Spinner } from '../../components/ui/Spinner';
import { ErrorState } from '../../components/ui/ErrorState';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import {
  CalendarCheck,
  CheckCircle,
  Clock,
  UserX,
  Save,
  Users,
} from 'lucide-react';

type EleveAppelState = {
  eleve_id: number;
  statut: 'present' | 'absence' | 'retard';
  duree_minutes?: number;
  motif?: string;
};

export const AppelClassePage: React.FC = () => {
  const [searchParams] = useSearchParams();
  const queryClasseId = searchParams.get('classe_id');
  const queryMatiereId = searchParams.get('matiere_id');

  const [selectedClasseId, setSelectedClasseId] = useState<string>(queryClasseId || '');
  const [selectedMatiereId, setSelectedMatiereId] = useState<string>(queryMatiereId || '');
  const [dateAppel, setDateAppel] = useState<string>(new Date().toISOString().split('T')[0]);

  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  // Mes affectations pour le sélecteur
  const { data: affectations = [] } = useQuery<Affectation[]>({
    queryKey: ['mes-affectations'],
    queryFn: () => enseignantService.getMesAffectations(),
  });

  // Liste des élèves de la classe sélectionnée
  const {
    data: eleves = [],
    isLoading: isElevesLoading,
    isError: isElevesError,
    error: elevesError,
    refetch: refetchEleves,
  } = useQuery({
    queryKey: ['eleves-classe', selectedClasseId],
    queryFn: () => enseignantService.getElevesClasse(Number(selectedClasseId)),
    enabled: Boolean(selectedClasseId),
  });

  // État local d'appel des élèves
  const [appelStates, setAppelStates] = useState<Record<number, EleveAppelState>>({});
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    if (eleves.length > 0) {
      const init: Record<number, EleveAppelState> = {};
      eleves.forEach((e: any) => {
        init[e.id] = {
          eleve_id: e.id,
          statut: 'present',
          duree_minutes: undefined,
          motif: '',
        };
      });
      setAppelStates(init);
    }
  }, [eleves]);

  const handleStatutChange = (eleveId: number, statut: 'present' | 'absence' | 'retard') => {
    setAppelStates((prev) => ({
      ...prev,
      [eleveId]: {
        ...prev[eleveId],
        statut,
        duree_minutes: statut === 'retard' ? prev[eleveId]?.duree_minutes || 15 : undefined,
      },
    }));
  };

  const handleDureeChange = (eleveId: number, duree: number) => {
    setAppelStates((prev) => ({
      ...prev,
      [eleveId]: {
        ...prev[eleveId],
        duree_minutes: duree,
      },
    }));
  };

  const handleMotifChange = (eleveId: number, motif: string) => {
    setAppelStates((prev) => ({
      ...prev,
      [eleveId]: {
        ...prev[eleveId],
        motif,
      },
    }));
  };

  const handleMarquerTousPresents = () => {
    setAppelStates((prev) => {
      const copy = { ...prev };
      Object.keys(copy).forEach((key) => {
        const id = Number(key);
        copy[id] = {
          ...copy[id],
          statut: 'present',
          duree_minutes: undefined,
          motif: '',
        };
      });
      return copy;
    });
  };

  const handleEnregistrerAppel = async () => {
    if (!selectedClasseId) {
      toastError('Veuillez choisir une classe.');
      return;
    }

    // Filtrer uniquement les élèves marqués absents ou en retard
    const nonPresents = Object.values(appelStates).filter((s) => s.statut !== 'present');

    if (nonPresents.length === 0) {
      success('Tous les élèves sont présents. Aucun signalement d\'absence à enregistrer.');
      return;
    }

    setIsSubmitting(true);
    try {
      const payload = {
        date: dateAppel,
        matiere_id: selectedMatiereId ? Number(selectedMatiereId) : null,
        absences: nonPresents.map((item) => ({
          eleve_id: item.eleve_id,
          type: item.statut as 'absence' | 'retard',
          duree_minutes: item.statut === 'retard' ? Number(item.duree_minutes) || 15 : null,
          motif: item.motif || null,
        })),
      };

      await enseignantService.enregistrerAppel(Number(selectedClasseId), payload);
      success(`Appel validé : ${nonPresents.length} absence(s) / retard(s) enregistrés.`);
      queryClient.invalidateQueries({ queryKey: ['dashboard-enseignant'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de l\'enregistrement de l\'appel.');
    } finally {
      setIsSubmitting(false);
    }
  };

  // Classes uniques de l'enseignant
  const classesDisponibles = Array.from(new Set(affectations.map((a) => a.classe_id))).map(
    (classeId) => affectations.find((a) => a.classe_id === classeId)?.classe
  ).filter(Boolean);

  const totalAbsents = Object.values(appelStates).filter((s) => s.statut === 'absence').length;
  const totalRetards = Object.values(appelStates).filter((s) => s.statut === 'retard').length;
  const totalPresents = Object.values(appelStates).filter((s) => s.statut === 'present').length;

  return (
    <div className="space-y-6">
      {/* En-tête */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Appel de Classe</h2>
          <p className="text-xs text-slate-500 mt-1">
            Saisie rapide des présences, absences et retards en lot pour vos cours.
          </p>
        </div>

        {selectedClasseId && eleves.length > 0 && (
          <div className="flex items-center gap-2">
            <Button
              variant="outline"
              size="sm"
              onClick={handleMarquerTousPresents}
            >
              <CheckCircle className="w-3.5 h-3.5" />
              Tous Présents
            </Button>
            <Button
              variant="primary"
              size="sm"
              onClick={handleEnregistrerAppel}
              isLoading={isSubmitting}
            >
              <Save className="w-3.5 h-3.5" />
              Enregistrer l'appel
            </Button>
          </div>
        )}
      </div>

      {/* Barre de sélection de séance */}
      <Card>
        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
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
            <label className="block text-xs font-semibold text-slate-700 mb-1">Matière du cours (optionnel)</label>
            <select
              value={selectedMatiereId}
              onChange={(e) => setSelectedMatiereId(e.target.value)}
              className="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Séance générale / Toutes matières</option>
              {affectations
                .filter((a) => !selectedClasseId || a.classe_id === Number(selectedClasseId))
                .map((a) => (
                  <option key={a.id} value={a.matiere_id}>
                    {a.matiere?.libelle} ({a.matiere?.code})
                  </option>
                ))}
            </select>
          </div>

          <div>
            <Input
              label="Date de l'appel"
              type="date"
              value={dateAppel}
              onChange={(e) => setDateAppel(e.target.value)}
            />
          </div>
        </div>
      </Card>

      {/* Synthèse rapide */}
      {selectedClasseId && eleves.length > 0 && (
        <div className="bg-slate-50 border border-slate-200/80 rounded-xl p-3 flex flex-wrap items-center justify-between text-xs gap-3">
          <div className="flex items-center gap-2">
            <Users className="w-4 h-4 text-slate-500" />
            <span className="font-semibold text-slate-700">Effectif inscrit : {eleves.length}</span>
          </div>
          <div className="flex items-center gap-4">
            <span className="text-emerald-700 font-semibold">Présents : {totalPresents}</span>
            <span className="text-rose-600 font-semibold">Absents : {totalAbsents}</span>
            <span className="text-amber-700 font-semibold">Retards : {totalRetards}</span>
          </div>
        </div>
      )}

      {/* Liste des élèves pour l'appel */}
      {!selectedClasseId ? (
        <EmptyState
          title="Sélectionnez une classe"
          description="Choisissez une classe dans la barre ci-dessus pour charger la liste des élèves inscrits."
        />
      ) : isElevesLoading ? (
        <div className="flex justify-center py-16">
          <Spinner size="lg" />
        </div>
      ) : isElevesError ? (
        <ErrorState
          title="Erreur lors du chargement des élèves"
          message={(elevesError as any)?.message || 'Impossible de récupérer la liste.'}
          onRetry={() => refetchEleves()}
        />
      ) : eleves.length === 0 ? (
        <EmptyState
          title="Aucun élève inscrit"
          description="Cette classe ne contient aucun élève actif pour l'année scolaire en cours."
        />
      ) : (
        <div className="bg-white border border-slate-200/80 rounded-xl shadow-sm overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead className="bg-slate-50 border-b border-slate-200/80 text-slate-600 font-semibold uppercase tracking-wider">
                <tr>
                  <th className="px-4 py-3 w-12 text-center">N°</th>
                  <th className="px-4 py-3">Matricule</th>
                  <th className="px-4 py-3">Élève</th>
                  <th className="px-4 py-3 w-64 text-center">Statut de Présence</th>
                  <th className="px-4 py-3 w-32">Durée retard (min)</th>
                  <th className="px-4 py-3">Motif / Justification éventuelle</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {eleves.map((e: any, idx: number) => {
                  const state = appelStates[e.id] || {
                    eleve_id: e.id,
                    statut: 'present',
                    duree_minutes: undefined,
                    motif: '',
                  };

                  return (
                    <tr
                      key={e.id}
                      className={`hover:bg-slate-50/70 transition-colors ${
                        state.statut === 'absence'
                          ? 'bg-rose-50/40'
                          : state.statut === 'retard'
                          ? 'bg-amber-50/40'
                          : ''
                      }`}
                    >
                      <td className="px-4 py-2.5 text-center font-mono text-slate-400">
                        {idx + 1}
                      </td>
                      <td className="px-4 py-2.5 font-mono text-slate-600">
                        {e.matricule || '—'}
                      </td>
                      <td className="px-4 py-2.5 font-semibold text-slate-900">
                        {e.nom} {e.prenoms}
                      </td>
                      <td className="px-4 py-2.5 text-center">
                        <div className="inline-flex rounded-lg border border-slate-200 p-0.5 bg-slate-100">
                          <button
                            type="button"
                            onClick={() => handleStatutChange(e.id, 'present')}
                            className={`px-2.5 py-1 text-xs font-semibold rounded-md transition-colors ${
                              state.statut === 'present'
                                ? 'bg-emerald-600 text-white shadow-sm'
                                : 'text-slate-600 hover:text-slate-900'
                            }`}
                          >
                            Présent
                          </button>
                          <button
                            type="button"
                            onClick={() => handleStatutChange(e.id, 'absence')}
                            className={`px-2.5 py-1 text-xs font-semibold rounded-md transition-colors ${
                              state.statut === 'absence'
                                ? 'bg-rose-600 text-white shadow-sm'
                                : 'text-slate-600 hover:text-slate-900'
                            }`}
                          >
                            Absent
                          </button>
                          <button
                            type="button"
                            onClick={() => handleStatutChange(e.id, 'retard')}
                            className={`px-2.5 py-1 text-xs font-semibold rounded-md transition-colors ${
                              state.statut === 'retard'
                                ? 'bg-amber-600 text-white shadow-sm'
                                : 'text-slate-600 hover:text-slate-900'
                            }`}
                          >
                            Retard
                          </button>
                        </div>
                      </td>
                      <td className="px-4 py-2.5">
                        {state.statut === 'retard' ? (
                          <input
                            type="number"
                            min={1}
                            max={480}
                            value={state.duree_minutes || 15}
                            onChange={(ev) => handleDureeChange(e.id, Number(ev.target.value))}
                            className="w-20 px-2 py-1 text-xs border border-amber-300 bg-white rounded-md text-center focus:ring-amber-500"
                          />
                        ) : (
                          <span className="text-slate-400">—</span>
                        )}
                      </td>
                      <td className="px-4 py-2.5">
                        {state.statut !== 'present' ? (
                          <input
                            type="text"
                            value={state.motif || ''}
                            onChange={(ev) => handleMotifChange(e.id, ev.target.value)}
                            placeholder="Motif renseigné par l'élève..."
                            className="w-full px-2.5 py-1 text-xs border border-slate-200 rounded-md bg-white focus:ring-primary-500"
                          />
                        ) : (
                          <span className="text-slate-400">—</span>
                        )}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>

          {/* Pied de tableau */}
          <div className="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
            <span className="text-xs text-slate-500">
              {eleves.length} élève(s) dans la classe.
            </span>
            <div className="flex items-center gap-2">
              <Button
                variant="outline"
                size="sm"
                onClick={handleMarquerTousPresents}
              >
                <CheckCircle className="w-3.5 h-3.5" />
                Tous Présents
              </Button>
              <Button
                variant="primary"
                size="sm"
                onClick={handleEnregistrerAppel}
                isLoading={isSubmitting}
              >
                <Save className="w-3.5 h-3.5" />
                Enregistrer l'appel
              </Button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
