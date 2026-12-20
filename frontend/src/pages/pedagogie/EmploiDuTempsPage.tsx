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
import {
  Calendar,
  BookOpen,
  Plus,
  Trash2,
  Clock,
  MapPin,
  User,
  Wand2,
  Lock,
  Table2,
  LayoutGrid,
  Printer,
  FileText,
} from 'lucide-react';
import { api } from '../../lib/api';
import { RessourcesPdfPanel } from '../../components/pedagogie/RessourcesPdfPanel';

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

  const [activeTab, setActiveTab] = useState<'edt' | 'cahier' | 'ressources'>('edt');
  const [edtViewMode, setEdtViewMode] = useState<'tableau' | 'grille'>(
    isEncadrement ? 'tableau' : 'grille'
  );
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
    type_seance: 'regulier' as 'regulier' | 'rattrapage' | 'occasionnel',
    date_specifique: '',
    motif: '',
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

  const classesTableau = useMemo(() => {
    const base = selectedClasseId
      ? classesList.filter((c: any) => String(c.id) === selectedClasseId)
      : classesList;
    const seen = new Set<number>(base.map((c: any) => Number(c.id)));
    const extras: any[] = [];
    for (const cr of creneaux) {
      if (!seen.has(cr.classe_id)) {
        seen.add(cr.classe_id);
        extras.push({
          id: cr.classe_id,
          libelle: cr.classe_libelle || `Classe #${cr.classe_id}`,
          edt_verrouille: Boolean(cr.classe_edt_verrouille),
        });
      }
    }
    return [...base, ...extras];
  }, [classesList, selectedClasseId, creneaux]);

  const creneauxParClasseEtJour = useMemo(() => {
    const map: Record<number, Record<number, CreneauEdt[]>> = {};
    for (const c of creneaux) {
      if (!map[c.classe_id]) {
        map[c.classe_id] = { 1: [], 2: [], 3: [], 4: [], 5: [], 6: [] };
      }
      if (!map[c.classe_id][c.jour_semaine]) {
        map[c.classe_id][c.jour_semaine] = [];
      }
      map[c.classe_id][c.jour_semaine].push(c);
    }
    for (const classeId of Object.keys(map)) {
      const joursMap = map[Number(classeId)];
      for (const j of JOURS) {
        joursMap[j.id]?.sort((a, b) => a.heure_debut.localeCompare(b.heure_debut));
      }
    }
    return map;
  }, [creneaux]);

  const nbClassesVerrouillees = useMemo(
    () => classesTableau.filter((c: any) => Boolean(c.edt_verrouille)).length,
    [classesTableau]
  );

  const selectedClasseObj = useMemo(
    () => classesList.find((c: any) => String(c.id) === selectedClasseId) || null,
    [classesList, selectedClasseId]
  );
  const isSelectedClasseVerrouillee = Boolean(selectedClasseObj?.edt_verrouille);

  const formClasseObj = useMemo(
    () => classesList.find((c: any) => String(c.id) === edtForm.classe_id) || null,
    [classesList, edtForm.classe_id]
  );
  const isFormClasseVerrouillee = Boolean(formClasseObj?.edt_verrouille);

  const handleGenererAuto = async (targetClasseId?: number) => {
    const cid = targetClasseId ?? (selectedClasseId ? Number(selectedClasseId) : 0);
    if (!cid) return;
    setSaving(true);
    try {
      const res = await api.post('/emploi-du-temps/generer-auto', {
        classe_id: cid,
      });
      success(res.data?.message || 'Emploi du temps généré automatiquement.');
      queryClient.invalidateQueries({ queryKey: ['emploi-du-temps'] });
    } catch (err: any) {
      toastError(err?.message || 'Génération automatique impossible.');
    } finally {
      setSaving(false);
    }
  };

  const handleVerrouillerEdt = async (targetClasseId?: number, targetLibelle?: string) => {
    const cid = targetClasseId ?? (selectedClasseId ? Number(selectedClasseId) : 0);
    if (!cid) return;
    const libelle = targetLibelle || selectedClasseObj?.libelle || 'cette classe';
    if (
      !window.confirm(
        `Verrouiller définitivement l'emploi du temps officiel de ${libelle} pour l'année scolaire ? Après verrouillage, seuls les cours de rattrapage ou séances occasionnelles pourront être ajoutés.`
      )
    ) {
      return;
    }
    setSaving(true);
    try {
      const res = await viePedagogiqueService.verrouillerEmploiDuTemps(cid);
      success(res?.message || 'Emploi du temps verrouillé pour l\'année scolaire.');
      queryClient.invalidateQueries({ queryKey: ['edt-classes'] });
      queryClient.invalidateQueries({ queryKey: ['emploi-du-temps'] });
    } catch (err: any) {
      toastError(err?.message || 'Impossible de verrouiller cet emploi du temps.');
    } finally {
      setSaving(false);
    }
  };

  const openAddCreneauModal = (classeId?: number, jourSemaine?: number, verrouille?: boolean) => {
    const cid = classeId ? String(classeId) : selectedClasseId;
    const isLocked = verrouille ?? isSelectedClasseVerrouillee;
    setEdtForm((prev) => ({
      ...prev,
      classe_id: cid || prev.classe_id,
      jour_semaine: jourSemaine ? String(jourSemaine) : prev.jour_semaine,
      type_seance: isLocked ? 'rattrapage' : 'regulier',
    }));
    setIsEdtModalOpen(true);
  };

  const handleSaveCreneau = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!edtForm.classe_id || !edtForm.matiere_id) {
      toastError('Veuillez sélectionner une classe et une matière.');
      return;
    }
    const effectiveType =
      isFormClasseVerrouillee && edtForm.type_seance === 'regulier'
        ? 'rattrapage'
        : edtForm.type_seance;

    if (effectiveType !== 'regulier' && !edtForm.date_specifique) {
      toastError('Veuillez préciser la date du cours de rattrapage ou de la séance occasionnelle.');
      return;
    }

    setSaving(true);
    try {
      const res = await viePedagogiqueService.createCreneau({
        classe_id: Number(edtForm.classe_id),
        matiere_id: Number(edtForm.matiere_id),
        enseignant_id: edtForm.enseignant_id ? Number(edtForm.enseignant_id) : null,
        jour_semaine: Number(edtForm.jour_semaine),
        heure_debut: edtForm.heure_debut,
        heure_fin: edtForm.heure_fin,
        salle: edtForm.salle || undefined,
        type_seance: effectiveType,
        date_specifique: effectiveType === 'regulier' ? undefined : edtForm.date_specifique,
        motif: effectiveType === 'regulier' ? undefined : edtForm.motif.trim() || undefined,
      });
      success(res?.message || 'Créneau ajouté à l\'emploi du temps.');
      setIsEdtModalOpen(false);
      setEdtForm((prev) => ({ ...prev, date_specifique: '', motif: '' }));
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
            {isEncadrement && activeTab === 'edt' && edtViewMode === 'tableau' && (
              <Button
                variant="outline"
                size="sm"
                onClick={() => window.print()}
                className="print:hidden"
              >
                <Printer className="w-3.5 h-3.5" />
                Imprimer le tableau
              </Button>
            )}
            {canEditEdt && activeTab === 'edt' && (
              <>
                {selectedClasseId && isSelectedClasseVerrouillee && (
                  <span className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-500/15 border border-emerald-400/30 text-emerald-100 text-xs font-semibold">
                    <Lock className="w-3.5 h-3.5" />
                    EDT annuel verrouillé
                  </span>
                )}
                {selectedClasseId && !isSelectedClasseVerrouillee && (
                  <>
                    <Button
                      variant="outline"
                      size="sm"
                      isLoading={saving}
                      onClick={() => handleGenererAuto()}
                    >
                      <Wand2 className="w-3.5 h-3.5 text-[#355CF5]" />
                      Générer automatiquement
                    </Button>
                    <Button
                      variant="outline"
                      size="sm"
                      isLoading={saving}
                      onClick={() => handleVerrouillerEdt()}
                    >
                      <Lock className="w-3.5 h-3.5 text-[#EE9B29]" />
                      Valider &amp; verrouiller
                    </Button>
                  </>
                )}
                <Button
                  size="sm"
                  onClick={() => openAddCreneauModal()}
                  className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
                >
                  <Plus className="w-4 h-4" />
                  {isSelectedClasseVerrouillee ? 'Rattrapage / Séance occasionnelle' : 'Ajouter un créneau'}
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
              <button
                type="button"
                role="tab"
                aria-selected={activeTab === 'ressources'}
                onClick={() => setActiveTab('ressources')}
                className={`inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                  activeTab === 'ressources'
                    ? 'bg-[#2329A8] text-white'
                    : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'
                }`}
              >
                <FileText className="w-3.5 h-3.5" />
                Cours &amp; Devoirs PDF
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
              {isEncadrement && activeTab === 'edt' && (
                <div
                  className="inline-flex items-center p-0.5 rounded-lg border border-[#e5d8d0] dark:border-[#252d5c] bg-[#faf6f3] dark:bg-[#0e132b]"
                  role="group"
                  aria-label="Mode d'affichage de l'emploi du temps"
                >
                  <button
                    type="button"
                    onClick={() => setEdtViewMode('tableau')}
                    className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold transition-colors ${
                      edtViewMode === 'tableau'
                        ? 'bg-[#2329A8] text-white'
                        : 'text-[#5a607a] dark:text-[#9aa3c7] hover:text-[#181b2e] dark:hover:text-white'
                    }`}
                  >
                    <Table2 className="w-3.5 h-3.5" />
                    Tableau général
                  </button>
                  <button
                    type="button"
                    onClick={() => setEdtViewMode('grille')}
                    className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold transition-colors ${
                      edtViewMode === 'grille'
                        ? 'bg-[#2329A8] text-white'
                        : 'text-[#5a607a] dark:text-[#9aa3c7] hover:text-[#181b2e] dark:hover:text-white'
                    }`}
                  >
                    <LayoutGrid className="w-3.5 h-3.5" />
                    Par jour
                  </button>
                </div>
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

      {activeTab === 'ressources' ? (
        <RessourcesPdfPanel
          canUpload={canEditCahier}
          classesOptions={
            isEncadrement
              ? classesList.map((c: any) => ({ id: Number(c.id), libelle: c.libelle }))
              : Array.from(
                  new Map(
                    mesAffectations
                      .filter((a: any) => a.classe)
                      .map((a: any) => [a.classe.id, { id: Number(a.classe.id), libelle: a.classe.libelle }])
                  ).values()
                )
          }
          matieresOptions={
            isEncadrement
              ? matieresList.map((m: any) => ({ id: Number(m.id), libelle: m.libelle }))
              : Array.from(
                  new Map(
                    mesAffectations
                      .filter((a: any) => a.matiere)
                      .map((a: any) => [a.matiere.id, { id: Number(a.matiere.id), libelle: a.matiere.libelle }])
                  ).values()
                )
          }
          selectedClasseId={selectedClasseId}
        />
      ) : activeTab === 'edt' ? (
        loadingEdt ? (
          <div className="py-16 flex justify-center">
            <Spinner size="lg" label="Chargement de l'emploi du temps..." />
          </div>
        ) : isEncadrement && edtViewMode === 'tableau' ? (
          classesTableau.length === 0 ? (
            <EmptyState
              title="Aucune classe enregistrée"
              description="Créez d'abord vos classes pour visualiser et organiser le tableau général des emplois du temps."
            />
          ) : (
            <Card
              title="Tableau général des emplois du temps — Toutes les classes"
              subtitle={`${classesTableau.length} classe(s) · ${creneaux.length} séance(s) programmée(s) · ${nbClassesVerrouillees}/${classesTableau.length} emploi(s) du temps annuel(s) verrouillé(s)`}
            >
              <div className="overflow-x-auto -mx-4 sm:-mx-6 px-4 sm:px-6">
                <table className="w-full border-collapse text-left min-w-[1100px]">
                  <thead>
                    <tr className="border-b border-[#e5d8d0] dark:border-[#252d5c] bg-[#faf6f3] dark:bg-[#141a38]">
                      <th className="sticky left-0 z-10 bg-[#faf6f3] dark:bg-[#141a38] px-3 py-3 text-[11px] font-bold uppercase tracking-wider text-[#5a607a] dark:text-[#9aa3c7] min-w-[190px] border-r border-[#e5d8d0] dark:border-[#252d5c]">
                        Classe
                      </th>
                      {JOURS.map((jour) => (
                        <th
                          key={jour.id}
                          className="px-2.5 py-3 text-[11px] font-bold uppercase tracking-wider text-[#5a607a] dark:text-[#9aa3c7] min-w-[165px] border-r last:border-r-0 border-[#e5d8d0]/70 dark:border-[#252d5c]/70"
                        >
                          {jour.label}
                        </th>
                      ))}
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-[#e5d8d0] dark:divide-[#252d5c]">
                    {classesTableau.map((classe: any) => {
                      const cid = Number(classe.id);
                      const isLocked = Boolean(classe.edt_verrouille);
                      const joursMap = creneauxParClasseEtJour[cid] || {};
                      const totalClasse = JOURS.reduce(
                        (acc, j) => acc + (joursMap[j.id]?.length || 0),
                        0
                      );

                      return (
                        <tr
                          key={cid}
                          className="align-top hover:bg-[#faf6f3]/50 dark:hover:bg-[#1a2147]/40 transition-colors"
                        >
                          <td className="sticky left-0 z-10 bg-white dark:bg-[#0e132b] px-3 py-3 border-r border-[#e5d8d0] dark:border-[#252d5c]">
                            <div className="space-y-2">
                              <div>
                                <div className="font-display text-sm font-bold text-[#181b2e] dark:text-white">
                                  {classe.libelle}
                                </div>
                                <div className="text-[11px] text-[#5a607a] dark:text-[#9aa3c7]">
                                  {totalClasse} séance(s) / semaine
                                </div>
                              </div>

                              <div className="flex items-center gap-1.5 flex-wrap">
                                {isLocked ? (
                                  <Badge variant="success" size="sm">
                                    <Lock className="w-3 h-3 mr-1 inline" />
                                    Verrouillé
                                  </Badge>
                                ) : (
                                  <Badge variant="warning" size="sm">
                                    En édition
                                  </Badge>
                                )}
                              </div>

                              {canEditEdt && (
                                <div className="flex items-center gap-1 pt-1 print:hidden">
                                  <button
                                    type="button"
                                    onClick={() => openAddCreneauModal(cid, 1, isLocked)}
                                    className="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[11px] font-semibold bg-[#FF6624]/10 text-[#d94e12] dark:text-[#ff8a57] hover:bg-[#FF6624]/20 transition-colors"
                                    title={
                                      isLocked
                                        ? 'Ajouter un cours de rattrapage ou une séance occasionnelle'
                                        : 'Ajouter un créneau pour cette classe'
                                    }
                                  >
                                    <Plus className="w-3 h-3" />
                                    {isLocked ? 'Rattrapage' : 'Créneau'}
                                  </button>
                                  {!isLocked && (
                                    <>
                                      <button
                                        type="button"
                                        disabled={saving}
                                        onClick={() => handleGenererAuto(cid)}
                                        className="p-1 rounded-md text-[#355CF5] hover:bg-[#355CF5]/10 transition-colors disabled:opacity-50"
                                        title="Générer automatiquement l'emploi du temps de cette classe"
                                      >
                                        <Wand2 className="w-3.5 h-3.5" />
                                      </button>
                                      <button
                                        type="button"
                                        disabled={saving}
                                        onClick={() => handleVerrouillerEdt(cid, classe.libelle)}
                                        className="p-1 rounded-md text-[#EE9B29] hover:bg-[#EE9B29]/10 transition-colors disabled:opacity-50"
                                        title="Valider et verrouiller l'emploi du temps annuel de cette classe"
                                      >
                                        <Lock className="w-3.5 h-3.5" />
                                      </button>
                                    </>
                                  )}
                                </div>
                              )}
                            </div>
                          </td>

                          {JOURS.map((jour) => {
                            const cellList = joursMap[jour.id] || [];
                            return (
                              <td
                                key={jour.id}
                                className="px-2 py-2.5 border-r last:border-r-0 border-[#e5d8d0]/70 dark:border-[#252d5c]/70 group"
                              >
                                {cellList.length === 0 ? (
                                  <div className="min-h-[56px] flex items-center justify-center">
                                    {canEditEdt ? (
                                      <button
                                        type="button"
                                        onClick={() => openAddCreneauModal(cid, jour.id, isLocked)}
                                        className="opacity-35 group-hover:opacity-100 inline-flex items-center gap-1 px-2 py-1 rounded-md text-[11px] text-[#5a607a] dark:text-[#9aa3c7] hover:bg-[#faf6f3] dark:hover:bg-[#1a2147] transition-all print:hidden"
                                        title={`Ajouter une séance le ${jour.label} pour ${classe.libelle}`}
                                      >
                                        <Plus className="w-3 h-3" />
                                        Ajouter
                                      </button>
                                    ) : (
                                      <span className="text-xs text-[#b0b5cc] dark:text-[#3d4675]">—</span>
                                    )}
                                  </div>
                                ) : (
                                  <div className="space-y-1.5">
                                    {cellList.map((c) => {
                                      const isSpecial = c.type_seance && c.type_seance !== 'regulier';
                                      const isLockedRegular =
                                        (Boolean(c.classe_edt_verrouille) || isLocked) && !isSpecial;
                                      return (
                                        <div
                                          key={c.id}
                                          className={`p-2 rounded-lg border border-l-[3px] space-y-0.5 ${
                                            isSpecial
                                              ? 'bg-[#fff7f3] dark:bg-[#2a1a16] border-[#FF6624]/35 border-l-[#FF6624]'
                                              : 'bg-[#faf6f3] dark:bg-[#1a2147] border-[#e5d8d0] dark:border-[#252d5c] border-l-[#355CF5]'
                                          }`}
                                        >
                                          <div className="flex items-center justify-between gap-1">
                                            <span className="text-[10px] font-bold text-[#2329A8] dark:text-[#8aa4ff] inline-flex items-center gap-1">
                                              <Clock className="w-2.5 h-2.5 shrink-0" />
                                              {c.heure_debut}-{c.heure_fin}
                                            </span>
                                            {canEditEdt && (
                                              isLockedRegular ? (
                                                <span
                                                  className="text-[#848aa3] print:hidden"
                                                  title="Créneau officiel verrouillé pour l'année"
                                                >
                                                  <Lock className="w-3 h-3" />
                                                </span>
                                              ) : (
                                                <button
                                                  type="button"
                                                  onClick={() => handleDeleteCreneau(c.id)}
                                                  className="text-[#848aa3] hover:text-[#FF6624] print:hidden"
                                                  title="Supprimer ce créneau"
                                                >
                                                  <Trash2 className="w-3 h-3" />
                                                </button>
                                              )
                                            )}
                                          </div>
                                          <div className="text-[11px] font-bold text-[#181b2e] dark:text-white leading-tight">
                                            {c.matiere_libelle}
                                          </div>
                                          {(c.enseignant_nom || c.salle) && (
                                            <div className="text-[10px] text-[#5a607a] dark:text-[#9aa3c7] leading-tight truncate">
                                              {[c.enseignant_nom, c.salle].filter(Boolean).join(' · ')}
                                            </div>
                                          )}
                                          {isSpecial && (
                                            <div className="pt-0.5 text-[10px] font-semibold text-[#c2410c] dark:text-[#fdba74] leading-tight">
                                              {c.type_seance === 'rattrapage' ? 'Rattrapage' : 'Occasionnel'}
                                              {c.date_specifique ? ` · ${formatDate(c.date_specifique)}` : ''}
                                              {c.motif ? ` (${c.motif})` : ''}
                                            </div>
                                          )}
                                        </div>
                                      );
                                    })}
                                  </div>
                                )}
                              </td>
                            );
                          })}
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>
            </Card>
          )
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
                      {list.map((c) => {
                        const isSpecial = c.type_seance && c.type_seance !== 'regulier';
                        const isLockedRegular = Boolean(c.classe_edt_verrouille) && !isSpecial;
                        return (
                          <div
                            key={c.id}
                            className={`p-3 rounded-xl border border-l-[3px] space-y-1 ${
                              isSpecial
                                ? 'bg-[#fff7f3] dark:bg-[#2a1a16] border-[#FF6624]/35 border-l-[#FF6624]'
                                : 'bg-[#faf6f3] dark:bg-[#1a2147] border-[#e5d8d0] dark:border-[#252d5c] border-l-[#355CF5]'
                            }`}
                          >
                            <div className="flex items-start justify-between gap-2">
                              <span className="text-xs font-bold text-[#181b2e] dark:text-white">
                                {c.matiere_libelle}
                              </span>
                              <div className="flex items-center gap-1.5 flex-wrap justify-end">
                                {c.type_seance === 'rattrapage' && (
                                  <Badge variant="warning" size="sm">
                                    Rattrapage{c.date_specifique ? ` · ${formatDate(c.date_specifique)}` : ''}
                                  </Badge>
                                )}
                                {c.type_seance === 'occasionnel' && (
                                  <Badge variant="info" size="sm">
                                    Occasionnel{c.date_specifique ? ` · ${formatDate(c.date_specifique)}` : ''}
                                  </Badge>
                                )}
                                <Badge variant="neutral" size="sm">
                                  {c.classe_libelle}
                                </Badge>
                                {canEditEdt && (
                                  isLockedRegular ? (
                                    <span
                                      className="text-[#848aa3]"
                                      title="Emploi du temps officiel verrouillé pour l'année"
                                    >
                                      <Lock className="w-3.5 h-3.5" />
                                    </span>
                                  ) : (
                                    <button
                                      type="button"
                                      onClick={() => handleDeleteCreneau(c.id)}
                                      className="text-[#848aa3] hover:text-[#FF6624]"
                                      title="Supprimer ce créneau"
                                    >
                                      <Trash2 className="w-3.5 h-3.5" />
                                    </button>
                                  )
                                )}
                              </div>
                            </div>
                            {c.motif && (
                              <p className="text-[11px] text-[#9c4213] dark:text-[#fdba74]">
                                {c.motif}
                              </p>
                            )}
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
                        );
                      })}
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

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold mb-1">Type de séance *</label>
              <select
                value={
                  isFormClasseVerrouillee && edtForm.type_seance === 'regulier'
                    ? 'rattrapage'
                    : edtForm.type_seance
                }
                onChange={(e) =>
                  setEdtForm({
                    ...edtForm,
                    type_seance: e.target.value as 'regulier' | 'rattrapage' | 'occasionnel',
                  })
                }
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                {!isFormClasseVerrouillee && (
                  <option value="regulier">Cours régulier (grille annuelle)</option>
                )}
                <option value="rattrapage">Cours de rattrapage</option>
                <option value="occasionnel">Séance occasionnelle / révision</option>
              </select>
            </div>
            {(edtForm.type_seance !== 'regulier' || isFormClasseVerrouillee) && (
              <Input
                label="Date de la séance *"
                type="date"
                value={edtForm.date_specifique}
                onChange={(e) => setEdtForm({ ...edtForm, date_specifique: e.target.value })}
                required
              />
            )}
          </div>

          {(edtForm.type_seance !== 'regulier' || isFormClasseVerrouillee) && (
            <Input
              label="Motif (optionnel)"
              placeholder="Ex. : Rattrapage suite à absence ou séance de révision BEPC"
              value={edtForm.motif}
              onChange={(e) => setEdtForm({ ...edtForm, motif: e.target.value })}
            />
          )}

          {isFormClasseVerrouillee && (
            <p className="text-[11px] text-[#9c4213] dark:text-[#fdba74] bg-[#fff7f3] dark:bg-[#2a1a16] px-3 py-2 rounded-lg">
              L&apos;emploi du temps officiel de cette classe est verrouillé pour l&apos;année scolaire. Seuls les cours de rattrapage et séances occasionnelles sont autorisés.
            </p>
          )}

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

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold mb-1">Type de séance *</label>
              <select
                value={
                  isFormClasseVerrouillee && edtForm.type_seance === 'regulier'
                    ? 'rattrapage'
                    : edtForm.type_seance
                }
                onChange={(e) =>
                  setEdtForm({
                    ...edtForm,
                    type_seance: e.target.value as 'regulier' | 'rattrapage' | 'occasionnel',
                  })
                }
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                {!isFormClasseVerrouillee && (
                  <option value="regulier">Cours régulier (grille annuelle)</option>
                )}
                <option value="rattrapage">Cours de rattrapage</option>
                <option value="occasionnel">Séance occasionnelle / révision</option>
              </select>
            </div>
            {(edtForm.type_seance !== 'regulier' || isFormClasseVerrouillee) && (
              <Input
                label="Date de la séance *"
                type="date"
                value={edtForm.date_specifique}
                onChange={(e) => setEdtForm({ ...edtForm, date_specifique: e.target.value })}
                required
              />
            )}
          </div>

          {(edtForm.type_seance !== 'regulier' || isFormClasseVerrouillee) && (
            <Input
              label="Motif (optionnel)"
              placeholder="Ex. : Rattrapage suite à absence ou séance de révision BEPC"
              value={edtForm.motif}
              onChange={(e) => setEdtForm({ ...edtForm, motif: e.target.value })}
            />
          )}

          {isFormClasseVerrouillee && (
            <p className="text-[11px] text-[#9c4213] dark:text-[#fdba74] bg-[#fff7f3] dark:bg-[#2a1a16] px-3 py-2 rounded-lg">
              L&apos;emploi du temps officiel de cette classe est verrouillé pour l&apos;année scolaire. Seuls les cours de rattrapage et séances occasionnelles sont autorisés.
            </p>
          )}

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
