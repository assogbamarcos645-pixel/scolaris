import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useSearchParams, Link } from 'react-router-dom';
import {
  enseignantService,
  Evaluation,
  TypeEvaluation,
  Affectation,
} from '../../services/enseignantService';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Input } from '../../components/ui/Input';
import { Modal } from '../../components/ui/Modal';
import { Spinner } from '../../components/ui/Spinner';
import { ErrorState } from '../../components/ui/ErrorState';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import {
  Award,
  Plus,
  Trash2,
  CheckCircle,
  Clock,
  ArrowRight,
  Filter,
} from 'lucide-react';

export const EvaluationsPage: React.FC = () => {
  const [searchParams] = useSearchParams();
  const queryClasseId = searchParams.get('classe_id');
  const queryMatiereId = searchParams.get('matiere_id');

  const [selectedClasseId, setSelectedClasseId] = useState<string>(queryClasseId || '');
  const [selectedMatiereId, setSelectedMatiereId] = useState<string>(queryMatiereId || '');
  const [selectedType, setSelectedType] = useState<string>('');

  const [isModalOpen, setIsModalOpen] = useState(false);
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  // Données des affectations de l'enseignant
  const { data: affectations = [] } = useQuery<Affectation[]>({
    queryKey: ['mes-affectations'],
    queryFn: () => enseignantService.getMesAffectations(),
  });

  // Périodes de l'année scolaire
  const { data: periodes = [] } = useQuery({
    queryKey: ['periodes-courantes'],
    queryFn: () => enseignantService.getPeriodesAnneeCourante(),
  });

  // Sessions examens blancs
  const { data: sessionsExamens = [] } = useQuery({
    queryKey: ['sessions-examens-blancs'],
    queryFn: () => enseignantService.getSessionsExamensBlancs(),
  });

  // Liste des évaluations
  const {
    data: evaluationsData,
    isLoading,
    isError,
    error,
    refetch,
  } = useQuery({
    queryKey: [
      'evaluations',
      selectedClasseId,
      selectedMatiereId,
      selectedType,
    ],
    queryFn: () =>
      enseignantService.getEvaluations({
        classe_id: selectedClasseId ? Number(selectedClasseId) : undefined,
        matiere_id: selectedMatiereId ? Number(selectedMatiereId) : undefined,
        type: selectedType ? (selectedType as TypeEvaluation) : undefined,
      }),
  });

  // Formulaire d'ajout
  const [formType, setFormType] = useState<TypeEvaluation>('interrogation');
  const [formAffectationId, setFormAffectationId] = useState<string>('');
  const [formPeriodeId, setFormPeriodeId] = useState<string>('');
  const [formSessionId, setFormSessionId] = useState<string>('');
  const [formTitre, setFormTitre] = useState<string>('');
  const [formDate, setFormDate] = useState<string>(new Date().toISOString().split('T')[0]);
  const [formBareme, setFormBareme] = useState<number>(20);
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleCreateEvaluation = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!formAffectationId) {
      toastError('Veuillez sélectionner une affectation (classe et matière).');
      return;
    }

    const aff = affectations.find((a) => a.id === Number(formAffectationId));
    if (!aff) {
      toastError('Affectation invalide.');
      return;
    }

    if (formType !== 'examen_blanc' && !formPeriodeId) {
      toastError('La période est obligatoire pour les interrogations et devoirs.');
      return;
    }

    if (formType === 'examen_blanc' && !formSessionId) {
      toastError('La session d\'examen blanc est obligatoire.');
      return;
    }

    setIsSubmitting(true);
    try {
      await enseignantService.createEvaluation({
        type: formType,
        classe_id: aff.classe_id,
        matiere_id: aff.matiere_id,
        periode_id: formType !== 'examen_blanc' ? Number(formPeriodeId) : null,
        session_examen_blanc_id: formType === 'examen_blanc' ? Number(formSessionId) : null,
        titre: formTitre || null,
        date_evaluation: formDate,
        bareme: Number(formBareme) || 20,
      });

      success('Évaluation créée avec succès en statut brouillon.');
      setIsModalOpen(false);
      setFormTitre('');
      queryClient.invalidateQueries({ queryKey: ['evaluations'] });
      queryClient.invalidateQueries({ queryKey: ['dashboard-enseignant'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la création de l\'évaluation.');
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleValider = async (evaluationId: number) => {
    if (!window.confirm('Voulez-vous valider cette évaluation ? Une fois validée, les notes ne pourront plus être modifiées sans motif de la direction.')) {
      return;
    }
    try {
      await enseignantService.validerEvaluation(evaluationId);
      success('Évaluation validée avec succès.');
      queryClient.invalidateQueries({ queryKey: ['evaluations'] });
      queryClient.invalidateQueries({ queryKey: ['dashboard-enseignant'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la validation.');
    }
  };

  const handleSupprimer = async (evaluationId: number) => {
    if (!window.confirm('Confirmez-vous la suppression de cette évaluation brouillon ?')) {
      return;
    }
    try {
      await enseignantService.supprimerEvaluation(evaluationId);
      success('Évaluation supprimée.');
      queryClient.invalidateQueries({ queryKey: ['evaluations'] });
      queryClient.invalidateQueries({ queryKey: ['dashboard-enseignant'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la suppression.');
    }
  };

  const evaluationsList: Evaluation[] = evaluationsData?.data || [];

  return (
    <div className="space-y-6">
      {/* En-tête */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Gestion des Évaluations</h2>
          <p className="text-xs text-slate-500 mt-1">
            Interrogations, devoirs et examens blancs par classe et matière affectée.
          </p>
        </div>
        <Button variant="primary" size="sm" onClick={() => setIsModalOpen(true)}>
          <Plus className="w-3.5 h-3.5" />
          Nouvelle Évaluation
        </Button>
      </div>

      {/* Barre de filtres */}
      <Card>
        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Classe</label>
            <select
              value={selectedClasseId}
              onChange={(e) => setSelectedClasseId(e.target.value)}
              className="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Toutes mes classes</option>
              {Array.from(new Set(affectations.map((a) => a.classe_id))).map((classeId) => {
                const aff = affectations.find((a) => a.classe_id === classeId);
                return (
                  <option key={classeId} value={classeId}>
                    {aff?.classe?.libelle}
                  </option>
                );
              })}
            </select>
          </div>

          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Matière</label>
            <select
              value={selectedMatiereId}
              onChange={(e) => setSelectedMatiereId(e.target.value)}
              className="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Toutes mes matières</option>
              {Array.from(new Set(affectations.map((a) => a.matiere_id))).map((matiereId) => {
                const aff = affectations.find((a) => a.matiere_id === matiereId);
                return (
                  <option key={matiereId} value={matiereId}>
                    {aff?.matiere?.libelle}
                  </option>
                );
              })}
            </select>
          </div>

          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Type d'évaluation</label>
            <select
              value={selectedType}
              onChange={(e) => setSelectedType(e.target.value)}
              className="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Tous les types</option>
              <option value="interrogation">Interrogation</option>
              <option value="devoir">Devoir</option>
              <option value="examen_blanc">Examen Blanc</option>
            </select>
          </div>
        </div>
      </Card>

      {/* Liste des évaluations */}
      {isLoading ? (
        <div className="flex justify-center py-12">
          <Spinner />
        </div>
      ) : isError ? (
        <ErrorState
          title="Erreur de chargement"
          message={(error as any)?.message || 'Impossible de récupérer vos évaluations.'}
          onRetry={() => refetch()}
        />
      ) : evaluationsList.length === 0 ? (
        <EmptyState
          title="Aucune évaluation enregistrée"
          description="Créez votre première évaluation pour saisir les notes de vos élèves."
          actionLabel="Créer une évaluation"
          onAction={() => setIsModalOpen(true)}
        />
      ) : (
        <div className="bg-white border border-slate-200/80 rounded-xl shadow-sm overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead className="bg-slate-50 border-b border-slate-200/80 text-slate-600 font-semibold uppercase tracking-wider">
                <tr>
                  <th className="px-4 py-3">Titre / Type</th>
                  <th className="px-4 py-3">Classe & Matière</th>
                  <th className="px-4 py-3">Période / Session</th>
                  <th className="px-4 py-3">Date</th>
                  <th className="px-4 py-3">Barème</th>
                  <th className="px-4 py-3">Statut</th>
                  <th className="px-4 py-3 text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {evaluationsList.map((ev) => (
                  <tr key={ev.id} className="hover:bg-slate-50/70 transition-colors">
                    <td className="px-4 py-3">
                      <div className="font-semibold text-slate-900">
                        {ev.titre || `${ev.type} #${ev.id}`}
                      </div>
                      <span className="capitalize text-slate-500">{ev.type.replace('_', ' ')}</span>
                    </td>
                    <td className="px-4 py-3">
                      <div className="font-medium text-slate-800">{ev.classe?.libelle}</div>
                      <div className="text-slate-500">{ev.matiere?.libelle}</div>
                    </td>
                    <td className="px-4 py-3 text-slate-600">
                      {ev.periode?.libelle || (ev.session_examen_blanc as any)?.nom || ev.session_examen_blanc?.libelle || '—'}
                    </td>
                    <td className="px-4 py-3 text-slate-600">{ev.date_evaluation}</td>
                    <td className="px-4 py-3 font-semibold text-slate-700">/{ev.bareme}</td>
                    <td className="px-4 py-3">
                      <Badge
                        variant={
                          ev.statut === 'publiee'
                            ? 'success'
                            : ev.statut === 'validee'
                            ? 'info'
                            : 'warning'
                        }
                      >
                        {ev.statut}
                      </Badge>
                    </td>
                    <td className="px-4 py-3 text-right">
                      <div className="flex items-center justify-end gap-1.5">
                        <Link to={`/enseignant/notes?evaluation_id=${ev.id}`}>
                          <Button variant="primary" size="sm" className="text-xs">
                            <Award className="w-3 h-3" />
                            Notes
                          </Button>
                        </Link>
                        {ev.statut === 'brouillon' && (
                          <>
                            <Button
                              variant="outline"
                              size="sm"
                              className="text-emerald-700 border-emerald-300 hover:bg-emerald-50 text-xs"
                              onClick={() => handleValider(ev.id)}
                            >
                              <CheckCircle className="w-3 h-3" />
                              Valider
                            </Button>
                            <Button
                              variant="ghost"
                              size="sm"
                              className="text-red-600 hover:bg-red-50 text-xs"
                              onClick={() => handleSupprimer(ev.id)}
                            >
                              <Trash2 className="w-3 h-3" />
                            </Button>
                          </>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {/* Modal Création Évaluation */}
      <Modal
        isOpen={isModalOpen}
        onClose={() => setIsModalOpen(false)}
        title="Créer une évaluation"
        description="Enregistrez une nouvelle évaluation pour une classe et matière affectée."
      >
        <form onSubmit={handleCreateEvaluation} className="space-y-4">
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Type d'évaluation</label>
            <select
              value={formType}
              onChange={(e) => setFormType(e.target.value as TypeEvaluation)}
              className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
            >
              <option value="interrogation">Interrogation</option>
              <option value="devoir">Devoir (Max 2 par période)</option>
              <option value="examen_blanc">Examen Blanc</option>
            </select>
          </div>

          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Classe et Matière</label>
            <select
              value={formAffectationId}
              onChange={(e) => setFormAffectationId(e.target.value)}
              className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
              required
            >
              <option value="">Sélectionnez un cours...</option>
              {affectations.map((a) => (
                <option key={a.id} value={a.id}>
                  {a.classe?.libelle} — {a.matiere?.libelle} ({a.matiere?.code})
                </option>
              ))}
            </select>
          </div>

          {formType !== 'examen_blanc' ? (
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Période</label>
              <select
                value={formPeriodeId}
                onChange={(e) => setFormPeriodeId(e.target.value)}
                className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                required
              >
                <option value="">Sélectionnez la période...</option>
                {periodes.map((p: any) => (
                  <option key={p.id} value={p.id}>
                    {p.libelle}
                  </option>
                ))}
              </select>
            </div>
          ) : (
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Session Examen Blanc</label>
              <select
                value={formSessionId}
                onChange={(e) => setFormSessionId(e.target.value)}
                className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                required
              >
                <option value="">Sélectionnez la session...</option>
                {sessionsExamens.map((s: any) => (
                  <option key={s.id} value={s.id}>
                    {s.nom || s.libelle} {s.date_debut ? `(${s.date_debut})` : ''}
                  </option>
                ))}
              </select>
            </div>
          )}

          <Input
            label="Titre descriptif (optionnel)"
            placeholder="Ex : Interrogation écrite de géométrie"
            value={formTitre}
            onChange={(e) => setFormTitre(e.target.value)}
          />

          <div className="grid grid-cols-2 gap-3">
            <Input
              label="Date d'évaluation"
              type="date"
              value={formDate}
              onChange={(e) => setFormDate(e.target.value)}
              required
            />
            <Input
              label="Barème"
              type="number"
              min={1}
              max={100}
              value={formBareme}
              onChange={(e) => setFormBareme(Number(e.target.value))}
              required
            />
          </div>

          <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
            <Button variant="outline" type="button" onClick={() => setIsModalOpen(false)}>
              Annuler
            </Button>
            <Button variant="primary" type="submit" isLoading={isSubmitting}>
              Enregistrer l'évaluation
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  );
};
