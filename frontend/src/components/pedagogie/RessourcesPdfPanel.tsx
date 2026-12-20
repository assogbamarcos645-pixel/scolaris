import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { Card } from '../ui/Card';
import { Button } from '../ui/Button';
import { Badge } from '../ui/Badge';
import { Modal } from '../ui/Modal';
import { Input } from '../ui/Input';
import { Spinner } from '../ui/Spinner';
import { EmptyState } from '../ui/EmptyState';
import { useToast } from '../ui/Toast';
import { FileText, Download, Upload, Trash2 } from 'lucide-react';

interface Props {
  canUpload: boolean;
  classesOptions: Array<{ id: number; libelle: string }>;
  matieresOptions: Array<{ id: number; libelle: string }>;
  selectedClasseId?: string;
}

const CAT_LABELS: Record<string, string> = {
  cours: 'Cours',
  exercice: 'Exercice / TD',
  corrige: 'Corrigé',
  annale: 'Annale / Sujet',
};

export const RessourcesPdfPanel: React.FC<Props> = ({
  canUpload,
  classesOptions,
  matieresOptions,
  selectedClasseId,
}) => {
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const [modalOpen, setModalOpen] = useState(false);
  const [saving, setSaving] = useState(false);
  const [file, setFile] = useState<File | null>(null);
  const [form, setForm] = useState({
    classe_id: selectedClasseId || '',
    matiere_id: '',
    categorie: 'cours',
    titre: '',
    description: '',
    date_limite: '',
  });

  const { data: ressources = [], isLoading } = useQuery<any[]>({
    queryKey: ['ressources-pdf', selectedClasseId],
    queryFn: async () =>
      (await api.get('/ressources', {
        params: selectedClasseId ? { classe_id: Number(selectedClasseId) } : {},
      })).data?.data || [],
  });

  const handleUpload = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!form.classe_id || !form.titre.trim() || !file) {
      toastError('Veuillez choisir une classe, un titre et un fichier PDF/document.');
      return;
    }
    setSaving(true);
    try {
      const fd = new FormData();
      fd.append('classe_id', form.classe_id);
      if (form.matiere_id) fd.append('matiere_id', form.matiere_id);
      fd.append('categorie', form.categorie);
      fd.append('titre', form.titre.trim());
      if (form.description.trim()) fd.append('description', form.description.trim());
      if (form.date_limite) fd.append('date_limite', form.date_limite);
      fd.append('fichier', file);

      await api.post('/ressources', fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      success('Ressource pédagogique publiée.');
      setModalOpen(false);
      setFile(null);
      setForm((prev) => ({ ...prev, titre: '', description: '', date_limite: '' }));
      queryClient.invalidateQueries({ queryKey: ['ressources-pdf'] });
    } catch (err: any) {
      toastError(err?.message || 'Impossible de déposer cette ressource.');
    } finally {
      setSaving(false);
    }
  };

  const handleDownload = async (r: any) => {
    try {
      const res = await api.get(`/ressources/${r.id}/telecharger`, { responseType: 'blob' });
      const blob = new Blob([res.data], { type: r.fichier_mime || 'application/pdf' });
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = r.fichier_nom_original || `ressource-${r.id}.pdf`;
      document.body.appendChild(a);
      a.click();
      a.remove();
      window.URL.revokeObjectURL(url);
    } catch (err: any) {
      toastError(err?.message || 'Téléchargement impossible.');
    }
  };

  const handleDelete = async (id: number) => {
    if (!window.confirm('Supprimer cette ressource pédagogique ?')) return;
    try {
      await api.delete(`/ressources/${id}`);
      success('Ressource supprimée.');
      queryClient.invalidateQueries({ queryKey: ['ressources-pdf'] });
    } catch (err: any) {
      toastError(err?.message || 'Suppression impossible.');
    }
  };

  return (
    <div className="space-y-4">
      {canUpload && (
        <div className="flex justify-end">
          <Button
            size="sm"
            onClick={() => {
              setForm((prev) => ({ ...prev, classe_id: selectedClasseId || prev.classe_id }));
              setModalOpen(true);
            }}
            className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
          >
            <Upload className="w-4 h-4" />
            Déposer un cours / devoir PDF
          </Button>
        </div>
      )}

      {isLoading ? (
        <div className="py-12 flex justify-center"><Spinner size="lg" /></div>
      ) : ressources.length === 0 ? (
        <EmptyState
          title="Aucune ressource PDF déposée"
          description="Les cours, exercices et corrigés en PDF mis à disposition par les enseignants apparaîtront ici."
        />
      ) : (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          {ressources.map((r) => (
            <Card key={r.id}>
              <div className="flex items-start justify-between gap-3">
                <div className="space-y-1.5 flex-1">
                  <div className="flex items-center gap-2 flex-wrap">
                    <FileText className="w-4 h-4 text-[#FF6624]" />
                    <Badge variant="info" size="sm">{CAT_LABELS[r.categorie] || r.categorie}</Badge>
                    {r.classe_libelle && <Badge variant="neutral" size="sm">{r.classe_libelle}</Badge>}
                    {r.matiere_libelle && <Badge variant="neutral" size="sm">{r.matiere_libelle}</Badge>}
                  </div>
                  <h4 className="font-display text-sm font-bold text-[#181b2e] dark:text-white">{r.titre}</h4>
                  {r.description && (
                    <p className="text-xs text-[#4e546d] dark:text-[#c7d0f0]">{r.description}</p>
                  )}
                  <p className="text-[11px] text-[#848aa3]">
                    {r.fichier_nom_original} ({Math.max(1, Math.round((r.fichier_taille || 0) / 1024))} Ko)
                    {r.auteur_nom ? ` · Par ${r.auteur_nom}` : ''}
                    {r.date_limite ? ` · À rendre le ${r.date_limite}` : ''}
                  </p>
                </div>

                <div className="flex items-center gap-1.5 shrink-0">
                  <Button size="sm" variant="outline" onClick={() => handleDownload(r)}>
                    <Download className="w-3.5 h-3.5" />
                    Télécharger
                  </Button>
                  {canUpload && (
                    <button
                      type="button"
                      onClick={() => handleDelete(r.id)}
                      className="p-1.5 text-[#848aa3] hover:text-[#FF6624]"
                      title="Supprimer"
                    >
                      <Trash2 className="w-4 h-4" />
                    </button>
                  )}
                </div>
              </div>
            </Card>
          ))}
        </div>
      )}

      <Modal isOpen={modalOpen} onClose={() => setModalOpen(false)} title="Déposer un cours ou devoir PDF">
        <form onSubmit={handleUpload} className="space-y-3">
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold mb-1">Classe *</label>
              <select
                required
                value={form.classe_id}
                onChange={(e) => setForm({ ...form, classe_id: e.target.value })}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                <option value="">Sélectionner...</option>
                {classesOptions.map((c) => <option key={c.id} value={c.id}>{c.libelle}</option>)}
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Catégorie *</label>
              <select
                value={form.categorie}
                onChange={(e) => setForm({ ...form, categorie: e.target.value })}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                <option value="cours">Cours</option>
                <option value="exercice">Exercice / TD</option>
                <option value="corrige">Corrigé</option>
                <option value="annale">Annale / Sujet</option>
              </select>
            </div>
          </div>

          {matieresOptions.length > 0 && (
            <div>
              <label className="block text-xs font-semibold mb-1">Matière (optionnel)</label>
              <select
                value={form.matiere_id}
                onChange={(e) => setForm({ ...form, matiere_id: e.target.value })}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                <option value="">Toutes matières</option>
                {matieresOptions.map((m) => <option key={m.id} value={m.id}>{m.libelle}</option>)}
              </select>
            </div>
          )}

          <Input
            label="Titre *"
            required
            placeholder="Ex. Fiche TD — Équations du 1er degré"
            value={form.titre}
            onChange={(e) => setForm({ ...form, titre: e.target.value })}
          />

          <Input
            label="Description (optionnel)"
            value={form.description}
            onChange={(e) => setForm({ ...form, description: e.target.value })}
          />

          <div className="grid grid-cols-2 gap-3">
            <Input
              label="Date limite (si exercice)"
              type="date"
              value={form.date_limite}
              onChange={(e) => setForm({ ...form, date_limite: e.target.value })}
            />
            <div>
              <label className="block text-xs font-semibold mb-1">Fichier PDF / Document *</label>
              <input
                type="file"
                required
                accept=".pdf,.doc,.docx,.png,.jpg,.jpeg"
                onChange={(e) => setFile(e.target.files?.[0] || null)}
                className="w-full text-xs pt-2"
              />
            </div>
          </div>

          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setModalOpen(false)}>Annuler</Button>
            <Button type="submit" isLoading={saving}>Publier</Button>
          </div>
        </form>
      </Modal>
    </div>
  );
};
