import React, { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { directeurService } from '../../services/directeurService';
import { api } from '../../lib/api';
import { downloadBlob } from '../../utils/download';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Modal } from '../../components/ui/Modal';
import { Badge } from '../../components/ui/Badge';
import { useToast } from '../../components/ui/Toast';
import { Table, Column } from '../../components/ui/Table';
import { School, UserCheck, Plus, Trash2, Award, BookOpen, Edit3 } from 'lucide-react';

const SERIES_BENIN = [
  { value: '', label: 'Aucune (1er cycle : 6ème à 3ème)' },
  { value: 'A1', label: 'A1 — Lettres & Langues' },
  { value: 'A2', label: 'A2 — Lettres & Sciences Humaines' },
  { value: 'B', label: 'B — Lettres & Sciences Économiques' },
  { value: 'C', label: 'C — Mathématiques & Sciences Physiques' },
  { value: 'D', label: 'D — Mathématiques & SVT' },
  { value: 'E', label: 'E — Mathématiques & Techniques' },
  { value: 'F1', label: 'F1 — Construction Mécanique' },
  { value: 'F2', label: 'F2 — Électronique' },
  { value: 'F3', label: 'F3 — Électrotechnique' },
  { value: 'F4', label: 'F4 — Génie Civil (BTP)' },
  { value: 'EA', label: 'EA — Eau et Assainissement' },
  { value: 'G1', label: 'G1 — Techniques Administratives' },
  { value: 'G2', label: 'G2 — Comptabilité & Gestion' },
  { value: 'G3', label: 'G3 — Techniques Commerciales' },
];

