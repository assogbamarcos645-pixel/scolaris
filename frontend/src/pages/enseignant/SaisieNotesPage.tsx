import React, { useState, useEffect, useRef } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useSearchParams, Link } from 'react-router-dom';
import {
  enseignantService,
  Evaluation,
  GrilleNoteItem,
  StatutEvaluation,
} from '../../services/enseignantService';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Spinner } from '../../components/ui/Spinner';
import { ErrorState } from '../../components/ui/ErrorState';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import {
  Award,
  Save,
  CheckCircle,
  Lock,
  ArrowLeft,
  Info,
  UserX,
} from 'lucide-react';

type NoteRowState = {
  eleve_id: number;
  valeurStr: string; // texte pour supporter virgule ou point
  absent: boolean;
  observation: string;
};

export const SaisieNotesPage: React.FC = () => {
  const [searchParams] = useSearchParams();
  const evaluationIdParam = searchParams.get('evaluation_id');
  const [selectedEvaluationId, setSelectedEvaluationId] = useState<string>(evaluationIdParam || '');

  const queryClient = useQueryClient();
  const { success, error: toastError } = useToast();

  // Liste des évaluations de l'enseignant pour le sélecteur
  const { data: evaluationsData } = useQuery({
    queryKey: ['evaluations-select'],
    queryFn: () => enseignantService.getEvaluations(),
  });

  const evaluations: Evaluation[] = evaluationsData?.data || [];

  // Données de la grille de notes
  const {
    data: grilleData,
    isLoading,
    isError,
    error,
    refetch,
  } = useQuery({
    queryKey: ['grille-notes', selectedEvaluationId],
    queryFn: () => enseignantService.getGrilleNotes(Number(selectedEvaluationId)),
    enabled: Boolean(selectedEvaluationId),
  });

  // État local de la grille
  const [lignes, setLignes] = useState<NoteRowState[]>([]);
  const [isSaving, setIsSaving] = useState(false);
  const [validationErrors, setValidationErrors] = useState<Record<number, string>>({});

  // Références d'inputs pour navigation clavier
  const inputRefs = useRef<Record<number, HTMLInputElement | null>>({});

  useEffect(() => {
    if (grilleData?.data) {
      const initial: NoteRowState[] = grilleData.data.map((item) => ({
        eleve_id: item.eleve_id,
        valeurStr: item.note?.valeur !== null && item.note?.valeur !== undefined
          ? String(item.note.valeur).replace('.', ',')
          : '',
        absent: Boolean(item.note?.absent),
        observation: item.note?.observation || '',
      }));
      setLignes(initial);
      setValidationErrors({});
    }
  }, [grilleData]);

  const bareme = grilleData?.bareme || 20;
  const statut: StatutEvaluation = grilleData?.statut || 'brouillon';
  const isVerrouille = statut === 'publiee' || statut === 'validee';

  // Parser et valider une note numérique (support virgule ou point, sur 20 ou bareme)
  const validateValue = (str: string, isAbsent: boolean): { num: number | null; error?: string } => {
    if (isAbsent) return { num: null };
    const cleaned = str.trim().replace(',', '.');
    if (cleaned === '') return { num: null };
    const num = Number(cleaned);
    if (isNaN(num)) {
      return { num: null, error: 'Note invalide (doit être numérique).' };
    }
    if (num < 0 || num > bareme) {
      return { num: null, error: `La note doit être comprise entre 0 et ${bareme}.` };
    }
    return { num };
  };

  const handleValeurChange = (index: number, val: string) => {
    const nextAbsent = val.trim() !== '' ? false : lignes[index].absent;
    const eleveId = lignes[index].eleve_id;
    setLignes((prev) =>
      prev.map((item, idx) =>
        idx === index ? { ...item, valeurStr: val, absent: nextAbsent } : item
      )
    );

    // Valider à la volée
    const res = validateValue(val, nextAbsent);
    setValidationErrors((prev) => {
      const copy = { ...prev };
      if (res.error) copy[eleveId] = res.error;
      else delete copy[eleveId];
      return copy;
    });
  };

  const handleAbsentChange = (index: number, absent: boolean) => {
    const eleveId = lignes[index].eleve_id;
    setLignes((prev) =>
      prev.map((item, idx) =>
        idx === index ? { ...item, absent, valeurStr: absent ? '' : item.valeurStr } : item
      )
    );

    setValidationErrors((prev) => {
      const copy = { ...prev };
      delete copy[eleveId];
      return copy;
    });
  };

  const handleObservationChange = (index: number, observation: string) => {
    setLignes((prev) =>
      prev.map((item, idx) => (idx === index ? { ...item, observation } : item))
    );
  };

  // Navigation clavier : Touche Entrée ou Tab
  const handleKeyDown = (e: React.KeyboardEvent<HTMLInputElement>, index: number) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      const nextIndex = e.shiftKey ? index - 1 : index + 1;
      if (nextIndex >= 0 && nextIndex < lignes.length) {
        inputRefs.current[nextIndex]?.focus();
        inputRefs.current[nextIndex]?.select();
      }
    }
  };

  // Enregistrement en lot
  const handleEnregistrerEnLot = async () => {
    // Vérifier les erreurs de validation
    let hasError = false;
    const newErrors: Record<number, string> = {};

    const notesPayload = lignes.map((ligne) => {
      const { num, error } = validateValue(ligne.valeurStr, ligne.absent);
      if (error) {
        hasError = true;
        newErrors[ligne.eleve_id] = error;
      }
      return {
        eleve_id: ligne.eleve_id,
        valeur: num,
        absent: ligne.absent,
        observation: ligne.observation || null,
      };
    });

    if (hasError) {
      setValidationErrors(newErrors);
      toastError('Veuillez corriger les notes invalides avant d\'enregistrer.');
      return;
    }

    setIsSaving(true);
    try {
      await enseignantService.saisirNotesEnMasse(Number(selectedEvaluationId), {
        notes: notesPayload,
      });
      success('Notes enregistrées avec succès en lot.');
      queryClient.invalidateQueries({ queryKey: ['grille-notes', selectedEvaluationId] });
      queryClient.invalidateQueries({ queryKey: ['dashboard-enseignant'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de l\'enregistrement des notes.');
    } finally {
      setIsSaving(false);
    }
  };

  // Valider l'évaluation
  const handleValiderEvaluation = async () => {
    if (!window.confirm('Valider définitivement les notes ? Vous ne pourrez plus les modifier directement.')) {
      return;
    }
    try {
      await enseignantService.validerEvaluation(Number(selectedEvaluationId));
      success('Évaluation validée avec succès.');
      queryClient.invalidateQueries({ queryKey: ['grille-notes', selectedEvaluationId] });
      queryClient.invalidateQueries({ queryKey: ['evaluations'] });
      queryClient.invalidateQueries({ queryKey: ['evaluations-select'] });
      queryClient.invalidateQueries({ queryKey: ['dashboard-enseignant'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la validation.');
    }
  };

  // Calculs statistiques rapides
  const notesNumeriques = lignes
    .filter((l) => l.valeurStr.trim() !== '' && !l.absent)
    .map((l) => Number(l.valeurStr.trim().replace(',', '.')))
    .filter((n) => !Number.isNaN(n) && n >= 0 && n <= bareme);
  const notesSaisies = notesNumeriques;
  const totalAbsents = lignes.filter((l) => l.absent).length;
  const moyenneCalculee = notesNumeriques.length > 0
    ? (notesNumeriques.reduce((sum, n) => sum + n, 0) / notesNumeriques.length).toFixed(2)
    : null;

  return (
    <div className="space-y-6">
      {/* En-tête */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div className="flex items-center gap-2">
            <Link to="/enseignant/evaluations" className="text-slate-400 hover:text-slate-600">
              <ArrowLeft className="w-4 h-4" />
            </Link>
            <h2 className="text-xl font-bold text-slate-900 tracking-tight">Grille de Saisie des Notes</h2>
          </div>
          <p className="text-xs text-slate-500 mt-1">
            Saisie rapide avec navigation au clavier (Entrée/Tab), virgule décimale acceptée et gestion des absents.
          </p>
        </div>

        {selectedEvaluationId && !isVerrouille && (
          <div className="flex items-center gap-2">
            <Button
              variant="outline"
              size="sm"
              onClick={handleValiderEvaluation}
              className="text-emerald-700 border-emerald-300 hover:bg-emerald-50"
            >
              <CheckCircle className="w-3.5 h-3.5" />
              Valider l'évaluation
            </Button>
            <Button
              variant="primary"
              size="sm"
              onClick={handleEnregistrerEnLot}
              isLoading={isSaving}
            >
              <Save className="w-3.5 h-3.5" />
              Enregistrer en lot
            </Button>
          </div>
        )}
      </div>

      {/* Sélecteur d'évaluation */}
      <Card>
        <div className="flex flex-col sm:flex-row sm:items-center gap-4">
          <div className="flex-1">
            <label className="block text-xs font-semibold text-slate-700 mb-1">
              Sélectionner une évaluation à renseigner
            </label>
            <select
              value={selectedEvaluationId}
              onChange={(e) => setSelectedEvaluationId(e.target.value)}
              className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Sélectionnez une évaluation...</option>
              {evaluations.map((ev) => (
                <option key={ev.id} value={ev.id}>
                  {ev.titre || `${ev.type} #${ev.id}`} — {ev.classe?.libelle} ({ev.matiere?.libelle}) · {ev.date_evaluation} [{ev.statut}]
                </option>
              ))}
            </select>
          </div>

          {selectedEvaluationId && grilleData && (
            <div className="flex items-center gap-2 pt-4 sm:pt-0">
              <Badge
                variant={
                  statut === 'publiee'
                    ? 'success'
                    : statut === 'validee'
                    ? 'info'
                    : 'warning'
                }
              >
                Statut : {statut.toUpperCase()}
              </Badge>
              <span className="text-xs font-semibold text-slate-700 bg-slate-100 px-2.5 py-1 rounded-md">
                Barème : /{bareme}
              </span>
            </div>
          )}
        </div>
      </Card>

      {/* Message de verrouillage si validée ou publiée */}
      {isVerrouille && (
        <div className="bg-amber-50 border border-amber-200 rounded-xl p-4 flex items-center gap-3">
          <Lock className="w-5 h-5 text-amber-600 shrink-0" />
          <div className="text-xs text-amber-800">
            <strong>Évaluation {statut} (Lecture seule).</strong> Les notes sont verrouillées. Seule la direction de l'établissement peut rouvrir ou modifier les notes avec un motif justificatif.
          </div>
        </div>
      )}

      {/* Grille des notes */}
      {!selectedEvaluationId ? (
        <EmptyState
          title="Aucune évaluation sélectionnée"
          description="Veuillez sélectionner une évaluation dans la liste ci-dessus pour afficher la grille de saisie."
        />
      ) : isLoading ? (
        <div className="flex justify-center py-16">
          <Spinner size="lg" />
        </div>
      ) : isError ? (
        <ErrorState
          title="Erreur lors du chargement de la grille"
          message={(error as any)?.message || 'Impossible de récupérer la liste des élèves.'}
          onRetry={() => refetch()}
        />
      ) : grilleData?.data.length === 0 ? (
        <EmptyState
          title="Aucun élève inscrit"
          description="Aucun élève actif n'a été trouvé pour la classe associée à cette évaluation."
        />
      ) : grilleData && (
        <div className="space-y-4">
          {/* Bandeau d'aide et de statistiques */}
          <div className="bg-slate-50 border border-slate-200/80 rounded-xl p-3 flex flex-wrap items-center justify-between text-xs text-slate-600 gap-2">
            <div className="flex items-center gap-1.5 text-slate-500">
              <Info className="w-4 h-4 text-primary-600" />
              <span>
                Astuce : Appuyez sur <kbd className="px-1.5 py-0.5 bg-white border border-slate-300 rounded font-mono text-[10px]">Entrée</kbd> pour passer directement à l'élève suivant.
              </span>
            </div>
            <div className="flex items-center gap-4">
              <span>Élèves évalués : <strong className="text-slate-800">{notesSaisies.length} / {lignes.length}</strong></span>
              <span>Absents : <strong className="text-amber-700">{totalAbsents}</strong></span>
              {moyenneCalculee && (
                <span>Moyenne provisoire : <strong className="text-primary-700">{moyenneCalculee} / {bareme}</strong></span>
              )}
            </div>
          </div>

          {/* Tableau Grille */}
          <div className="bg-white border border-slate-200/80 rounded-xl shadow-sm overflow-hidden">
            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs">
                <thead className="bg-slate-50 border-b border-slate-200/80 text-slate-600 font-semibold uppercase tracking-wider">
                  <tr>
                    <th className="px-4 py-3 w-12 text-center">N°</th>
                    <th className="px-4 py-3">Matricule</th>
                    <th className="px-4 py-3">Nom & Prénoms</th>
                    <th className="px-4 py-3 w-36">Note (/{bareme})</th>
                    <th className="px-4 py-3 w-28 text-center">Absent</th>
                    <th className="px-4 py-3">Observation / Appréciation</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {grilleData.data.map((item: GrilleNoteItem, idx: number) => {
                    const row = lignes[idx] || {
                      eleve_id: item.eleve_id,
                      valeurStr: '',
                      absent: false,
                      observation: '',
                    };
                    const err = validationErrors[item.eleve_id];

                    return (
                      <tr
                        key={item.eleve_id}
                        className={`hover:bg-slate-50/70 transition-colors ${
                          row.absent ? 'bg-amber-50/40 text-slate-400' : ''
                        }`}
                      >
                        <td className="px-4 py-2.5 text-center font-mono text-slate-400">
                          {idx + 1}
                        </td>
                        <td className="px-4 py-2.5 font-mono text-slate-600">
                          {item.eleve?.matricule || '—'}
                        </td>
                        <td className="px-4 py-2.5">
                          <span className={`font-semibold ${row.absent ? 'line-through text-slate-500' : 'text-slate-900'}`}>
                            {item.eleve?.nom} {item.eleve?.prenoms}
                          </span>
                        </td>
                        <td className="px-4 py-2.5">
                          <div className="space-y-1">
                            <input
                              ref={(el) => {
                                inputRefs.current[idx] = el;
                              }}
                              type="text"
                              inputMode="decimal"
                              disabled={isVerrouille || row.absent}
                              value={row.valeurStr}
                              onChange={(e) => handleValeurChange(idx, e.target.value)}
                              onKeyDown={(e) => handleKeyDown(e, idx)}
                              placeholder={row.absent ? 'ABS' : 'Note'}
                              className={`w-full px-2.5 py-1.5 text-xs font-semibold rounded-lg border text-center transition-colors ${
                                err
                                  ? 'border-red-500 bg-red-50 text-red-900 focus:ring-red-400'
                                  : row.absent
                                  ? 'border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed'
                                  : isVerrouille
                                  ? 'border-slate-200 bg-slate-50 text-slate-700'
                                  : 'border-slate-300 bg-white text-slate-900 focus:ring-primary-500 focus:border-primary-500'
                              }`}
                            />
                            {err && (
                              <p className="text-[10px] text-red-600 font-medium leading-tight">
                                {err}
                              </p>
                            )}
                          </div>
                        </td>
                        <td className="px-4 py-2.5 text-center">
                          <label className="inline-flex items-center gap-1 cursor-pointer">
                            <input
                              type="checkbox"
                              disabled={isVerrouille}
                              checked={row.absent}
                              onChange={(e) => handleAbsentChange(idx, e.target.checked)}
                              className="rounded border-slate-300 text-primary-600 focus:ring-primary-500 disabled:opacity-50"
                            />
                            <span className="text-[11px] text-slate-600">Abs</span>
                          </label>
                        </td>
                        <td className="px-4 py-2.5">
                          <input
                            type="text"
                            disabled={isVerrouille}
                            value={row.observation}
                            onChange={(e) => handleObservationChange(idx, e.target.value)}
                            placeholder="Ex : Bon travail, persévérez"
                            className="w-full px-2.5 py-1 text-xs border border-slate-200 rounded-md focus:border-primary-500 focus:ring-primary-500 disabled:bg-slate-50"
                          />
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>

            {/* Pied de tableau avec boutons d'enregistrement */}
            {!isVerrouille && (
              <div className="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                <span className="text-xs text-slate-500">
                  {lignes.length} élève(s) au total · Pensez à enregistrer avant de quitter la page.
                </span>
                <div className="flex items-center gap-2">
                  <Button
                    variant="outline"
                    size="sm"
                    onClick={handleValiderEvaluation}
                    className="text-emerald-700 border-emerald-300 hover:bg-emerald-50"
                  >
                    <CheckCircle className="w-3.5 h-3.5" />
                    Valider l'évaluation
                  </Button>
                  <Button
                    variant="primary"
                    size="sm"
                    onClick={handleEnregistrerEnLot}
                    isLoading={isSaving}
                  >
                    <Save className="w-3.5 h-3.5" />
                    Enregistrer en lot
                  </Button>
                </div>
              </div>
            )}
          </div>
        </div>
      )}
    </div>
  );
};
