import React, { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { directeurService } from '../../services/directeurService';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Modal } from '../../components/ui/Modal';
import { Badge } from '../../components/ui/Badge';
import { useToast } from '../../components/ui/Toast';
import { Table, Column } from '../../components/ui/Table';
import { School, UserCheck, Plus, Trash2, Award, BookOpen } from 'lucide-react';

export const ClassesPage: React.FC = () => {
  const [selectedClasse, setSelectedClasse] = useState<any | null>(null);
  const [isAffectationModalOpen, setIsAffectationModalOpen] = useState(false);

  const [enseignantId, setEnseignantId] = useState<number | ''>('');
  const [matiereId, setMatiereId] = useState<number | ''>('');
  const [isPP, setIsPP] = useState<boolean>(false);
  const [isApplyingGrille, setIsApplyingGrille] = useState<boolean>(false);

  const queryClient = useQueryClient();
  const { success, error: toastError } = useToast();

  const { data: classesData, isLoading: loadingClasses } = useQuery({
    queryKey: ['classes'],
    queryFn: () => directeurService.getClasses(),
  });

  const { data: enseignantsData } = useQuery({
    queryKey: ['enseignants'],
    queryFn: () => directeurService.getEnseignants(),
  });

  const { data: matieresData } = useQuery({
    queryKey: ['matieres'],
    queryFn: () => directeurService.getMatieres(),
  });

  const { data: affectationsData, refetch: refetchAffectations } = useQuery({
    queryKey: ['affectations', selectedClasse?.id],
    queryFn: () => directeurService.getAffectations({ classe_id: selectedClasse?.id }),
    enabled: !!selectedClasse,
  });

  const classes = classesData || [];
  const enseignants = enseignantsData || [];
  const matieres = matieresData || [];
  const affectations = affectationsData || [];

  const handleCreateAffectation = async () => {
    if (!selectedClasse || !enseignantId || !matiereId) {
      toastError('Veuillez sélectionner un enseignant et une matière.');
      return;
    }
    try {
      await directeurService.createAffectation({
        annee_scolaire_id: selectedClasse.annee_scolaire_id,
        classe_id: selectedClasse.id,
        enseignant_id: Number(enseignantId),
        matiere_id: Number(matiereId),
        est_professeur_principal: isPP,
      });
      success('Affectation enregistrée.');
      setIsAffectationModalOpen(false);
      setEnseignantId('');
      setMatiereId('');
      setIsPP(false);
      refetchAffectations();
      queryClient.invalidateQueries({ queryKey: ['classes'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de l\'affectation.');
    }
  };

  const handleDeleteAffectation = async (affectationId: number) => {
    if (!window.confirm('Supprimer cette affectation ?')) return;
    try {
      await directeurService.deleteAffectation(affectationId);
      success('Affectation retirée.');
      refetchAffectations();
      queryClient.invalidateQueries({ queryKey: ['classes'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la suppression.');
    }
  };

  const handleAppliquerGrilleBenin = async () => {
    if (!window.confirm('Appliquer la grille officielle des coefficients du Bénin (6ème à Terminale, 14 séries : A1, A2, B, C, D, E, F1 à F4, EA, G1 à G3) à votre établissement ?')) {
      return;
    }
    setIsApplyingGrille(true);
    try {
      const res = await directeurService.appliquerGrilleBenin2024();
      const stats = res?.data;
      success(
        `Grille officielle Bénin appliquée (${stats?.niveaux_count || 7} niveaux, ${stats?.series_count || 14} séries, ${stats?.matieres_count || 29} matières, ${stats?.coefficients_count || 0} coefficients).`
      );
      queryClient.invalidateQueries({ queryKey: ['matieres'] });
      queryClient.invalidateQueries({ queryKey: ['classes'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de l\'application de la grille officielle.');
    } finally {
      setIsApplyingGrille(false);
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Classes, Enseignants & Affectations</h2>
          <p className="text-xs text-slate-500 mt-1">
            Structures pédagogiques, 14 séries (A1, A2, B, C, D, E, F1–F4, EA, G1–G3) et coefficients officiels MESTFP 2024.
          </p>
        </div>
        <Button
          variant="secondary"
          size="sm"
          onClick={handleAppliquerGrilleBenin}
          isLoading={isApplyingGrille}
        >
          <BookOpen className="w-3.5 h-3.5" />
          Appliquer grille officielle Bénin 2024
        </Button>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Liste des classes */}
        <div className="lg:col-span-1 space-y-3">
          <h3 className="text-xs font-bold text-slate-800 uppercase tracking-wider">Classes de l'établissement</h3>
          <div className="space-y-2">
            {classes.map((cl: any) => {
              const isSelected = selectedClasse?.id === cl.id;
              return (
                <div
                  key={cl.id}
                  onClick={() => setSelectedClasse(cl)}
                  className={`p-3.5 rounded-xl border cursor-pointer transition-all ${
                    isSelected
                      ? 'bg-primary-50 border-primary-300 shadow-xs'
                      : 'bg-white border-slate-200 hover:border-slate-300'
                  }`}
                >
                  <div className="flex items-center justify-between gap-1.5">
                    <span className="font-bold text-sm text-slate-900">{cl.libelle}</span>
                    <div className="flex items-center gap-1">
                      {cl.serie && (
                        <Badge variant="warning" size="sm">Série {cl.serie}</Badge>
                      )}
                      <Badge variant={isSelected ? 'info' : 'neutral'} size="sm">
                        {cl.niveau?.libelle || 'Niveau'}
                      </Badge>
                    </div>
                  </div>
                  {cl.professeur_principal ? (
                    <div className="flex items-center gap-1.5 mt-2 text-xs text-primary-800 font-medium">
                      <Award className="w-3.5 h-3.5 text-primary-600" />
                      <span>PP : {cl.professeur_principal.nom} {cl.professeur_principal.prenoms}</span>
                    </div>
                  ) : (
                    <span className="block mt-2 text-[11px] text-slate-400 italic">Aucun prof. principal</span>
                  )}
                </div>
              );
            })}
          </div>
        </div>

        {/* Détail de la classe sélectionnée */}
        <div className="lg:col-span-2">
          {selectedClasse ? (
            <Card
              title={`Affectations - ${selectedClasse.libelle}`}
              subtitle="Enseignants affectés et matières dispensées"
              action={
                <Button variant="primary" size="sm" onClick={() => setIsAffectationModalOpen(true)}>
                  <Plus className="w-3.5 h-3.5" />
                  Nouvelle Affectation
                </Button>
              }
            >
              <div className="space-y-3">
                {affectations.length === 0 ? (
                  <p className="text-xs text-slate-400 py-6 text-center italic">
                    Aucun enseignant affecté à cette classe pour le moment.
                  </p>
                ) : (
                  affectations.map((aff: any) => (
                    <div
                      key={aff.id}
                      className="p-3 bg-white border border-slate-200 rounded-xl flex items-center justify-between text-xs"
                    >
                      <div>
                        <span className="font-bold text-slate-900">
                          {aff.enseignant?.nom} {aff.enseignant?.prenoms}
                        </span>
                        <div className="flex items-center gap-2 mt-0.5 text-slate-500">
                          <span>Matière : <strong className="text-slate-700">{aff.matiere?.libelle}</strong></span>
                          {aff.est_professeur_principal && (
                            <Badge variant="success" size="sm">Professeur Principal</Badge>
                          )}
                        </div>
                      </div>

                      <Button
                        variant="ghost"
                        size="sm"
                        className="text-red-600 hover:bg-red-50"
                        onClick={() => handleDeleteAffectation(aff.id)}
                      >
                        <Trash2 className="w-3.5 h-3.5" />
                      </Button>
                    </div>
                  ))
                )}
              </div>
            </Card>
          ) : (
            <div className="h-64 border-2 border-dashed border-slate-200 rounded-2xl flex items-center justify-center text-xs text-slate-400">
              Sélectionnez une classe à gauche pour afficher et gérer ses affectations.
            </div>
          )}
        </div>
      </div>

      {/* Modal Affectation */}
      <Modal
        isOpen={isAffectationModalOpen}
        onClose={() => setIsAffectationModalOpen(false)}
        title={`Affecter un enseignant à ${selectedClasse?.libelle}`}
        description="Associez un enseignant et une matière à cette classe."
      >
        <div className="space-y-4">
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Enseignant</label>
            <select
              value={enseignantId}
              onChange={(e) => setEnseignantId(Number(e.target.value) || '')}
              className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Sélectionner un enseignant...</option>
              {enseignants.map((ens: any) => (
                <option key={ens.id} value={ens.id}>{ens.nom} {ens.prenoms}</option>
              ))}
            </select>
          </div>

          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Matière</label>
            <select
              value={matiereId}
              onChange={(e) => setMatiereId(Number(e.target.value) || '')}
              className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Sélectionner une matière...</option>
              {matieres.map((mat: any) => (
                <option key={mat.id} value={mat.id}>
                  {mat.libelle}{mat.code ? ` (${mat.code})` : ''}{mat.coefficient ? ` — Coeff. ${mat.coefficient}` : ''}
                </option>
              ))}
            </select>
          </div>

          <div className="flex items-center gap-2 pt-1">
            <input
              type="checkbox"
              id="is_pp"
              checked={isPP}
              onChange={(e) => setIsPP(e.target.checked)}
              className="rounded text-primary-600 focus:ring-primary-500"
            />
            <label htmlFor="is_pp" className="text-xs font-medium text-slate-700">
              Désigner comme Professeur Principal de la classe
            </label>
          </div>

          <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
            <Button variant="outline" onClick={() => setIsAffectationModalOpen(false)}>Annuler</Button>
            <Button variant="primary" onClick={handleCreateAffectation}>Enregistrer l'affectation</Button>
          </div>
        </div>
      </Modal>
    </div>
  );
};