export const ClassesPage: React.FC = () => {
  const [selectedClasse, setSelectedClasse] = useState<any | null>(null);
  const [isAffectationModalOpen, setIsAffectationModalOpen] = useState(false);

  const [enseignantId, setEnseignantId] = useState<number | ''>('');
  const [matiereId, setMatiereId] = useState<number | ''>('');
  const [coeffOptionnel, setCoeffOptionnel] = useState<number>(1);
  const [isPP, setIsPP] = useState<boolean>(false);
  const [isApplyingGrille, setIsApplyingGrille] = useState<boolean>(false);

  // Modal création / édition de classe (avec série)
  const [isClasseModalOpen, setIsClasseModalOpen] = useState(false);
  const [editingClasse, setEditingClasse] = useState<any | null>(null);
  const [classeLibelle, setClasseLibelle] = useState('');
  const [classeNiveauId, setClasseNiveauId] = useState<number | ''>('');
  const [classeSerie, setClasseSerie] = useState('');
  const [classeEffectifMax, setClasseEffectifMax] = useState<number | ''>(50);
  const [classeEstExamen, setClasseEstExamen] = useState(false);
  const [isSavingClasse, setIsSavingClasse] = useState(false);

  const queryClient = useQueryClient();
  const { success, error: toastError } = useToast();

  const { data: anneesData } = useQuery({
    queryKey: ['annees-scolaires'],
    queryFn: () => directeurService.getAnneesScolaires(),
  });

  const { data: niveauxData } = useQuery({
    queryKey: ['niveaux'],
    queryFn: () => directeurService.getNiveaux(),
  });

  const annees = Array.isArray(anneesData) ? anneesData : [];
  const anneeCourante = annees.find((a: any) => a.est_courante) || annees[0];
  const niveaux = Array.isArray(niveauxData) ? niveauxData : [];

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

  // Matières au programme du (niveau, série) de la classe sélectionnée
  const niveauSelectionne = niveaux.find((n: any) => Number(n.id) === Number(selectedClasse?.niveau_id));
  const rawMatieresNiveau: any[] = Array.isArray(niveauSelectionne?.matieres) ? niveauSelectionne.matieres : [];
  const matieresSerieSpecifiques = selectedClasse?.serie
    ? rawMatieresNiveau.filter((m: any) => m.pivot?.serie === selectedClasse.serie)
    : [];
  const matieresAuProgramme: any[] =
    matieresSerieSpecifiques.length > 0
      ? matieresSerieSpecifiques
      : rawMatieresNiveau.filter((m: any) => !m.pivot?.serie);
  const idsAuProgramme = new Set(matieresAuProgramme.map((m: any) => Number(m.id)));
  const autresMatieresCatalogue = matieres.filter((m: any) => !idsAuProgramme.has(Number(m.id)));
  const estMatiereHorsProgramme = Boolean(matiereId) && !idsAuProgramme.has(Number(matiereId));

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
        ajouter_au_programme: estMatiereHorsProgramme,
        coefficient: estMatiereHorsProgramme ? Number(coeffOptionnel || 1) : undefined,
      });
      success('Affectation enregistrée.');
      setIsAffectationModalOpen(false);
      setEnseignantId('');
      setMatiereId('');
      setCoeffOptionnel(1);
      setIsPP(false);
      refetchAffectations();
      queryClient.invalidateQueries({ queryKey: ['classes'] });
      queryClient.invalidateQueries({ queryKey: ['niveaux'] });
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

  const openCreateClasse = () => {
    setEditingClasse(null);
    setClasseLibelle('');
    setClasseNiveauId(niveaux[0]?.id ?? '');
    setClasseSerie('');
    setClasseEffectifMax(50);
    setClasseEstExamen(false);
    setIsClasseModalOpen(true);
  };

  const openEditClasse = (cl: any, e: React.MouseEvent) => {
    e.stopPropagation();
    setEditingClasse(cl);
    setClasseLibelle(cl.libelle || '');
    setClasseNiveauId(cl.niveau_id || cl.niveau?.id || '');
    setClasseSerie(cl.serie || '');
    setClasseEffectifMax(cl.effectif_max ?? 50);
    setClasseEstExamen(Boolean(cl.est_classe_examen));
    setIsClasseModalOpen(true);
  };

  const handleSaveClasse = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!classeLibelle.trim() || !classeNiveauId) {
      toastError('Veuillez renseigner le libellé et le niveau de la classe.');
      return;
    }
    setIsSavingClasse(true);
    try {
      if (editingClasse) {
        const updated = await directeurService.updateClasse(editingClasse.id, {
          niveau_id: Number(classeNiveauId),
          serie: classeSerie || null,
          libelle: classeLibelle.trim(),
          effectif_max: classeEffectifMax ? Number(classeEffectifMax) : null,
          est_classe_examen: classeEstExamen,
        });
        success('Classe mise à jour avec succès.');
        if (selectedClasse?.id === editingClasse.id) {
          setSelectedClasse(updated);
        }
      } else {
        if (!anneeCourante?.id) {
          toastError('Aucune année scolaire active trouvée.');
          return;
        }
        await directeurService.createClasse({
          annee_scolaire_id: Number(anneeCourante.id),
          niveau_id: Number(classeNiveauId),
          serie: classeSerie || null,
          libelle: classeLibelle.trim(),
          effectif_max: classeEffectifMax ? Number(classeEffectifMax) : null,
          est_classe_examen: classeEstExamen,
        });
        success('Classe créée avec succès.');
      }
      setIsClasseModalOpen(false);
      queryClient.invalidateQueries({ queryKey: ['classes'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de l\'enregistrement de la classe.');
    } finally {
      setIsSavingClasse(false);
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
        <div className="flex flex-wrap items-center gap-2">
          <Button
            variant="outline"
            size="sm"
            onClick={async () => {
              try {
                const res = await api.post('/niveaux/initialiser-primaire');
                success(res.data?.message || 'Cycle Primaire (CI → CM2) initialisé.');
                queryClient.invalidateQueries({ queryKey: ['niveaux'] });
              } catch (err: any) {
                toastError(err?.message || 'Erreur lors de l\'initialisation du cycle Primaire.');
              }
            }}
          >
            Cycle Primaire (CI–CM2)
          </Button>
          <Button
            variant="secondary"
            size="sm"
            onClick={handleAppliquerGrilleBenin}
            isLoading={isApplyingGrille}
          >
            <BookOpen className="w-3.5 h-3.5" />
            Appliquer grille officielle Bénin 2024
          </Button>
          <Button variant="primary" size="sm" onClick={openCreateClasse}>
            <Plus className="w-3.5 h-3.5" />
            Nouvelle Classe
          </Button>
        </div>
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
                      <button
                        type="button"
                        onClick={(e) => openEditClasse(cl, e)}
                        className="p-1 text-slate-400 hover:text-[#2329A8] rounded"
                        title="Modifier la classe"
                      >
                        <Edit3 className="w-3.5 h-3.5" />
                      </button>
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
                <div className="flex flex-wrap items-center gap-2">
                  <Button
                    variant="outline"
                    size="sm"
                    onClick={async () => {
                      try {
                        const res = await api.get(`/classes/${selectedClasse.id}/cartes-scolaires/pdf`, {
                          responseType: 'blob',
                        });
                        downloadBlob(res, `cartes-scolaires-${selectedClasse.libelle}.pdf`);
                        success('Planche de cartes scolaires PDF téléchargée.');
                      } catch (err: any) {
                        toastError(err?.message || 'Erreur lors de la génération des cartes.');
                      }
                    }}
                  >
                    Cartes scolaires PDF
                  </Button>
                  <Button variant="primary" size="sm" onClick={() => setIsAffectationModalOpen(true)}>
                    <Plus className="w-3.5 h-3.5" />
                    Nouvelle Affectation
                  </Button>
                </div>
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
              {matieresAuProgramme.length > 0 && (
                <optgroup label={`Au programme (${selectedClasse?.niveau?.libelle || ''}${selectedClasse?.serie ? ` Série ${selectedClasse.serie}` : ''})`}>
                  {matieresAuProgramme.map((mat: any) => (
                    <option key={`prog-${mat.id}`} value={mat.id}>
                      {mat.libelle}{mat.code ? ` (${mat.code})` : ''}{mat.pivot?.coefficient ? ` — Coeff. ${mat.pivot.coefficient}` : ''}
                    </option>
                  ))}
                </optgroup>
              )}
              {autresMatieresCatalogue.length > 0 && (
                <optgroup label="Autres matières du catalogue (ajout automatique au programme)">
                  {autresMatieresCatalogue.map((mat: any) => (
                    <option key={`cat-${mat.id}`} value={mat.id}>
                      {mat.libelle}{mat.code ? ` (${mat.code})` : ''}
                    </option>
                  ))}
                </optgroup>
              )}
            </select>
          </div>

          {estMatiereHorsProgramme && (
            <div className="p-3 rounded-xl bg-[#fff6e5] border border-[#EE9B29]/50 space-y-2">
              <p className="text-[11px] font-medium text-[#9c6006]">
                Cette matière sera automatiquement ajoutée au programme de {selectedClasse?.niveau?.libelle || 'ce niveau'}
                {selectedClasse?.serie ? ` (Série ${selectedClasse.serie})` : ''}.
              </p>
              <div className="flex items-center gap-2">
                <label className="text-xs font-semibold text-slate-700">Coefficient :</label>
                <input
                  type="number"
                  min={0.5}
                  max={20}
                  step={0.5}
                  value={coeffOptionnel}
                  onChange={(e) => setCoeffOptionnel(Number(e.target.value) || 1)}
                  className="w-20 px-2.5 py-1 text-xs bg-white border border-slate-300 rounded-lg"
                />
              </div>
            </div>
          )}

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
      {/* Modal Création / Édition Classe */}
      <Modal
        isOpen={isClasseModalOpen}
        onClose={() => setIsClasseModalOpen(false)}
        title={editingClasse ? `Modifier la classe ${editingClasse.libelle}` : 'Créer une nouvelle classe'}
        description="Définissez le niveau et, pour le second cycle, la série officielle (A1 à G3)."
      >
        <form onSubmit={handleSaveClasse} className="space-y-4">
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Libellé de la classe</label>
            <input
              type="text"
              required
              placeholder="Ex : Terminale D1, 3ème M1, 1ère G2..."
              value={classeLibelle}
              onChange={(e) => setClasseLibelle(e.target.value)}
              className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
            />
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Niveau</label>
              <select
                required
                value={classeNiveauId}
                onChange={(e) => setClasseNiveauId(Number(e.target.value) || '')}
                className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
              >
                <option value="">Sélectionner un niveau...</option>
                {niveaux.map((n: any) => (
                  <option key={n.id} value={n.id}>{n.libelle}</option>
                ))}
              </select>
            </div>

            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Série (2nd cycle / Lycée)</label>
              <select
                value={classeSerie}
                onChange={(e) => setClasseSerie(e.target.value)}
                className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
              >
                {SERIES_BENIN.map((s) => (
                  <option key={s.value} value={s.value}>{s.label}</option>
                ))}
              </select>
            </div>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Effectif maximum</label>
              <input
                type="number"
                min={1}
                max={200}
                value={classeEffectifMax}
                onChange={(e) => setClasseEffectifMax(Number(e.target.value) || '')}
                className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
              />
            </div>

            <label className="inline-flex items-center gap-2 text-xs font-medium text-slate-700 pt-4 cursor-pointer">
              <input
                type="checkbox"
                checked={classeEstExamen}
                onChange={(e) => setClasseEstExamen(e.target.checked)}
                className="rounded text-primary-600"
              />
              Classe d&apos;examen (BEPC / BAC)
            </label>
          </div>

          <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
            <Button type="button" variant="outline" onClick={() => setIsClasseModalOpen(false)}>Annuler</Button>
            <Button type="submit" variant="primary" isLoading={isSavingClasse}>
              {editingClasse ? 'Mettre à jour' : 'Créer la classe'}
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  );
};
