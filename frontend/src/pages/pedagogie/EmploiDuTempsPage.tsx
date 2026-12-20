import React, { useState, useMemo, useEffect } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useAuth } from '../../context/AuthContext';
import { ROLES_ENCADREMENT } from '../../types';
import {
  viePedagogiqueService,
  CreneauEdt,
  CahierTexteEntry,
} from '../../services/viePedagogiqueService';
import { directeurService } from '../../services/directeurService';
import { enseignantService } from '../../services/enseignantService';
import { parentService, EnfantSummary } from '../../services/parentService';
import { EnfantSelector } from '../../components/parent/EnfantSelector';
import { HeroBanner } from '../../components/dashboard/DashboardWidgets';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Modal } from '../../components/ui/Modal';
import { Input } from '../../components/ui/Input';
import { Spinner } from '../../components/ui/Spinner';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import { formatDate } from '../../utils/formatters';
import { Calendar, BookOpen, Plus, Trash2, Clock, MapPin, User, Wand2 } from 'lucide-react';
import { api } from '../../lib/api';

const JOURS = [
  { id: 1, label: 'Lundi' },
  { id: 2, label: 'Mardi' },
  { id: 3, label: 'Mercredi' },
  { id: 4, label: 'Jeudi' },
  { id: 5, label: 'Vendredi' },
  { id: 6, label: 'Samedi' },
];

