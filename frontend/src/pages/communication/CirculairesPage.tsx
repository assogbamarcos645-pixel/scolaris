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
import { Megaphone, Plus, Trash2, Mail, Send, CheckCheck } from 'lucide-react';

export const CirculairesPage: React.FC = () => {
  const { user, hasPermission } = useAuth();
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const canPublish = Boolean(
    user && ROLES_ENCADREMENT.includes(user.role) && hasPermission('parametres.gerer', 'eleves.gerer', 'pedagogie.gerer')
  );

  const [activeTab, setActiveTab] = useState<'circulaires' | 'messagerie'>('circulaires');
  const [boite, setBoite] = useState<'tous' | 'recus' | 'envoyes'>('tous');

  const [modalOpen, setModalOpen] = useState(false);
  const [msgModalOpen, setMsgModalOpen] = useState(false);
  const [saving, setSaving] = useState(false);
  const [form, setForm] = useState({
    cible: 'tous',
    classe_id: '',
    titre: '',
    contenu: '',
    priorite: 'normale',
  });

  const [msgForm, setMsgForm] = useState({
    destinataire_id: '',
    objet: '',
    contenu: '',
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

  const { data: messagerieData, isLoading: loadingMessages } = useQuery<{
    data: any[];
    non_lus: number;
  }>({
    queryKey: ['messagerie-directe', boite],
    queryFn: async () => (await api.get('/messagerie/messages', { params: { boite } })).data,
  });

  const { data: contacts = [] } = useQuery<any[]>({
    queryKey: ['messagerie-contacts'],
    queryFn: async () => (await api.get('/messagerie/contacts')).data?.data || [],
    enabled: activeTab === 'messagerie' || msgModalOpen,
  });

  const messagesDirects = messagerieData?.data || [];
  const nonLus = messagerieData?.non_lus || 0;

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

  const handleSendMessage = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!msgForm.destinataire_id || !msgForm.objet.trim() || !msgForm.contenu.trim()) {
      toastError('Veuillez choisir un destinataire et renseigner l\'objet et le message.');
      return;
    }
    setSaving(true);
    try {
      await api.post('/messagerie/messages', {
        destinataire_id: Number(msgForm.destinataire_id),
        objet: msgForm.objet.trim(),
        contenu: msgForm.contenu.trim(),
      });
      success('Message envoyé avec succès.');
      setMsgModalOpen(false);
      setMsgForm({ destinataire_id: '', objet: '', contenu: '' });
      queryClient.invalidateQueries({ queryKey: ['messagerie-directe'] });
    } catch (err: any) {
      toastError(err?.message || 'Impossible d\'envoyer le message.');
    } finally {
      setSaving(false);
    }
  };

  const handleMarquerLu = async (id: number) => {
    try {
      await api.post(`/messagerie/messages/${id}/lu`);
      queryClient.invalidateQueries({ queryKey: ['messagerie-directe'] });
    } catch {
      // silencieux
    }
  };

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Communication Officielle & Messagerie"
        title="Circulaires & Messagerie directe"
        subtitle="Annonces officielles (convocations, réunions, jours fériés) et échanges directs sécurisés entre l'administration, les enseignants et les parents."
        actions={
          <div className="flex items-center gap-2 flex-wrap">
            {activeTab === 'circulaires' && canPublish && (
              <Button
                size="sm"
                onClick={() => setModalOpen(true)}
                className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
              >
                <Plus className="w-4 h-4" />
                Publier une circulaire
              </Button>
            )}
            {activeTab === 'messagerie' && (
              <Button
                size="sm"
                onClick={() => setMsgModalOpen(true)}
                className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
              >
                <Send className="w-4 h-4" />
                Nouveau message
              </Button>
            )}
          </div>
        }
        footer={
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div className="flex items-center gap-1.5" role="tablist">
              <button
                type="button"
                role="tab"
                aria-selected={activeTab === 'circulaires'}
                onClick={() => setActiveTab('circulaires')}
                className={`inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                  activeTab === 'circulaires'
                    ? 'bg-[#2329A8] text-white'
                    : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'
                }`}
              >
                <Megaphone className="w-3.5 h-3.5" />
                Circulaires ({circulaires.length})
              </button>
              <button
                type="button"
                role="tab"
                aria-selected={activeTab === 'messagerie'}
                onClick={() => setActiveTab('messagerie')}
                className={`inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                  activeTab === 'messagerie'
                    ? 'bg-[#2329A8] text-white'
                    : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'
                }`}
              >
                <Mail className="w-3.5 h-3.5" />
                Messagerie directe
                {nonLus > 0 && (
                  <span className="ml-1 px-1.5 py-0.5 text-[10px] rounded-full bg-[#FF6624] text-white">
                    {nonLus}
                  </span>
                )}
              </button>
            </div>

            {activeTab === 'messagerie' && (
              <div className="flex items-center gap-1.5">
                {(['tous', 'recus', 'envoyes'] as const).map((b) => (
                  <button
                    key={b}
                    type="button"
                    onClick={() => setBoite(b)}
                    className={`px-2.5 py-1 rounded-md text-xs font-semibold transition-colors ${
                      boite === b
                        ? 'bg-[#2329A8] text-white'
                        : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#5a607a] dark:text-[#9aa3c7]'
                    }`}
                  >
                    {b === 'tous' ? 'Tous' : b === 'recus' ? 'Reçus' : 'Envoyés'}
                  </button>
                ))}
              </div>
            )}
          </div>
        }
      />

      {activeTab === 'circulaires' ? (
        isLoading ? (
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
        )
      ) : loadingMessages ? (
        <div className="py-16 flex justify-center"><Spinner size="lg" /></div>
      ) : messagesDirects.length === 0 ? (
        <EmptyState
          title="Aucun message direct"
          description="Démarrez une conversation sécurisée avec la direction, un enseignant ou un parent."
        />
      ) : (
        <div className="space-y-3">
          {messagesDirects.map((m) => {
            const isUnread = !m.est_envoye && !m.lu_le;
            return (
              <Card key={m.id}>
                <div className="flex items-start justify-between gap-3">
                  <div className="space-y-1.5 flex-1">
                    <div className="flex items-center gap-2 flex-wrap">
                      <Badge variant={m.est_envoye ? 'neutral' : isUnread ? 'warning' : 'info'} size="sm">
                        {m.est_envoye ? 'Envoyé' : isUnread ? 'Non lu' : 'Reçu'}
                      </Badge>
                      <span className="text-xs font-semibold text-[#181b2e] dark:text-white">
                        {m.est_envoye
                          ? `À : ${m.destinataire?.name || 'Destinataire'} (${m.destinataire?.role || ''})`
                          : `De : ${m.expediteur?.name || 'Expéditeur'} (${m.expediteur?.role || ''})`}
                      </span>
                      {m.eleve && (
                        <Badge variant="neutral" size="sm">
                          Élève : {m.eleve.nom_complet}
                        </Badge>
                      )}
                      <span className="text-[11px] text-[#848aa3]">{m.created_at}</span>
                    </div>
                    <h3 className="font-display text-sm font-bold text-[#181b2e] dark:text-white">
                      {m.objet}
                    </h3>
                    <p className="text-xs sm:text-sm text-[#4e546d] dark:text-[#c7d0f0] whitespace-pre-line">
                      {m.contenu}
                    </p>
                  </div>
                  {isUnread && (
                    <Button
                      variant="outline"
                      size="sm"
                      onClick={() => handleMarquerLu(m.id)}
                    >
                      <CheckCheck className="w-3.5 h-3.5" />
                      Marquer lu
                    </Button>
                  )}
                </div>
              </Card>
            );
          })}
        </div>
      )}

      {/* Modal Circulaire */}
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
            placeholder="Ex. Convocation réunion parents / Jour férié"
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

      {/* Modal Message Direct */}
      <Modal isOpen={msgModalOpen} onClose={() => setMsgModalOpen(false)} title="Envoyer un message direct">
        <form onSubmit={handleSendMessage} className="space-y-4">
          <div>
            <label className="block text-xs font-semibold mb-1">Destinataire *</label>
            <select
              required
              value={msgForm.destinataire_id}
              onChange={(e) => setMsgForm({ ...msgForm, destinataire_id: e.target.value })}
              className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
            >
              <option value="">Choisir un contact autorisé...</option>
              {contacts.map((ct: any) => (
                <option key={ct.id} value={ct.id}>
                  {ct.name} — {ct.role}
                </option>
              ))}
            </select>
          </div>

          <Input
            label="Objet *"
            required
            placeholder="Ex. Rendez-vous pédagogique / Suivi d'absence"
            value={msgForm.objet}
            onChange={(e) => setMsgForm({ ...msgForm, objet: e.target.value })}
          />

          <div>
            <label className="block text-xs font-semibold mb-1">Message *</label>
            <textarea
              required
              rows={4}
              value={msgForm.contenu}
              onChange={(e) => setMsgForm({ ...msgForm, contenu: e.target.value })}
              className="w-full p-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              placeholder="Écrivez votre message..."
            />
          </div>

          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setMsgModalOpen(false)}>Annuler</Button>
            <Button type="submit" isLoading={saving}>Envoyer</Button>
          </div>
        </form>
      </Modal>
    </div>
  );
};
