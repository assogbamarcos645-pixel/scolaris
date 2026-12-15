import React, { useState, useEffect } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { directeurService } from '../../services/directeurService';
import { api } from '../../lib/api';
import { Table, Column } from '../../components/ui/Table';
import { Button } from '../../components/ui/Button';
import { Input } from '../../components/ui/Input';
import { Modal } from '../../components/ui/Modal';
import { Badge } from '../../components/ui/Badge';
import { useToast } from '../../components/ui/Toast';
import { useOptionalAuth } from '../../context/AuthContext';
import { formatDate } from '../../utils/formatters';
import {
  Search,
  Plus,
  Eye,
  Trash2,
  Camera,
  Edit3,
  ClipboardList,
  User,
  FileText,
  Download,
  Ban,
} from 'lucide-react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import * as z from 'zod';

const eleveSchema = z.object({
  nom: z.string().min(1, 'Le nom est obligatoire.'),
  prenoms: z.string().min(1, 'Les prénoms sont obligatoires.'),
  sexe: z.enum(['M', 'F']),
  date_naissance: z.string().min(1, 'La date de naissance est obligatoire.'),
  lieu_naissance: z.string().min(1, 'Le lieu de naissance est obligatoire.'),
  adresse: z.string().optional(),
});

type EleveFormData = z.infer<typeof eleveSchema>;

type TypeFait = 'discipline' | 'felicitation' | 'pedagogique' | 'sante' | 'administratif';
type GraviteFait = 'info' | 'attention' | 'urgent';

const TYPE_FAIT_LABELS: Record<TypeFait, string> = {
  discipline: 'Discipline',
  felicitation: 'Félicitation',
  pedagogique: 'Pédagogique',
  sante: 'Santé / Infirmerie',
  administratif: 'Administratif',
};

const GRAVITE_LABELS: Record<GraviteFait, string> = {
  info: 'Information',
  attention: 'Attention',
  urgent: 'Urgent',
};