export const EmploiDuTempsPage: React.FC = () => {
  const { user, hasPermission } = useAuth();
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const isEncadrement = Boolean(user && ROLES_ENCADREMENT.includes(user.role));
  const isEnseignant = user?.role === 'enseignant';
  const isParent = user?.role === 'parent';
  const canEditEdt = isEncadrement && hasPermission('classes.gerer', 'pedagogie.gerer');
  const canEditCahier = isEnseignant || (isEncadrement && hasPermission('pedagogie.gerer'));

  const [activeTab, setActiveTab] = useState<'edt' | 'cahier'>('edt');
  const [selectedClasseId, setSelectedClasseId] = useState<string>('');
  const [selectedEnfantId, setSelectedEnfantId] = useState<number | null>(null);
  const [devoirsSeulement, setDevoirsSeulement] = useState(false);

  // Modales
  const [isEdtModalOpen, setIsEdtModalOpen] = useState(false);
  const [isCahierModalOpen, setIsCahierModalOpen] = useState(false);
  const [saving, setSaving] = useState(false);

  // Form créneau
  const [edtForm, setEdtForm] = useState({
    classe_id: '',
    matiere_id: '',
    enseignant_id: '',
    jour_semaine: '1',
    heure_debut: '08:00',
    heure_fin: '10:00',
    salle: '',
  });

  // Form cahier de texte
  const [cahierForm, setCahierForm] = useState({
    classe_id: '',
    matiere_id: '',
    date_seance: new Date().toISOString().split('T')[0],
    titre: '',
    contenu: '',
    devoirs: '',
    date_limite_devoir: '',
  });

  // Listes auxiliaires pour les formulaires
  const { data: classesList = [] } = useQuery<any[]>({
    queryKey: ['edt-classes'],
    queryFn: () => directeurService.getClasses(),
    enabled: isEncadrement,
  });

  const { data: matieresList = [] } = useQuery<any[]>({
    queryKey: ['edt-matieres'],
    queryFn: () => directeurService.getMatieres(),
    enabled: isEncadrement,
  });

  const { data: enseignantsList = [] } = useQuery<any[]>({
    queryKey: ['edt-enseignants'],
    queryFn: () => directeurService.getEnseignants(),
    enabled: canEditEdt,
  });

  const { data: mesAffectations = [] } = useQuery<any[]>({
    queryKey: ['edt-mes-affectations'],
    queryFn: () => enseignantService.getMesAffectations(),
    enabled: isEnseignant,
  });

  const { data: parentDashboard } = useQuery({
    queryKey: ['edt-parent-enfants'],
    queryFn: () => parentService.getDashboard(),
    enabled: isParent,
  });

  const enfantsParent: EnfantSummary[] = parentDashboard?.enfants || [];

  useEffect(() => {
    if (isParent && enfantsParent.length > 0 && selectedEnfantId === null) {
      setSelectedEnfantId(enfantsParent[0].eleve_id);
    }
  }, [isParent, enfantsParent, selectedEnfantId]);

  const { data: creneaux = [], isLoading: loadingEdt } = useQuery<CreneauEdt[]>({
    queryKey: ['emploi-du-temps', selectedClasseId, selectedEnfantId],
    queryFn: () =>
      viePedagogiqueService.getEmploiDuTemps({
        ...(selectedClasseId ? { classe_id: Number(selectedClasseId) } : {}),
        ...(isParent && selectedEnfantId ? { eleve_id: selectedEnfantId } : {}),
      }),
    enabled: !isParent || selectedEnfantId !== null || enfantsParent.length === 0,
  });

  const { data: cahierEntries = [], isLoading: loadingCahier } = useQuery<CahierTexteEntry[]>({
    queryKey: ['cahier-texte', selectedClasseId, selectedEnfantId, devoirsSeulement],
    queryFn: () =>
      viePedagogiqueService.getCahierTexte({
        ...(selectedClasseId ? { classe_id: Number(selectedClasseId) } : {}),
        ...(isParent && selectedEnfantId ? { eleve_id: selectedEnfantId } : {}),
        devoirs_seulement: devoirsSeulement,
      }),
    enabled: !isParent || selectedEnfantId !== null || enfantsParent.length === 0,
  });

  const creneauxParJour = useMemo(() => {
    const map: Record<number, CreneauEdt[]> = { 1: [], 2: [], 3: [], 4: [], 5: [], 6: [] };
    for (const c of creneaux) {
      if (!map[c.jour_semaine]) map[c.jour_semaine] = [];
      map[c.jour_semaine].push(c);
    }
    return map;
  }, [creneaux]);

  const handleSaveCreneau = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!edtForm.classe_id || !edtForm.matiere_id) {
      toastError('Veuillez sélectionner une classe et une matière.');
      return;
    }
    setSaving(true);
    try {
      await viePedagogiqueService.createCreneau({
        classe_id: Number(edtForm.classe_id),
        matiere_id: Number(edtForm.matiere_id),
        enseignant_id: edtForm.enseignant_id ? Number(edtForm.enseignant_id) : null,
        jour_semaine: Number(edtForm.jour_semaine),
        heure_debut: edtForm.heure_debut,
        heure_fin: edtForm.heure_fin,
        salle: edtForm.salle || undefined,
      });
      success('Créneau ajouté à l\'emploi du temps.');
      setIsEdtModalOpen(false);
      queryClient.invalidateQueries({ queryKey: ['emploi-du-temps'] });
    } catch (err: any) {
      toastError(err?.message || 'Impossible d\'ajouter ce créneau.');
    } finally {
      setSaving(false);
    }
  };

  const handleDeleteCreneau = async (id: number) => {
    try {
      await viePedagogiqueService.deleteCreneau(id);
      success('Créneau supprimé.');
      queryClient.invalidateQueries({ queryKey: ['emploi-du-temps'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de la suppression.');
    }
  };

  const handleSaveCahier = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!cahierForm.classe_id || !cahierForm.matiere_id || !cahierForm.titre.trim() || !cahierForm.contenu.trim()) {
      toastError('Veuillez renseigner la classe, la matière, le titre et le contenu.');
      return;
    }
    setSaving(true);
    try {
      await viePedagogiqueService.createCahierTexte({
        classe_id: Number(cahierForm.classe_id),
        matiere_id: Number(cahierForm.matiere_id),
        date_seance: cahierForm.date_seance,
        titre: cahierForm.titre.trim(),
        contenu: cahierForm.contenu.trim(),
        devoirs: cahierForm.devoirs.trim() || undefined,
        date_limite_devoir: cahierForm.date_limite_devoir || undefined,
        publie: true,
      });
      success('Séance publiée dans le cahier de texte.');
      setIsCahierModalOpen(false);
      setCahierForm((prev) => ({ ...prev, titre: '', contenu: '', devoirs: '', date_limite_devoir: '' }));
      queryClient.invalidateQueries({ queryKey: ['cahier-texte'] });
    } catch (err: any) {
      toastError(err?.message || 'Impossible d\'enregistrer cette séance.');
    } finally {
      setSaving(false);
    }
  };

  const handleDeleteCahier = async (id: number) => {
    try {
      await viePedagogiqueService.deleteCahierTexte(id);
      success('Séance supprimée.');
      queryClient.invalidateQueries({ queryKey: ['cahier-texte'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de la suppression.');
    }
  };

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Organisation Pédagogique"
        title="Emploi du temps & Cahier de texte"
        subtitle="Grille hebdomadaire avec détection automatique des conflits, séances de cours et devoirs à faire."
        actions={
          <>
            {canEditEdt && activeTab === 'edt' && (
              <>
                {selectedClasseId && (
                  <Button
                    variant="outline"
                    size="sm"
                    isLoading={saving}
                    onClick={async () => {
                      setSaving(true);
                      try {
                        const res = await api.post('/emploi-du-temps/generer-auto', {
                          classe_id: Number(selectedClasseId),
                        });
                        success(res.data?.message || 'Emploi du temps généré automatiquement.');
                        queryClient.invalidateQueries({ queryKey: ['emploi-du-temps'] });
                      } catch (err: any) {
                        toastError(err?.message || 'Génération automatique impossible.');
                      } finally {
                        setSaving(false);
                      }
                    }}
                  >
                    <Wand2 className="w-3.5 h-3.5 text-[#355CF5]" />
                    Générer automatiquement
                  </Button>
                )}
                <Button
                  size="sm"
                  onClick={() => setIsEdtModalOpen(true)}
                  className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
                >
                  <Plus className="w-4 h-4" />
                  Ajouter un créneau
                </Button>
              </>
            )}
            {canEditCahier && activeTab === 'cahier' && (
              <Button
                size="sm"
                onClick={() => setIsCahierModalOpen(true)}
                className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
              >
                <Plus className="w-4 h-4" />
                Nouvelle séance / devoir
              </Button>
            )}
          </>
        }
        footer={
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div className="flex items-center gap-1.5" role="tablist">
              <button
                type="button"
                role="tab"
                aria-selected={activeTab === 'edt'}
                onClick={() => setActiveTab('edt')}
                className={`inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                  activeTab === 'edt'
                    ? 'bg-[#2329A8] text-white'
                    : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'
                }`}
              >
                <Calendar className="w-3.5 h-3.5" />
                Emploi du temps ({creneaux.length})
              </button>
              <button
                type="button"
                role="tab"
                aria-selected={activeTab === 'cahier'}
                onClick={() => setActiveTab('cahier')}
                className={`inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                  activeTab === 'cahier'
                    ? 'bg-[#2329A8] text-white'
                    : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'
                }`}
              >
                <BookOpen className="w-3.5 h-3.5" />
                Cahier de texte &amp; Devoirs ({cahierEntries.length})
              </button>
            </div>

            <div className="flex items-center gap-2">
              {isParent && enfantsParent.length > 0 && selectedEnfantId !== null && (
                <EnfantSelector
                  enfants={enfantsParent}
                  selectedEnfantId={selectedEnfantId}
                  onSelectEnfant={setSelectedEnfantId}
                />
              )}
              {isEncadrement && classesList.length > 0 && (
                <select
                  aria-label="Filtrer par classe"
                  value={selectedClasseId}
                  onChange={(e) => setSelectedClasseId(e.target.value)}
                  className="h-8 px-2.5 rounded-lg text-xs border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b] text-[#181b2e] dark:text-[#eef1fb]"
                >
                  <option value="">Toutes les classes</option>
                  {classesList.map((c: any) => (
                    <option key={c.id} value={c.id}>
                      {c.libelle}
                    </option>
                  ))}
                </select>
              )}
              {activeTab === 'cahier' && (
                <label className="inline-flex items-center gap-1.5 text-xs text-[#5a607a] dark:text-[#9aa3c7] cursor-pointer">
                  <input
                    type="checkbox"
                    checked={devoirsSeulement}
                    onChange={(e) => setDevoirsSeulement(e.target.checked)}
                    className="rounded border-[#e5d8d0]"
                  />
                  Devoirs uniquement
                </label>
              )}
            </div>
          </div>
        }
      />

      {activeTab === 'edt' ? (
        loadingEdt ? (
          <div className="py-16 flex justify-center">
            <Spinner size="lg" label="Chargement de l'emploi du temps..." />
          </div>
        ) : creneaux.length === 0 ? (
          <EmptyState
            title="Aucun créneau programmé"
            description="L'emploi du temps n'a pas encore été renseigné pour cette sélection."
          />
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            {JOURS.map((jour) => {
              const list = creneauxParJour[jour.id] || [];
              return (
                <Card
                  key={jour.id}
                  title={jour.label}
                  subtitle={`${list.length} séance(s)`}
                >
                  {list.length === 0 ? (
                    <p className="text-xs text-[#848aa3] py-4 text-center">Aucun cours programmé</p>
                  ) : (
                    <div className="space-y-2.5">
                      {list.map((c) => (
                        <div
                          key={c.id}
                          className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] border border-[#e5d8d0] dark:border-[#252d5c] border-l-[3px] border-l-[#355CF5] space-y-1"
                        >
                          <div className="flex items-start justify-between gap-2">
                            <span className="text-xs font-bold text-[#181b2e] dark:text-white">
                              {c.matiere_libelle}
                            </span>
                            <div className="flex items-center gap-1.5">
                              <Badge variant="info" size="sm">
                                {c.classe_libelle}
                              </Badge>
                              {canEditEdt && (
                                <button
                                  type="button"
                                  onClick={() => handleDeleteCreneau(c.id)}
                                  className="text-[#848aa3] hover:text-[#FF6624]"
                                  title="Supprimer ce créneau"
                                >
                                  <Trash2 className="w-3.5 h-3.5" />
                                </button>
                              )}
                            </div>
                          </div>
                          <div className="flex flex-wrap items-center gap-3 text-[11px] text-[#5a607a] dark:text-[#9aa3c7]">
                            <span className="inline-flex items-center gap-1 font-semibold text-[#2329A8] dark:text-[#8aa4ff]">
                              <Clock className="w-3 h-3" />
                              {c.heure_debut} - {c.heure_fin}
                            </span>
                            {c.salle && (
                              <span className="inline-flex items-center gap-1">
                                <MapPin className="w-3 h-3 text-[#FF6624]" />
                                {c.salle}
                              </span>
                            )}
                            {c.enseignant_nom && (
                              <span className="inline-flex items-center gap-1">
                                <User className="w-3 h-3 text-[#EE9B29]" />
                                {c.enseignant_nom}
                              </span>
                            )}
                          </div>
                        </div>
                      ))}
                    </div>
                  )}
                </Card>
              );
            })}
          </div>
        )
      ) : loadingCahier ? (
        <div className="py-16 flex justify-center">
          <Spinner size="lg" label="Chargement du cahier de texte..." />
        </div>
      ) : cahierEntries.length === 0 ? (
        <EmptyState
          title="Cahier de texte vide"
          description="Aucune séance ou devoir publié pour le moment."
        />
      ) : (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          {cahierEntries.map((ct) => (
            <Card key={ct.id}>
              <div className="space-y-3">
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <div className="flex items-center gap-2 flex-wrap">
                      <Badge variant="info" size="sm">{ct.matiere_libelle}</Badge>
                      <Badge variant="neutral" size="sm">{ct.classe_libelle}</Badge>
                      <span className="text-[11px] text-[#5a607a] dark:text-[#9aa3c7]">
                        {formatDate(ct.date_seance)}
                      </span>
                    </div>
                    <h3 className="font-display text-sm font-bold text-[#181b2e] dark:text-white mt-1.5">
                      {ct.titre}
                    </h3>
                  </div>
                  {canEditCahier && (
                    <button
                      type="button"
                      onClick={() => handleDeleteCahier(ct.id)}
                      className="text-[#848aa3] hover:text-[#FF6624]"
                      title="Supprimer cette séance"
                    >
                      <Trash2 className="w-4 h-4" />
                    </button>
                  )}
                </div>

                <p className="text-xs text-[#4e546d] dark:text-[#c7d0f0] whitespace-pre-line">
                  {ct.contenu}
                </p>

                {ct.devoirs && (
                  <div className="p-3 rounded-xl bg-[#fff6e5] dark:bg-[#2a2112] border border-[#EE9B29]/40 space-y-1">
                    <div className="flex items-center justify-between text-[11px] font-bold text-[#9c6006] dark:text-[#EE9B29]">
                      <span>Devoir à faire</span>
                      {ct.date_limite_devoir && (
                        <span>Pour le {formatDate(ct.date_limite_devoir)}</span>
                      )}
                    </div>
                    <p className="text-xs text-[#181b2e] dark:text-[#eef1fb] whitespace-pre-line">
                      {ct.devoirs}
                    </p>
                  </div>
                )}

                {ct.enseignant_nom && (
                  <p className="text-[11px] text-[#848aa3]">Enseignant : {ct.enseignant_nom}</p>
                )}
              </div>
            </Card>
          ))}
        </div>
      )}

      {/* Modal ajout créneau EDT */}
      <Modal
        isOpen={isEdtModalOpen}
        onClose={() => setIsEdtModalOpen(false)}
        title="Ajouter un créneau à l'emploi du temps"
      >
        <form onSubmit={handleSaveCreneau} className="space-y-4">
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold mb-1">Classe *</label>
              <select
                required
                value={edtForm.classe_id}
                onChange={(e) => setEdtForm({ ...edtForm, classe_id: e.target.value })}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                <option value="">Sélectionner...</option>
                {classesList.map((c: any) => (
                  <option key={c.id} value={c.id}>{c.libelle}</option>
                ))}
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Matière *</label>
              <select
                required
                value={edtForm.matiere_id}
                onChange={(e) => setEdtForm({ ...edtForm, matiere_id: e.target.value })}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                <option value="">Sélectionner...</option>
                {matieresList.map((m: any) => (
                  <option key={m.id} value={m.id}>{m.libelle}</option>
                ))}
              </select>
            </div>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold mb-1">Enseignant</label>
              <select
                value={edtForm.enseignant_id}
                onChange={(e) => setEdtForm({ ...edtForm, enseignant_id: e.target.value })}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                <option value="">Optionnel</option>
                {enseignantsList.map((ens: any) => (
                  <option key={ens.id} value={ens.id}>
                    {ens.prenoms} {ens.nom}
                  </option>
                ))}
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Jour *</label>
              <select
                value={edtForm.jour_semaine}
                onChange={(e) => setEdtForm({ ...edtForm, jour_semaine: e.target.value })}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                {JOURS.map((j) => (
                  <option key={j.id} value={j.id}>{j.label}</option>
                ))}
              </select>
            </div>
          </div>

          <div className="grid grid-cols-3 gap-3">
            <Input
              label="Début *"
              type="time"
              value={edtForm.heure_debut}
              onChange={(e) => setEdtForm({ ...edtForm, heure_debut: e.target.value })}
              required
            />
            <Input
              label="Fin *"
              type="time"
              value={edtForm.heure_fin}
              onChange={(e) => setEdtForm({ ...edtForm, heure_fin: e.target.value })}
              required
            />
            <Input
              label="Salle"
              placeholder="Salle 101"
              value={edtForm.salle}
              onChange={(e) => setEdtForm({ ...edtForm, salle: e.target.value })}
            />
          </div>

          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setIsEdtModalOpen(false)}>
              Annuler
            </Button>
            <Button type="submit" isLoading={saving}>
              Enregistrer le créneau
            </Button>
          </div>
        </form>
      </Modal>

      {/* Modal nouvelle séance cahier de texte */}
      <Modal
        isOpen={isCahierModalOpen}
        onClose={() => setIsCahierModalOpen(false)}
        title="Nouvelle séance au cahier de texte"
      >
        <form onSubmit={handleSaveCahier} className="space-y-4">
          {isEnseignant ? (
            <div>
              <label className="block text-xs font-semibold mb-1">Classe &amp; Matière affectée *</label>
              <select
                required
                value={cahierForm.classe_id && cahierForm.matiere_id ? `${cahierForm.classe_id}:${cahierForm.matiere_id}` : ''}
                onChange={(e) => {
                  const [cId, mId] = e.target.value.split(':');
                  setCahierForm({ ...cahierForm, classe_id: cId || '', matiere_id: mId || '' });
                }}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                <option value="">Sélectionner une affectation...</option>
                {mesAffectations.map((a: any) => (
                  <option key={a.id} value={`${a.classe_id}:${a.matiere_id}`}>
                    {a.classe?.libelle || a.classe_libelle} — {a.matiere?.libelle || a.matiere_libelle}
                  </option>
                ))}
              </select>
            </div>
          ) : (
            <div className="grid grid-cols-2 gap-3">
              <div>
                <label className="block text-xs font-semibold mb-1">Classe *</label>
                <select
                  required
                  value={cahierForm.classe_id}
                  onChange={(e) => setCahierForm({ ...cahierForm, classe_id: e.target.value })}
                  className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
                >
                  <option value="">Sélectionner...</option>
                  {classesList.map((c: any) => (
                    <option key={c.id} value={c.id}>{c.libelle}</option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-xs font-semibold mb-1">Matière *</label>
                <select
                  required
                  value={cahierForm.matiere_id}
                  onChange={(e) => setCahierForm({ ...cahierForm, matiere_id: e.target.value })}
                  className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
                >
                  <option value="">Sélectionner...</option>
                  {matieresList.map((m: any) => (
                    <option key={m.id} value={m.id}>{m.libelle}</option>
                  ))}
                </select>
              </div>
            </div>
          )}

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <Input
              label="Date de séance *"
              type="date"
              value={cahierForm.date_seance}
              onChange={(e) => setCahierForm({ ...cahierForm, date_seance: e.target.value })}
              required
            />
            <Input
              label="Échéance du devoir"
              type="date"
              value={cahierForm.date_limite_devoir}
              onChange={(e) => setCahierForm({ ...cahierForm, date_limite_devoir: e.target.value })}
            />
          </div>

          <Input
            label="Titre de la leçon *"
            placeholder="Ex. Chapitre 3 : Théorème de Thalès"
            value={cahierForm.titre}
            onChange={(e) => setCahierForm({ ...cahierForm, titre: e.target.value })}
            required
          />

          <div>
            <label className="block text-xs font-semibold mb-1">Résumé de la séance *</label>
            <textarea
              required
              rows={3}
              value={cahierForm.contenu}
              onChange={(e) => setCahierForm({ ...cahierForm, contenu: e.target.value })}
              className="w-full p-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              placeholder="Notions abordées en cours..."
            />
          </div>

          <div>
            <label className="block text-xs font-semibold mb-1">Devoirs à faire (optionnel)</label>
            <textarea
              rows={2}
              value={cahierForm.devoirs}
              onChange={(e) => setCahierForm({ ...cahierForm, devoirs: e.target.value })}
              className="w-full p-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              placeholder="Exercices, lectures ou DM à préparer..."
            />
          </div>

          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setIsCahierModalOpen(false)}>
              Annuler
            </Button>
            <Button type="submit" isLoading={saving}>
              Publier la séance
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  );
};
