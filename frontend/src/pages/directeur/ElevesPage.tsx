import React, { useState, useEffect } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { directeurService } from '../../services/directeurService';
import { Table, Column } from '../../components/ui/Table';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Input } from '../../components/ui/Input';
import { Modal } from '../../components/ui/Modal';
import { Badge } from '../../components/ui/Badge';
import { useToast } from '../../components/ui/Toast';
import { formatDate } from '../../utils/formatters';
import { Search, Plus, UserPlus, Eye, Upload, Trash2, Camera } from 'lucide-react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import * as z from 'zod';

const eleveSchema = z.object({
  nom: z.string().min(1, 'Le nom est obligatoire.'),
  prenoms: z.string().min(1, 'Les prénoms sont obligatoires.'),
  sexe: z.enum(['M', 'F']),
  date_naissance: z.string().min(1, 'La date de naissance est obligatoire.'),
  lieu_naissance: z.string().min(1, 'Le lieu de naissance est obligatoire.'),
  nationalite: z.string(),
});

type EleveFormData = z.infer<typeof eleveSchema>;

export const ElevesPage: React.FC = () => {
  const [recherche, setRecherche] = useState('');
  const [debouncedRecherche, setDebouncedRecherche] = useState('');
  const [page, setPage] = useState(1);

  useEffect(() => {
    const timer = setTimeout(() => setDebouncedRecherche(recherche), 300);
    return () => clearTimeout(timer);
  }, [recherche]);
  const [selectedEleve, setSelectedEleve] = useState<any | null>(null);
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [isPhotoModalOpen, setIsPhotoModalOpen] = useState(false);
  const [photoFile, setPhotoFile] = useState<File | null>(null);

  const queryClient = useQueryClient();
  const { success, error: toastError } = useToast();

  const { data, isLoading, refetch } = useQuery({
    queryKey: ['eleves', page, debouncedRecherche],
    queryFn: () => directeurService.getEleves({ page, recherche: debouncedRecherche }),
  });

  const { register, handleSubmit, reset, formState: { errors, isSubmitting } } = useForm<EleveFormData>({
    resolver: zodResolver(eleveSchema),
    defaultValues: {
      nom: '',
      prenoms: '',
      sexe: 'M',
      date_naissance: '2014-01-01',
      lieu_naissance: 'Cotonou',
      nationalite: 'Béninoise',
    },
  });

  const onSubmitCreate = async (formData: EleveFormData) => {
    try {
      await directeurService.createEleve(formData);
      success('Élève créé avec succès.');
      setIsModalOpen(false);
      reset();
      refetch();
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la création de l\'élève.');
    }
  };

  const handleUploadPhoto = async () => {
    if (!selectedEleve || !photoFile) return;
    try {
      await directeurService.uploadPhoto(selectedEleve.id, photoFile);
      success('Photo mise à jour avec succès.');
      setIsPhotoModalOpen(false);
      setPhotoFile(null);
      // Recharger fiche élève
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
          <div className="w-7 h-7 rounded-full bg-slate-100 flex items-center justify-center font-bold text-[11px] text-slate-600 overflow-hidden">
            {e.photo_url ? (
              <img src={e.photo_url} alt="" className="w-full h-full object-cover" />
            ) : (
              e.nom.charAt(0)
            )}
          </div>
          <div>
            <p className="font-medium text-slate-900 text-xs">{e.nom} {e.prenoms}</p>
            <p className="text-[10px] text-slate-400">{e.sexe === 'M' ? 'Masculin' : 'Féminin'}</p>
          </div>
        </div>
      ),
    },
    {
      key: 'classe',
      header: 'Classe Actuelle',
      render: (e) => (
        e.inscription_courante?.classe?.libelle ? (
          <Badge variant="info" size="sm">{e.inscription_courante.classe.libelle}</Badge>
        ) : (
          <span className="text-slate-400 text-xs">Non inscrit</span>
        )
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
        <Button
          variant="outline"
          size="sm"
          onClick={async () => {
            const detail = await directeurService.getEleve(e.id);
            setSelectedEleve(detail);
          }}
        >
          <Eye className="w-3.5 h-3.5" />
          Fiche
        </Button>
      ),
    },
  ];

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Gestion des Élèves</h2>
          <p className="text-xs text-slate-500 mt-1">
            Répertoire scolaire, fiches individuelles, filiations et photos.
          </p>
        </div>
        <Button variant="primary" size="sm" onClick={() => setIsModalOpen(true)}>
          <Plus className="w-3.5 h-3.5" />
          Nouvel Élève
        </Button>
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

      {/* Modal Nouvel Élève */}
      <Modal
        isOpen={isModalOpen}
        onClose={() => setIsModalOpen(false)}
        title="Ajouter un nouvel élève"
        description="Remplissez les informations de base de l'élève."
      >
        <form onSubmit={handleSubmit(onSubmitCreate)} className="space-y-4">
          <Input label="Nom" placeholder="KOUASSI" error={errors.nom?.message} {...register('nom')} />
          <Input label="Prénoms" placeholder="Jean-Marc" error={errors.prenoms?.message} {...register('prenoms')} />
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Sexe</label>
              <select className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg" {...register('sexe')}>
                <option value="M">Masculin (M)</option>
                <option value="F">Féminin (F)</option>
              </select>
            </div>
            <Input label="Date de naissance" type="date" error={errors.date_naissance?.message} {...register('date_naissance')} />
          </div>
          <Input label="Lieu de naissance" placeholder="Abidjan" error={errors.lieu_naissance?.message} {...register('lieu_naissance')} />
          <Input label="Nationalité" placeholder="Ivoirienne" error={errors.nationalite?.message} {...register('nationalite')} />

          <div className="flex justify-end gap-2 pt-3">
            <Button variant="outline" type="button" onClick={() => setIsModalOpen(false)}>Annuler</Button>
            <Button variant="primary" type="submit" isLoading={isSubmitting}>Enregistrer</Button>
          </div>
        </form>
      </Modal>

      {/* Modal Fiche Élève */}
      {selectedEleve && (
        <Modal
          isOpen={!!selectedEleve}
          onClose={() => setSelectedEleve(null)}
          title={`Fiche de l'Élève : ${selectedEleve.nom} ${selectedEleve.prenoms}`}
          maxWidth="lg"
        >
          <div className="space-y-6">
            <div className="flex flex-col sm:flex-row items-center gap-5 p-4 rounded-xl bg-slate-50 border border-slate-200">
              <div className="relative w-24 h-32 rounded-xl bg-slate-200 border-2 border-white shadow-sm flex items-center justify-center overflow-hidden flex-shrink-0">
                {selectedEleve.photo_url ? (
                  <img src={selectedEleve.photo_url} alt="" className="w-full h-full object-cover" />
                ) : (
                  <span className="text-xs text-slate-400 font-medium text-center px-1">Aucune photo</span>
                )}
                <button
                  onClick={() => setIsPhotoModalOpen(true)}
                  className="absolute bottom-1 right-1 p-1 bg-white/90 text-slate-700 rounded-md shadow-xs hover:bg-white"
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
                <p className="text-xs text-slate-500">
                  Nationalité : <span className="font-medium text-slate-700">{selectedEleve.nationalite || 'Ivoirienne'}</span>
                </p>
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

            {/* Parents / Tuteurs */}
            <div>
              <h4 className="text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">
                Filiations & Contacts Parents
              </h4>
              {selectedEleve.parents && selectedEleve.parents.length > 0 ? (
                <div className="space-y-2">
                  {selectedEleve.parents.map((p: any) => (
                    <div key={p.id} className="p-2.5 rounded-lg border border-slate-200 text-xs flex justify-between items-center">
                      <div>
                        <span className="font-semibold text-slate-800">{p.nom} {p.prenoms}</span>
                        <span className="text-slate-400 text-[11px] block">{p.telephone || 'Sans téléphone'} &bull; {p.email || 'Sans email'}</span>
                      </div>
                      <Badge variant="neutral" size="sm">{p.lien || p.lien_parente || 'Parent'}</Badge>
                    </div>
                  ))}
                </div>
              ) : (
                <p className="text-xs text-slate-400 italic">Aucun parent rattaché.</p>
              )}
            </div>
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
              <Button variant="outline" size="sm" onClick={() => setIsPhotoModalOpen(false)}>Annuler</Button>
              <Button variant="primary" size="sm" disabled={!photoFile} onClick={handleUploadPhoto}>
                <Upload className="w-3.5 h-3.5" />
                Téléverser
              </Button>
            </div>
          </div>
        </div>
      </Modal>
    </div>
  );
};