export const ElevesPage: React.FC = () => {
  const auth = useOptionalAuth();
  const canManageDocuments = auth ? auth.hasPermission('documents.gerer') : true;
  const [recherche, setRecherche] = useState('');
  const [debouncedRecherche, setDebouncedRecherche] = useState('');
  const [page, setPage] = useState(1);

  const [selectedEleve, setSelectedEleve] = useState<any | null>(null);
  const [ficheTab, setFicheTab] = useState<'infos' | 'faits' | 'documents'>('infos');
  const [compteEmail, setCompteEmail] = useState('');
  const [comptePassword, setComptePassword] = useState('');
  const [creatingCompte, setCreatingCompte] = useState(false);
  const [emittingDocType, setEmittingDocType] = useState<string | null>(null);

  // Création / Édition élève
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [editingEleve, setEditingEleve] = useState<any | null>(null);

  // Photo élève
  const [isPhotoModalOpen, setIsPhotoModalOpen] = useState(false);
  const [photoFile, setPhotoFile] = useState<File | null>(null);

  // Formulaire Fait actuel (création / modification)
  const [editingFaitId, setEditingFaitId] = useState<number | null>(null);
  const [faitDate, setFaitDate] = useState<string>(new Date().toISOString().slice(0, 10));
  const [faitType, setFaitType] = useState<TypeFait>('pedagogique');
  const [faitGravite, setFaitGravite] = useState<GraviteFait>('info');
  const [faitTitre, setFaitTitre] = useState<string>('');
  const [faitDescription, setFaitDescription] = useState<string>('');
  const [faitVisibleParent, setFaitVisibleParent] = useState<boolean>(true);
  const [isSavingFait, setIsSavingFait] = useState<boolean>(false);

  const queryClient = useQueryClient();
  const { success, error: toastError } = useToast();

  useEffect(() => {
    const timer = setTimeout(() => setDebouncedRecherche(recherche), 300);
    return () => clearTimeout(timer);
  }, [recherche]);

  const { data, isLoading, refetch } = useQuery({
    queryKey: ['eleves', page, debouncedRecherche],
    queryFn: () => directeurService.getEleves({ page, recherche: debouncedRecherche }),
  });

  const {
    data: faitsList = [],
    isLoading: loadingFaits,
    refetch: refetchFaits,
  } = useQuery<any[]>({
    queryKey: ['eleve-faits', selectedEleve?.id],
    queryFn: () => directeurService.getFaitsEleve(selectedEleve.id),
    enabled: Boolean(selectedEleve?.id),
  });

  const {
    data: documentsList = [],
    isLoading: loadingDocuments,
    refetch: refetchDocuments,
  } = useQuery<any[]>({
    queryKey: ['eleve-documents', selectedEleve?.id],
    queryFn: () => directeurService.getDocumentsEleve(selectedEleve.id).catch(() => []),
    enabled: Boolean(selectedEleve?.id) && canManageDocuments,
  });

  const handleEmettreDocument = async (type: 'certificat_scolarite' | 'attestation_inscription' | 'carte_scolaire') => {
    if (!selectedEleve) return;
    setEmittingDocType(type);
    try {
      const doc = await directeurService.emettreDocument(selectedEleve.id, type);
      success(`Document émis (N° ${doc.numero || doc.id}).`);
      refetchDocuments();
      if (doc?.id) {
        await directeurService.telechargerDocumentPdf(doc.id, `${doc.numero || type}.pdf`);
      }
    } catch (err: any) {
      toastError(err?.message || 'Impossible d\'émettre ce document.');
    } finally {
      setEmittingDocType(null);
    }
  };

  const handleRevoquerDocument = async (documentId: number) => {
    if (!window.confirm('Révoquer définitivement ce document officiel ?')) return;
    try {
      await directeurService.revoquerDocument(documentId);
      success('Document révoqué avec succès.');
      refetchDocuments();
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de la révocation.');
    }
  };

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors, isSubmitting },
  } = useForm<EleveFormData>({
    resolver: zodResolver(eleveSchema),
    defaultValues: {
      nom: '',
      prenoms: '',
      sexe: 'M',
      date_naissance: '2014-01-01',
      lieu_naissance: 'Cotonou',
      adresse: '',
    },
  });

  const openCreateModal = () => {
    setEditingEleve(null);
    reset({
      nom: '',
      prenoms: '',
      sexe: 'M',
      date_naissance: '2014-01-01',
      lieu_naissance: 'Cotonou',
      adresse: '',
    });
    setIsModalOpen(true);
  };

  const openEditModal = (eleve: any) => {
    setEditingEleve(eleve);
    reset({
      nom: eleve.nom || '',
      prenoms: eleve.prenoms || '',
      sexe: eleve.sexe === 'F' ? 'F' : 'M',
      date_naissance: eleve.date_naissance ? String(eleve.date_naissance).slice(0, 10) : '2014-01-01',
      lieu_naissance: eleve.lieu_naissance || 'Cotonou',
      adresse: eleve.adresse || '',
    });
    setIsModalOpen(true);
  };

  const onSubmitEleve = async (formData: EleveFormData) => {
    try {
      if (editingEleve) {
        const updated = await directeurService.updateEleve(editingEleve.id, formData);
        success('Fiche de l\'apprenant mise à jour avec succès.');
        if (selectedEleve && selectedEleve.id === editingEleve.id) {
          setSelectedEleve(updated);
        }
      } else {
        await directeurService.createEleve(formData);
        success('Élève créé avec succès.');
      }
      setIsModalOpen(false);
      setEditingEleve(null);
      reset();
      refetch();
      queryClient.invalidateQueries({ queryKey: ['eleves-all'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de l\'enregistrement de l\'élève.');
    }
  };

  const resetFaitForm = () => {
    setEditingFaitId(null);
    setFaitDate(new Date().toISOString().slice(0, 10));
    setFaitType('pedagogique');
    setFaitGravite('info');
    setFaitTitre('');
    setFaitDescription('');
    setFaitVisibleParent(true);
  };

  const startEditFait = (fait: any) => {
    setEditingFaitId(fait.id);
    setFaitDate(fait.date_fait ? String(fait.date_fait).slice(0, 10) : new Date().toISOString().slice(0, 10));
    setFaitType((fait.type as TypeFait) || 'pedagogique');
    setFaitGravite((fait.gravite as GraviteFait) || 'info');
    setFaitTitre(fait.titre || '');
    setFaitDescription(fait.description || '');
    setFaitVisibleParent(Boolean(fait.visible_parent));
  };

  const handleSaveFait = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!selectedEleve) return;
    if (!faitTitre.trim() || !faitDescription.trim()) {
      toastError('Veuillez renseigner le titre et la description du fait.');
      return;
    }

    setIsSavingFait(true);
    try {
      const payload = {
        date_fait: faitDate,
        type: faitType,
        gravite: faitGravite,
        titre: faitTitre.trim(),
        description: faitDescription.trim(),
        visible_parent: faitVisibleParent,
      };
      if (editingFaitId) {
        await directeurService.updateFaitEleve(selectedEleve.id, editingFaitId, payload);
        success('Fait mis à jour avec succès.');
      } else {
        await directeurService.createFaitEleve(selectedEleve.id, payload);
        success('Fait enregistré sur la fiche de l\'apprenant.');
      }
      resetFaitForm();
      refetchFaits();
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de l\'enregistrement du fait.');
    } finally {
      setIsSavingFait(false);
    }
  };

  const handleDeleteFait = async (faitId: number) => {
    if (!selectedEleve) return;
    if (!window.confirm('Supprimer ce fait de la fiche de l\'apprenant ?')) return;
    try {
      await directeurService.deleteFaitEleve(selectedEleve.id, faitId);
      success('Fait supprimé.');
      if (editingFaitId === faitId) resetFaitForm();
      refetchFaits();
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la suppression du fait.');
    }
  };

  const handleUploadPhoto = async () => {
    if (!selectedEleve || !photoFile) return;
    try {
      await directeurService.uploadPhoto(selectedEleve.id, photoFile);
      success('Photo mise à jour avec succès.');
      setIsPhotoModalOpen(false);
      setPhotoFile(null);
      const updated = await directeurService.getEleve(selectedEleve.id);
      setSelectedEleve(updated);
      refetch();
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de l\'envoi de la photo.');
    }
  };

  const handleDeletePhoto = async () => {
    if (!selectedEleve) return;
    try {
      await directeurService.deletePhoto(selectedEleve.id);
      success('Photo supprimée avec succès.');
      const updated = await directeurService.getEleve(selectedEleve.id);
      setSelectedEleve(updated);
      refetch();
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la suppression de la photo.');
    }
  };

  const elevesList = data?.data || [];
  const paginationData = {
    current_page: data?.meta?.current_page ?? data?.current_page ?? 1,
    last_page: data?.meta?.last_page ?? data?.last_page ?? 1,
    total: data?.meta?.total ?? data?.total ?? elevesList.length,
  };

  const columns: Column<any>[] = [
    {
      key: 'matricule',
      header: 'Matricule',
      render: (e) => <span className="font-mono font-bold text-xs text-slate-800">{e.matricule || 'N/A'}</span>,
    },
    {
      key: 'nom_complet',
      header: 'Nom & Prénoms',
      render: (e) => (
        <div className="flex items-center gap-2.5">
          {e.photo_url ? (
            <img src={e.photo_url} alt="" className="w-7 h-7 rounded-full object-cover border border-slate-200" />
          ) : (
            <div className="w-7 h-7 rounded-full bg-slate-100 flex items-center justify-center text-[10px] font-bold text-slate-600">
              {e.nom?.charAt(0)}
              {e.prenoms?.charAt(0)}
            </div>
          )}
          <span className="font-medium text-slate-900">
            {e.nom} {e.prenoms}
          </span>
        </div>
      ),
    },
    {
      key: 'sexe',
      header: 'Sexe',
      render: (e) => (
        <Badge variant={e.sexe === 'M' ? 'info' : 'warning'} size="sm">
          {e.sexe === 'M' ? 'Garçon' : 'Fille'}
        </Badge>
      ),
    },
    {
      key: 'classe',
      header: 'Classe Actuelle',
      render: (e) =>
        e.inscription_courante?.classe?.libelle ? (
          <Badge variant="info" size="sm">
            {e.inscription_courante.classe.libelle}
          </Badge>
        ) : (
          <span className="text-slate-400 text-xs">Non inscrit</span>
        ),
    },
    {
      key: 'date_naissance',
      header: 'Date Naissance',
      render: (e) => <span className="text-xs text-slate-600">{formatDate(e.date_naissance)}</span>,
    },
    {
      key: 'actions',
      header: 'Actions',
      align: 'right',
      render: (e) => (
        <div className="flex items-center justify-end gap-1.5">
          <Button
            variant="ghost"
            size="sm"
            onClick={() => openEditModal(e)}
            title="Modifier les informations"
          >
            <Edit3 className="w-3.5 h-3.5" />
            Modifier
          </Button>
          <Button
            variant="outline"
            size="sm"
            onClick={async () => {
              const detail = await directeurService.getEleve(e.id);
              setSelectedEleve(detail);
              setFicheTab('infos');
              resetFaitForm();
            }}
          >
            <Eye className="w-3.5 h-3.5" />
            Fiche & Faits
          </Button>
        </div>
      ),
    },
  ];

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Gestion des Apprenants</h2>
          <p className="text-xs text-slate-500 mt-1">
            Répertoire scolaire, fiches modifiables, filiations, photos et suivi des faits actuels.
          </p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <label className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#121733] text-[#181b2e] dark:text-white hover:border-[#355CF5] cursor-pointer transition-colors">
            <Download className="w-3.5 h-3.5 text-[#355CF5]" />
            <span>Importer CSV</span>
            <input
              type="file"
              accept=".csv,text/csv"
              className="hidden"
              onChange={async (e) => {
                const file = e.target.files?.[0];
                if (!file) return;
                const fd = new FormData();
                fd.append('fichier', file);
                try {
                  const res = await api.post('/eleves/import-csv', fd, {
                    headers: { 'Content-Type': 'multipart/form-data' },
                  });
                  const d = res.data?.data;
                  success(
                    `${d?.importes_count ?? 0} élève(s) importé(s)${d?.erreurs_count ? ` · ${d.erreurs_count} ligne(s) ignorée(s)` : ''}.`
                  );
                  queryClient.invalidateQueries({ queryKey: ['eleves'] });
                } catch (err: any) {
                  toastError(err?.message || 'Erreur lors de l\'import CSV.');
                } finally {
                  e.target.value = '';
                }
              }}
            />
          </label>
          <Button variant="primary" size="sm" onClick={openCreateModal}>
            <Plus className="w-3.5 h-3.5" />
            Nouvel Élève
          </Button>
        </div>
      </div>

      {/* Barre de recherche */}
      <div className="flex items-center gap-3 bg-white p-3.5 rounded-xl border border-slate-200">
        <Search className="w-4 h-4 text-slate-400 ml-1" />
        <input
          type="text"
          placeholder="Rechercher par nom, prénoms ou matricule..."
          value={recherche}
          onChange={(e) => {
            setRecherche(e.target.value);
            setPage(1);
          }}
          className="w-full text-xs text-slate-800 bg-transparent focus:outline-none"
        />
      </div>

      {/* Table des élèves */}
      <Table
        columns={columns}
        data={elevesList}
        keyExtractor={(e) => e.id}
        isLoading={isLoading}
        pagination={{
          currentPage: paginationData.current_page || 1,
          totalPages: paginationData.last_page || 1,
          totalItems: paginationData.total || elevesList.length,
          pageSize: 15,
          onPageChange: (p) => setPage(p),
        }}
      />

      {/* Modal Création / Modification Élève */}
      <Modal
        isOpen={isModalOpen}
        onClose={() => {
          setIsModalOpen(false);
          setEditingEleve(null);
        }}
        title={editingEleve ? `Modifier : ${editingEleve.nom} ${editingEleve.prenoms}` : 'Ajouter un nouvel élève'}
        description={
          editingEleve
            ? 'Modifiez les informations personnelles de l\'apprenant.'
            : 'Remplissez les informations de base de l\'apprenant.'
        }
      >
        <form onSubmit={handleSubmit(onSubmitEleve)} className="space-y-4">
          <Input label="Nom" placeholder="ADJOVI" error={errors.nom?.message} {...register('nom')} />
          <Input label="Prénoms" placeholder="Koffi Jean-Marc" error={errors.prenoms?.message} {...register('prenoms')} />
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Sexe</label>
              <select
                className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                {...register('sexe')}
              >
                <option value="M">Masculin (M)</option>
                <option value="F">Féminin (F)</option>
              </select>
            </div>
            <Input
              label="Date de naissance"
              type="date"
              error={errors.date_naissance?.message}
              {...register('date_naissance')}
            />
          </div>
          <Input
            label="Lieu de naissance"
            placeholder="Cotonou"
            error={errors.lieu_naissance?.message}
            {...register('lieu_naissance')}
          />
          <Input
            label="Adresse / Quartier (Optionnel)"
            placeholder="Akpakpa, Cotonou"
            error={errors.adresse?.message}
            {...register('adresse')}
          />

          <div className="flex justify-end gap-2 pt-3">
            <Button
              variant="outline"
              type="button"
              onClick={() => {
                setIsModalOpen(false);
                setEditingEleve(null);
              }}
            >
              Annuler
            </Button>
            <Button variant="primary" type="submit" isLoading={isSubmitting}>
              {editingEleve ? 'Mettre à jour' : 'Enregistrer'}
            </Button>
          </div>
        </form>
      </Modal>

      {/* Modal Fiche Élève & Faits actuels */}
      {selectedEleve && (
        <Modal
          isOpen={!!selectedEleve}
          onClose={() => {
            setSelectedEleve(null);
            resetFaitForm();
          }}
          title={`Fiche Apprenant : ${selectedEleve.nom} ${selectedEleve.prenoms}`}
          maxWidth="lg"
        >
          <div className="space-y-5">
            {/* Onglets Fiche */}
            <div className="flex items-center gap-2 border-b border-slate-200 pb-2">
              <button
                type="button"
                onClick={() => setFicheTab('infos')}
                className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors ${
                  ficheTab === 'infos'
                    ? 'bg-primary-50 text-primary-700'
                    : 'text-slate-600 hover:bg-slate-100'
                }`}
              >
                <User className="w-3.5 h-3.5" />
                Informations & Filiations
              </button>
              <button
                type="button"
                onClick={() => setFicheTab('faits')}
                className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors ${
                  ficheTab === 'faits'
                    ? 'bg-primary-50 text-primary-700'
                    : 'text-slate-600 hover:bg-slate-100'
                }`}
              >
                <ClipboardList className="w-3.5 h-3.5" />
                Faits actuels ({faitsList.length})
              </button>
              {canManageDocuments && (
                <button
                  type="button"
                  onClick={() => setFicheTab('documents')}
                  className={`inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors ${
                    ficheTab === 'documents'
                      ? 'bg-primary-50 text-primary-700'
                      : 'text-slate-600 hover:bg-slate-100'
                  }`}
                >
                  <FileText className="w-3.5 h-3.5" />
                  Documents officiels ({documentsList.length})
                </button>
              )}
            </div>

            {ficheTab === 'infos' ? (
              <div className="space-y-6">
                <div className="flex flex-col sm:flex-row items-center gap-5 p-4 rounded-xl bg-slate-50 border border-slate-200">
                  <div className="relative w-24 h-32 rounded-xl bg-slate-200 border-2 border-white flex items-center justify-center overflow-hidden flex-shrink-0">
                    {selectedEleve.photo_url ? (
                      <img src={selectedEleve.photo_url} alt="" className="w-full h-full object-cover" />
                    ) : (
                      <span className="text-xs text-slate-400 font-medium text-center px-1">Aucune photo</span>
                    )}
                    <button
                      onClick={() => setIsPhotoModalOpen(true)}
                      className="absolute bottom-1 right-1 p-1 bg-white/90 text-slate-700 rounded-md hover:bg-white"
                      title="Modifier la photo"
                    >
                      <Camera className="w-3.5 h-3.5" />
                    </button>
                  </div>

                  <div className="space-y-1.5 flex-1 text-center sm:text-left">
                    <div className="flex flex-wrap items-center gap-2 justify-center sm:justify-start">
                      <span className="font-mono text-sm font-bold text-slate-800">
                        {selectedEleve.matricule || 'Non matriculé'}
                      </span>
                      <Badge variant={selectedEleve.sexe === 'M' ? 'info' : 'warning'}>
                        {selectedEleve.sexe === 'M' ? 'Garçon' : 'Fille'}
                      </Badge>
                    </div>
                    <p className="text-xs text-slate-600">
                      Né(e) le {formatDate(selectedEleve.date_naissance)} à {selectedEleve.lieu_naissance}
                    </p>
                    {selectedEleve.adresse && (
                      <p className="text-xs text-slate-500">
                        Adresse : <span className="font-medium text-slate-700">{selectedEleve.adresse}</span>
                      </p>
                    )}
                    <div className="pt-2">
                      <Button variant="outline" size="sm" onClick={() => openEditModal(selectedEleve)}>
                        <Edit3 className="w-3.5 h-3.5" />
                        Modifier les informations
                      </Button>
                    </div>
                  </div>
                </div>

                {/* Inscription courante */}
                <div>
                  <h4 className="text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                    Inscription Année Courante
                  </h4>
                  {selectedEleve.inscription_courante ? (
                    <div className="p-3 bg-emerald-50/70 border border-emerald-200/80 rounded-xl flex items-center justify-between text-xs">
                      <div>
                        <span className="font-semibold text-emerald-900">
                          Classe : {selectedEleve.inscription_courante.classe?.libelle}
                        </span>
                        <span className="block text-[11px] text-emerald-700 mt-0.5">
                          Statut : {selectedEleve.inscription_courante.statut}
                        </span>
                      </div>
                      <Badge variant="success">Inscrit Actif</Badge>
                    </div>
                  ) : (
                    <p className="text-xs text-slate-400 italic">Aucune inscription active cette année.</p>
                  )}
                </div>

                {/* Compte d'accès Espace Élève */}
                <div className="p-4 rounded-xl bg-[#faf6f3] border border-[#e5d8d0] space-y-3">
                  <div className="flex items-center justify-between gap-2">
                    <h4 className="text-xs font-bold text-[#2329A8] uppercase tracking-wider">
                      Accès Espace Élève
                    </h4>
                    {selectedEleve.user_id ? (
                      <Badge variant="success">Compte activé</Badge>
                    ) : (
                      <Badge variant="neutral">Non activé</Badge>
                    )}
                  </div>
                  {selectedEleve.user_id ? (
                    <p className="text-xs text-[#5a607a]">
                      Cet apprenant dispose d&apos;un accès à son espace élève
                      {selectedEleve.compte_email ? ` (${selectedEleve.compte_email})` : ''}.
                    </p>
                  ) : (
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-2">
                      <input
                        type="email"
                        placeholder="eleve@ecole.bj"
                        value={compteEmail}
                        onChange={(e) => setCompteEmail(e.target.value)}
                        className="px-2.5 py-1.5 text-xs bg-white border border-[#d6c8bf] rounded-lg"
                      />
                      <input
                        type="password"
                        placeholder="Mot de passe (8+ car.)"
                        value={comptePassword}
                        onChange={(e) => setComptePassword(e.target.value)}
                        className="px-2.5 py-1.5 text-xs bg-white border border-[#d6c8bf] rounded-lg"
                      />
                      <Button
                        size="sm"
                        variant="primary"
                        isLoading={creatingCompte}
                        disabled={!compteEmail || comptePassword.length < 8}
                        onClick={async () => {
                          setCreatingCompte(true);
                          try {
                            const res = await directeurService.creerCompteEleve(selectedEleve.id, {
                              email: compteEmail,
                              password: comptePassword,
                            });
                            setSelectedEleve(res.eleve || { ...selectedEleve, user_id: res.compte?.id, compte_email: compteEmail });
                            setCompteEmail('');
                            setComptePassword('');
                            success('Compte d\'accès élève créé avec succès.');
                            queryClient.invalidateQueries({ queryKey: ['eleves'] });
                          } catch (err: any) {
                            toastError(err?.message || 'Erreur lors de la création du compte élève.');
                          } finally {
                            setCreatingCompte(false);
                          }
                        }}
                      >
                        Activer l&apos;accès
                      </Button>
                    </div>
                  )}
                </div>

                {/* Parents / Tuteurs */}
                <div>
                  <h4 className="text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                    Filiations & Contacts Parents
                  </h4>
                  {selectedEleve.parents && selectedEleve.parents.length > 0 ? (
                    <div className="space-y-2">
                      {selectedEleve.parents.map((p: any) => (
                        <div
                          key={p.id}
                          className="p-2.5 rounded-lg border border-slate-200 text-xs flex justify-between items-center"
                        >
                          <div>
                            <span className="font-semibold text-slate-800">
                              {p.nom} {p.prenoms}
                            </span>
                            <span className="text-slate-400 text-[11px] block">
                              {p.telephone || 'Sans téléphone'} &bull; {p.email || 'Sans email'}
                            </span>
                          </div>
                          <Badge variant="neutral" size="sm">
                            {p.lien || p.lien_parente || 'Parent'}
                          </Badge>
                        </div>
                      ))}
                    </div>
                  ) : (
                    <p className="text-xs text-slate-400 italic">Aucun parent rattaché.</p>
                  )}
                </div>
              </div>
            ) : ficheTab === 'faits' ? (
              <div className="space-y-5">
                {/* Formulaire ajout / modification d'un fait actuel */}
                <form
                  onSubmit={handleSaveFait}
                  className="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3"
                >
                  <div className="flex items-center justify-between">
                    <h4 className="text-xs font-bold text-slate-800 uppercase tracking-wider">
                      {editingFaitId ? 'Modifier le fait sélectionné' : 'Consigner un fait actuel'}
                    </h4>
                    {editingFaitId && (
                      <button
                        type="button"
                        onClick={resetFaitForm}
                        className="text-[11px] font-semibold text-slate-500 hover:text-slate-800"
                      >
                        Annuler la modification
                      </button>
                    )}
                  </div>

                  <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div>
                      <label className="block text-[11px] font-semibold text-slate-700 mb-1">Date</label>
                      <input
                        type="date"
                        value={faitDate}
                        onChange={(e) => setFaitDate(e.target.value)}
                        required
                        className="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg"
                      />
                    </div>
                    <div>
                      <label className="block text-[11px] font-semibold text-slate-700 mb-1">Catégorie</label>
                      <select
                        value={faitType}
                        onChange={(e) => setFaitType(e.target.value as TypeFait)}
                        className="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg"
                      >
                        {Object.entries(TYPE_FAIT_LABELS).map(([k, lbl]) => (
                          <option key={k} value={k}>
                            {lbl}
                          </option>
                        ))}
                      </select>
                    </div>
                    <div>
                      <label className="block text-[11px] font-semibold text-slate-700 mb-1">Niveau</label>
                      <select
                        value={faitGravite}
                        onChange={(e) => setFaitGravite(e.target.value as GraviteFait)}
                        className="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg"
                      >
                        {Object.entries(GRAVITE_LABELS).map(([k, lbl]) => (
                          <option key={k} value={k}>
                            {lbl}
                          </option>
                        ))}
                      </select>
                    </div>
                  </div>

                  <Input
                    label="Titre du fait"
                    placeholder="Ex : Félicitations en mathématiques / Incident en cours / Passage infirmerie"
                    value={faitTitre}
                    onChange={(e) => setFaitTitre(e.target.value)}
                    required
                  />

                  <div>
                    <label className="block text-xs font-semibold text-slate-700 mb-1">Description détaillée</label>
                    <textarea
                      rows={2}
                      value={faitDescription}
                      onChange={(e) => setFaitDescription(e.target.value)}
                      required
                      placeholder="Décrivez précisément les faits observés et les mesures prises..."
                      className="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:border-primary-600"
                    />
                  </div>

                  <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-1">
                    <label className="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                      <input
                        type="checkbox"
                        checked={faitVisibleParent}
                        onChange={(e) => setFaitVisibleParent(e.target.checked)}
                        className="rounded text-primary-600"
                      />
                      Visible par les parents dans leur espace
                    </label>
                    <Button type="submit" variant="primary" size="sm" isLoading={isSavingFait}>
                      {editingFaitId ? 'Enregistrer la modification' : 'Ajouter ce fait'}
                    </Button>
                  </div>
                </form>

                {/* Chronologie des faits */}
                <div className="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                  {loadingFaits ? (
                    <p className="text-xs text-slate-400 text-center py-6">Chargement du suivi...</p>
                  ) : faitsList.length === 0 ? (
                    <p className="text-xs text-slate-400 italic text-center py-6">
                      Aucun fait enregistré pour cet apprenant pour le moment.
                    </p>
                  ) : (
                    faitsList.map((f: any) => (
                      <div
                        key={f.id}
                        className="p-3 rounded-xl border border-slate-200 bg-white space-y-1.5 text-xs"
                      >
                        <div className="flex items-start justify-between gap-2">
                          <div className="flex flex-wrap items-center gap-1.5">
                            <Badge
                              variant={
                                f.type === 'felicitation'
                                  ? 'success'
                                  : f.type === 'discipline' || f.gravite === 'urgent'
                                  ? 'danger'
                                  : f.gravite === 'attention'
                                  ? 'warning'
                                  : 'info'
                              }
                              size="sm"
                            >
                              {TYPE_FAIT_LABELS[f.type as TypeFait] || f.type}
                            </Badge>
                            <span className="font-bold text-slate-900">{f.titre}</span>
                            {f.visible_parent && (
                              <span className="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded">
                                Visible parent
                              </span>
                            )}
                          </div>
                          <div className="flex items-center gap-1 shrink-0">
                            <button
                              type="button"
                              onClick={() => startEditFait(f)}
                              className="p-1 text-slate-500 hover:text-primary-700 rounded"
                              title="Modifier ce fait"
                            >
                              <Edit3 className="w-3.5 h-3.5" />
                            </button>
                            <button
                              type="button"
                              onClick={() => handleDeleteFait(f.id)}
                              className="p-1 text-slate-500 hover:text-red-600 rounded"
                              title="Supprimer ce fait"
                            >
                              <Trash2 className="w-3.5 h-3.5" />
                            </button>
                          </div>
                        </div>
                        <p className="text-slate-600 leading-relaxed">{f.description}</p>
                        <div className="text-[11px] text-slate-400 flex items-center justify-between pt-1 border-t border-slate-100">
                          <span>Le {formatDate(f.date_fait)}</span>
                          {f.auteur?.name && <span>Consigné par {f.auteur.name}</span>}
                        </div>
                      </div>
                    ))
                  )}
                </div>
              </div>
            ) : (
              <div className="space-y-4">
                <div className="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                  <h4 className="text-xs font-bold text-slate-800 uppercase tracking-wider">
                    Émettre un document officiel (avec Logo & QR Code)
                  </h4>
                  <div className="flex flex-wrap gap-2">
                    <Button
                      size="sm"
                      variant="primary"
                      isLoading={emittingDocType === 'certificat_scolarite'}
                      onClick={() => handleEmettreDocument('certificat_scolarite')}
                    >
                      <FileText className="w-3.5 h-3.5" />
                      Certificat de scolarité
                    </Button>
                    <Button
                      size="sm"
                      variant="secondary"
                      isLoading={emittingDocType === 'attestation_inscription'}
                      onClick={() => handleEmettreDocument('attestation_inscription')}
                    >
                      <FileText className="w-3.5 h-3.5" />
                      Attestation d&apos;inscription
                    </Button>
                    <Button
                      size="sm"
                      variant="outline"
                      isLoading={emittingDocType === 'carte_scolaire'}
                      onClick={() => handleEmettreDocument('carte_scolaire')}
                    >
                      <FileText className="w-3.5 h-3.5" />
                      Carte scolaire
                    </Button>
                  </div>
                </div>

                <div className="space-y-2 max-h-72 overflow-y-auto pr-1">
                  {loadingDocuments ? (
                    <p className="text-xs text-slate-400 text-center py-6">Chargement des documents...</p>
                  ) : documentsList.length === 0 ? (
                    <p className="text-xs text-slate-400 italic text-center py-6">
                      Aucun document officiel émis pour cet apprenant.
                    </p>
                  ) : (
                    documentsList.map((doc: any) => (
                      <div
                        key={doc.id}
                        className="p-3 rounded-xl border border-slate-200 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs"
                      >
                        <div>
                          <div className="flex items-center gap-2">
                            <span className="font-mono font-bold text-slate-900">{doc.numero}</span>
                            <Badge variant={doc.statut === 'valide' ? 'success' : 'danger'} size="sm">
                              {doc.statut}
                            </Badge>
                          </div>
                          <p className="text-[11px] text-slate-500 mt-0.5 capitalize">
                            {String(doc.type || '').replace(/_/g, ' ')} · Émis le {formatDate(doc.emis_le)}
                          </p>
                        </div>
                        <div className="flex items-center gap-1.5">
                          <Button
                            size="sm"
                            variant="outline"
                            onClick={() => directeurService.telechargerDocumentPdf(doc.id, `${doc.numero}.pdf`)}
                          >
                            <Download className="w-3.5 h-3.5" />
                            PDF
                          </Button>
                          {doc.statut === 'valide' && (
                            <Button
                              size="sm"
                              variant="ghost"
                              onClick={() => handleRevoquerDocument(doc.id)}
                            >
                              <Ban className="w-3.5 h-3.5 text-red-600" />
                              Révoquer
                            </Button>
                          )}
                        </div>
                      </div>
                    ))
                  )}
                </div>
              </div>
            )}
          </div>
        </Modal>
      )}

      {/* Modal Changement de Photo */}
      <Modal
        isOpen={isPhotoModalOpen}
        onClose={() => setIsPhotoModalOpen(false)}
        title="Mettre à jour la photo"
        description="Fichier JPG/PNG, max 2 Mo (redimensionné automatiquement)."
      >
        <div className="space-y-4">
          <input
            type="file"
            accept="image/png, image/jpeg"
            onChange={(e) => setPhotoFile(e.target.files?.[0] || null)}
            className="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100"
          />

          <div className="flex justify-between items-center pt-3 border-t border-slate-100">
            {selectedEleve?.photo_url && (
              <Button variant="danger" size="sm" onClick={handleDeletePhoto}>
                <Trash2 className="w-3.5 h-3.5" />
                Supprimer la photo
              </Button>
            )}
            <div className="flex gap-2 ml-auto">
              <Button variant="outline" size="sm" onClick={() => setIsPhotoModalOpen(false)}>
                Annuler
              </Button>
              <Button variant="primary" size="sm" disabled={!photoFile} onClick={handleUploadPhoto}>
                Enregistrer
              </Button>
            </div>
          </div>
        </div>
      </Modal>
    </div>
  );
};
