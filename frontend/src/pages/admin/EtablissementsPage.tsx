import React, { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { adminService } from '../../services/adminService';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Modal } from '../../components/ui/Modal';
import { Input } from '../../components/ui/Input';
import { Select } from '../../components/ui/Select';
import { Spinner } from '../../components/ui/Spinner';
import { ErrorState } from '../../components/ui/ErrorState';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import { Etablissement } from '../../types';
import { Plus, School, MapPin, Phone, Mail, Edit3, Upload, Trash2 } from 'lucide-react';

const TYPES_ETABLISSEMENT = [
  { value: 'ceg', label: 'CEG (Collège d\'Enseignement Général)' },
  { value: 'cpeg', label: 'CPEG (Collège Privé d\'Enseignement Général)' },
  { value: 'lycee', label: 'Lycée' },
  { value: 'autre', label: 'Autre établissement' },
];

export const EtablissementsPage: React.FC = () => {
  const queryClient = useQueryClient();
  const { success, error: toastError } = useToast();

  const [page, setPage] = useState(1);
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [editing, setEditing] = useState<Etablissement | null>(null);
  const [isUploadingLogo, setIsUploadingLogo] = useState(false);
  const [form, setForm] = useState({
    nom: '',
    code: '',
    type: 'ceg',
    adresse: '',
    telephone: '',
    email: '',
  });

  const { data, isLoading, isError, error, refetch } = useQuery({
    queryKey: ['admin-etablissements', page],
    queryFn: () => adminService.getEtablissements(page),
  });

  const etablissements: Etablissement[] = data?.data || (Array.isArray(data) ? data : []);
  const currentPage = data?.current_page ?? data?.meta?.current_page ?? page;
  const lastPage = data?.last_page ?? data?.meta?.last_page ?? 1;
  const totalItems = data?.total ?? data?.meta?.total ?? etablissements.length;

  const saveMutation = useMutation({
    mutationFn: () =>
      editing
        ? adminService.updateEtablissement(editing.id, form)
        : adminService.createEtablissement(form),
    onSuccess: () => {
      success(editing ? 'Établissement mis à jour.' : 'Établissement créé avec succès.');
      queryClient.invalidateQueries({ queryKey: ['admin-etablissements'] });
      setIsModalOpen(false);
      setEditing(null);
    },
    onError: (err: any) => {
      toastError(err?.message || 'Erreur lors de l\'enregistrement de l\'établissement.');
    },
  });

  const openCreate = () => {
    setEditing(null);
    setForm({ nom: '', code: '', type: 'ceg', adresse: 'Cotonou, Bénin', telephone: '+229 01 ', email: '' });
    setIsModalOpen(true);
  };

  const openEdit = (etab: Etablissement) => {
    setEditing(etab);
    setForm({
      nom: etab.nom || '',
      code: etab.code || '',
      type: etab.type || 'ceg',
      adresse: etab.adresse || '',
      telephone: etab.telephone || '',
      email: etab.email || '',
    });
    setIsModalOpen(true);
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    saveMutation.mutate();
  };

  const handleUploadLogo = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file || !editing) return;
    if (file.size > 512 * 1024) {
      toastError('Le logo ne doit pas dépasser 512 Ko.');
      return;
    }
    setIsUploadingLogo(true);
    try {
      const res = await adminService.uploadLogoEtablissement(editing.id, file);
      setEditing({ ...editing, logo_url: res.logo_url });
      success('Logo de l\'établissement mis à jour.');
      queryClient.invalidateQueries({ queryKey: ['admin-etablissements'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors du téléversement du logo.');
    } finally {
      setIsUploadingLogo(false);
    }
  };

  const handleDeleteLogo = async () => {
    if (!editing) return;
    setIsUploadingLogo(true);
    try {
      await adminService.deleteLogoEtablissement(editing.id);
      setEditing({ ...editing, logo_url: null });
      success('Logo supprimé.');
      queryClient.invalidateQueries({ queryKey: ['admin-etablissements'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de la suppression.');
    } finally {
      setIsUploadingLogo(false);
    }
  };

  if (isLoading) {
    return (
      <div className="flex justify-center py-24">
        <Spinner size="lg" label="Chargement des établissements..." />
      </div>
    );
  }

  if (isError) {
    return (
      <ErrorState
        title="Erreur de chargement"
        message={(error as any)?.message || 'Impossible de charger les établissements.'}
        onRetry={() => refetch()}
      />
    );
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Gestion des Établissements</h2>
          <p className="text-xs text-slate-500 mt-1">
            Créez et administrez les collèges, lycées et écoles sur la plateforme multi-établissements.
          </p>
        </div>
        <Button onClick={openCreate}>
          <Plus className="w-4 h-4" />
          Nouvel établissement
        </Button>
      </div>

      {etablissements.length === 0 ? (
        <EmptyState
          title="Aucun établissement"
          description="Créez votre premier établissement scolaire pour démarrer."
        />
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          {etablissements.map((etab) => (
            <Card key={etab.id}>
              <div className="flex items-start justify-between gap-2 mb-3">
                <div className="flex items-center gap-2.5">
                  <div className="w-10 h-10 rounded-xl bg-primary-50 text-primary-700 flex items-center justify-center overflow-hidden border border-[#e2e8e4]">
                    {etab.logo_url ? (
                      <img src={etab.logo_url} alt={`Logo ${etab.nom}`} className="w-full h-full object-contain p-1" />
                    ) : (
                      <School className="w-5 h-5" />
                    )}
                  </div>
                  <div>
                    <h3 className="text-sm font-bold text-slate-900">{etab.nom}</h3>
                    <span className="text-[11px] font-mono text-slate-500">{etab.code}</span>
                  </div>
                </div>
                <Badge variant={etab.actif !== false ? 'success' : 'neutral'}>
                  {etab.type?.toUpperCase() || 'CEG'}
                </Badge>
              </div>

              <div className="space-y-1.5 text-xs text-slate-600">
                {etab.adresse && (
                  <div className="flex items-center gap-2">
                    <MapPin className="w-3.5 h-3.5 text-slate-400 shrink-0" />
                    <span>{etab.adresse}</span>
                  </div>
                )}
                {etab.telephone && (
                  <div className="flex items-center gap-2">
                    <Phone className="w-3.5 h-3.5 text-slate-400 shrink-0" />
                    <span>{etab.telephone}</span>
                  </div>
                )}
                {etab.email && (
                  <div className="flex items-center gap-2">
                    <Mail className="w-3.5 h-3.5 text-slate-400 shrink-0" />
                    <span>{etab.email}</span>
                  </div>
                )}
              </div>

              <div className="pt-3 mt-4 border-t border-slate-100 flex justify-end">
                <Button variant="ghost" size="sm" onClick={() => openEdit(etab)}>
                  <Edit3 className="w-3.5 h-3.5" />
                  Modifier
                </Button>
              </div>
            </Card>
          ))}
        </div>
      )}

      {lastPage > 1 && (
        <div className="flex items-center justify-between pt-2 text-xs text-slate-600">
          <span>
            Page {currentPage} sur {lastPage} ({totalItems} établissements)
          </span>
          <div className="flex items-center gap-2">
            <Button
              variant="outline"
              size="sm"
              disabled={currentPage <= 1}
              onClick={() => setPage((p) => Math.max(1, p - 1))}
            >
              Précédent
            </Button>
            <Button
              variant="outline"
              size="sm"
              disabled={currentPage >= lastPage}
              onClick={() => setPage((p) => Math.min(lastPage, p + 1))}
            >
              Suivant
            </Button>
          </div>
        </div>
      )}

      <Modal
        isOpen={isModalOpen}
        onClose={() => setIsModalOpen(false)}
        title={editing ? 'Modifier l\'établissement' : 'Nouvel établissement'}
      >
        <form onSubmit={handleSubmit} className="space-y-4">
          <Input
            label="Nom de l'établissement"
            required
            placeholder="Ex : CEG Sainte-Rita"
            value={form.nom}
            onChange={(e) => setForm({ ...form, nom: e.target.value })}
          />
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <Input
              label="Code unique"
              required
              placeholder="Ex : CEG-SR-01"
              value={form.code}
              onChange={(e) => setForm({ ...form, code: e.target.value })}
            />
            <Select
              label="Type"
              options={TYPES_ETABLISSEMENT}
              value={form.type}
              onChange={(e) => setForm({ ...form, type: e.target.value })}
            />
          </div>
          <Input
            label="Adresse"
            placeholder="Ex : Cotonou, Bénin"
            value={form.adresse}
            onChange={(e) => setForm({ ...form, adresse: e.target.value })}
          />
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <Input
              label="Téléphone (Bénin)"
              placeholder="+229 01 21 30 00 00"
              value={form.telephone}
              onChange={(e) => setForm({ ...form, telephone: e.target.value })}
            />
            <Input
              label="E-mail"
              type="email"
              placeholder="contact@ecole.bj"
              value={form.email}
              onChange={(e) => setForm({ ...form, email: e.target.value })}
            />
          </div>
          {editing && (
            <div className="pt-2 border-t border-slate-100">
              <label className="block text-xs font-semibold text-slate-700 mb-2">
                Logo / Insigne officiel (imprimé sur tous les documents)
              </label>
              <div className="flex items-center gap-3">
                <div className="w-14 h-14 rounded-lg border border-[#e2e8e4] bg-[#f8faf8] flex items-center justify-center overflow-hidden shrink-0">
                  {editing.logo_url ? (
                    <img src={editing.logo_url} alt="Logo" className="w-full h-full object-contain p-1" />
                  ) : (
                    <School className="w-6 h-6 text-slate-300" />
                  )}
                </div>
                <div className="flex flex-wrap items-center gap-2">
                  <label className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 bg-white hover:bg-slate-50 cursor-pointer">
                    <Upload className="w-3.5 h-3.5" />
                    {isUploadingLogo ? 'Envoi...' : editing.logo_url ? 'Remplacer' : 'Importer'}
                    <input
                      type="file"
                      accept="image/png,image/jpeg,image/webp,image/svg+xml"
                      onChange={handleUploadLogo}
                      disabled={isUploadingLogo}
                      className="hidden"
                    />
                  </label>
                  {editing.logo_url && (
                    <Button
                      type="button"
                      variant="ghost"
                      size="sm"
                      disabled={isUploadingLogo}
                      onClick={handleDeleteLogo}
                    >
                      <Trash2 className="w-3.5 h-3.5 text-red-600" />
                      Supprimer
                    </Button>
                  )}
                </div>
              </div>
            </div>
          )}
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="ghost" onClick={() => setIsModalOpen(false)}>
              Annuler
            </Button>
            <Button type="submit" isLoading={saveMutation.isPending}>
              {editing ? 'Enregistrer' : 'Créer'}
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  );
};
