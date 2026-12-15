import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { useAuth } from '../../context/AuthContext';
import { ROLES_ENCADREMENT } from '../../types';
import { directeurService } from '../../services/directeurService';
import { HeroBanner } from '../../components/dashboard/DashboardWidgets';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Modal } from '../../components/ui/Modal';
import { Input } from '../../components/ui/Input';
import { Spinner } from '../../components/ui/Spinner';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import { Megaphone, Plus, Trash2 } from 'lucide-react';

export const CirculairesPage: React.FC = () => {
  const { user, hasPermission } = useAuth();
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const canPublish = Boolean(
    user && ROLES_ENCADREMENT.includes(user.role) && hasPermission('parametres.gerer', 'eleves.gerer', 'pedagogie.gerer')
  );

  const [modalOpen, setModalOpen] = useState(false);
  const [saving, setSaving] = useState(false);
  const [form, setForm] = useState({
    cible: 'tous',
    classe_id: '',
    titre: '',
    contenu: '',
    priorite: 'normale',
  });

  const { data: circulaires = [], isLoading } = useQuery<any[]>({
    queryKey: ['circulaires'],
    queryFn: async () => (await api.get('/circulaires')).data?.data || [],
  });

  const { data: classes = [] } = useQuery<any[]>({
    queryKey: ['circ-classes'],
    queryFn: () => directeurService.getClasses(),
    enabled: canPublish,
  });

  const handlePublish = async (e: React.FormEvent) => {
    e.preventDefault();
    setSaving(true);
    try {
      await api.post('/circulaires', {
        ...form,
        classe_id: form.cible === 'classe' && form.classe_id ? Number(form.classe_id) : null,
      });
      success('Circulaire officielle publiée.');
      setModalOpen(false);
      setForm({ cible: 'tous', classe_id: '', titre: '', contenu: '', priorite: 'normale' });
      queryClient.invalidateQueries({ queryKey: ['circulaires'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de la publication.');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (id: number) => {
    if (!window.confirm('Supprimer cette circulaire ?')) return;
    try {
      await api.delete(`/circulaires/${id}`);
      success('Circulaire supprimée.');
      queryClient.invalidateQueries({ queryKey: ['circulaires'] });
    } catch (err: any) {
      toastError(err?.message || 'Impossible de supprimer.');
    }
  };

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Communication Officielle"
        title="Circulaires & Annonces de la Direction"
        subtitle="Notes de service, réunions de rentrée et communications ciblées par rôle ou par classe."
        actions={
          canPublish ? (
            <Button
              size="sm"
              onClick={() => setModalOpen(true)}
              className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
            >
              <Plus className="w-4 h-4" />
              Publier une circulaire
            </Button>
          ) : undefined
        }
      />

      {isLoading ? (
        <div className="py-16 flex justify-center"><Spinner size="lg" /></div>
      ) : circulaires.length === 0 ? (
        <EmptyState
          title="Aucune circulaire publiée"
          description="Les annonces et circulaires officielles de l'établissement apparaîtront ici."
        />
      ) : (
        <div className="space-y-4">
          {circulaires.map((c) => (
            <Card key={c.id}>
              <div className="flex items-start justify-between gap-3">
                <div className="space-y-2 flex-1">
                  <div className="flex items-center gap-2 flex-wrap">
                    <Megaphone className="w-4 h-4 text-[#FF6624]" />
                    <Badge
                      variant={c.priorite === 'urgente' ? 'danger' : c.priorite === 'importante' ? 'warning' : 'info'}
                      size="sm"
                    >
                      {c.priorite}
                    </Badge>
                    <Badge variant="neutral" size="sm">
                      {c.cible === 'classe' && c.classe_libelle ? `Classe ${c.classe_libelle}` : `Cible : ${c.cible}`}
                    </Badge>
                    <span className="text-[11px] text-[#848aa3]">{c.publie_le} · {c.auteur}</span>
                  </div>
                  <h3 className="font-display text-base font-bold text-[#181b2e] dark:text-white">{c.titre}</h3>
                  <p className="text-xs sm:text-sm text-[#4e546d] dark:text-[#c7d0f0] whitespace-pre-line leading-relaxed">
                    {c.contenu}
                  </p>
                </div>
                {canPublish && (
                  <button
                    type="button"
                    onClick={() => handleDelete(c.id)}
                    className="text-[#848aa3] hover:text-[#FF6624]"
                    title="Supprimer"
                  >
                    <Trash2 className="w-4 h-4" />
                  </button>
                )}
              </div>
            </Card>
          ))}
        </div>
      )}

      <Modal isOpen={modalOpen} onClose={() => setModalOpen(false)} title="Publier une circulaire officielle">
        <form onSubmit={handlePublish} className="space-y-4">
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold mb-1">Destinataires *</label>
              <select
                value={form.cible}
                onChange={(e) => setForm({ ...form, cible: e.target.value })}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                <option value="tous">Tout l&apos;établissement</option>
                <option value="parents">Parents uniquement</option>
                <option value="enseignants">Enseignants uniquement</option>
                <option value="eleves">Élèves uniquement</option>
                <option value="classe">Une classe spécifique</option>
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Priorité</label>
              <select
                value={form.priorite}
                onChange={(e) => setForm({ ...form, priorite: e.target.value })}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                <option value="normale">Normale</option>
                <option value="importante">Importante</option>
                <option value="urgente">Urgente</option>
              </select>
            </div>
          </div>

          {form.cible === 'classe' && (
            <div>
              <label className="block text-xs font-semibold mb-1">Classe cible *</label>
              <select
                required
                value={form.classe_id}
                onChange={(e) => setForm({ ...form, classe_id: e.target.value })}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                <option value="">Sélectionner une classe...</option>
                {classes.map((c: any) => <option key={c.id} value={c.id}>{c.libelle}</option>)}
              </select>
            </div>
          )}

          <Input
            label="Objet / Titre *"
            required
            placeholder="Ex. Calendrier des compositions du 1er Trimestre"
            value={form.titre}
            onChange={(e) => setForm({ ...form, titre: e.target.value })}
          />

          <div>
            <label className="block text-xs font-semibold mb-1">Message officiel *</label>
            <textarea
              required
              rows={4}
              value={form.contenu}
              onChange={(e) => setForm({ ...form, contenu: e.target.value })}
              className="w-full p-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              placeholder="Rédigez votre communiqué..."
            />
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
