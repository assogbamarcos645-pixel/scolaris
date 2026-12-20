import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../../lib/api';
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
import { BookOpen, UtensilsCrossed, Bus, Plus, RotateCcw } from 'lucide-react';

export const ServicesAnnexesPage: React.FC = () => {
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const [tab, setTab] = useState<'bibliotheque' | 'cantine' | 'transport'>('bibliotheque');
  const [modal, setModal] = useState<'livre' | 'pret' | 'cantine' | 'ligne' | 'transport_abo' | null>(null);
  const [saving, setSaving] = useState(false);

  const [livreForm, setLivreForm] = useState({ titre: '', auteur: '', categorie: 'Manuel', exemplaires_total: '5' });
  const [pretForm, setPretForm] = useState({
    livre_id: '',
    eleve_id: '',
    date_emprunt: new Date().toISOString().slice(0, 10),
    date_retour_prevue: new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10),
  });
  const [cantineForm, setCantineForm] = useState({
    eleve_id: '',
    formule: 'mensuelle',
    montant_fcfa: '15000',
    date_debut: new Date().toISOString().slice(0, 10),
    date_fin: new Date(Date.now() + 30 * 86400000).toISOString().slice(0, 10),
    regime_alimentaire: '',
  });
  const [ligneForm, setLigneForm] = useState({
    nom: '',
    quartiers_desservis: '',
    chauffeur_nom: '',
    chauffeur_telephone: '',
    tarif_mensuel_fcfa: '20000',
    capacite: '35',
  });
  const [transportAboForm, setTransportAboForm] = useState({
    ligne_transport_id: '',
    eleve_id: '',
    point_arret: '',
  });

  const { data, isLoading } = useQuery({
    queryKey: ['services-annexes'],
    queryFn: async () => (await api.get('/services-annexes/synthese')).data,
  });

  const { data: elevesData } = useQuery({
    queryKey: ['services-annexes-eleves'],
    queryFn: () => directeurService.getEleves({ per_page: 200 }),
    enabled: modal === 'pret' || modal === 'cantine' || modal === 'transport_abo',
  });

  const eleves: any[] = elevesData?.data || (Array.isArray(elevesData) ? elevesData : []);
  const livres: any[] = data?.bibliotheque?.livres || [];
  const prets: any[] = data?.bibliotheque?.prets || [];
  const cantineAbos: any[] = data?.cantine?.abonnements || [];
  const lignes: any[] = data?.transport?.lignes || [];
  const transportAbos: any[] = data?.transport?.abonnements || [];

  const refresh = () => queryClient.invalidateQueries({ queryKey: ['services-annexes'] });

  const submit = async (fn: () => Promise<void>, okMsg: string) => {
    setSaving(true);
    try {
      await fn();
      success(okMsg);
      setModal(null);
      refresh();
    } catch (err: any) {
      toastError(err?.message || 'Opération impossible.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Vie périscolaire & Services Annexes"
        title="Bibliothèque, Cantine & Transport scolaire"
        subtitle="Gérez les stocks et prêts d'ouvrages, les abonnements cantine et les lignes de bus de l'établissement."
        actions={
          <div className="flex items-center gap-2 flex-wrap">
            {tab === 'bibliotheque' && (
              <>
                <Button size="sm" variant="outline" onClick={() => setModal('livre')}>
                  <Plus className="w-4 h-4" />
                  Ajouter un livre
                </Button>
                <Button size="sm" onClick={() => setModal('pret')} className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none">
                  <Plus className="w-4 h-4" />
                  Nouveau prêt
                </Button>
              </>
            )}
            {tab === 'cantine' && (
              <Button size="sm" onClick={() => setModal('cantine')} className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none">
                <Plus className="w-4 h-4" />
                Abonner un élève
              </Button>
            )}
            {tab === 'transport' && (
              <>
                <Button size="sm" variant="outline" onClick={() => setModal('ligne')}>
                  <Plus className="w-4 h-4" />
                  Nouvelle ligne
                </Button>
                <Button size="sm" onClick={() => setModal('transport_abo')} className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none">
                  <Plus className="w-4 h-4" />
                  Inscrire un élève
                </Button>
              </>
            )}
          </div>
        }
        footer={
          <div className="flex items-center gap-1.5 flex-wrap">
            {[
              { id: 'bibliotheque', label: `Bibliothèque (${livres.length})`, icon: <BookOpen className="w-3.5 h-3.5" /> },
              { id: 'cantine', label: `Cantine (${cantineAbos.length})`, icon: <UtensilsCrossed className="w-3.5 h-3.5" /> },
              { id: 'transport', label: `Transport (${lignes.length})`, icon: <Bus className="w-3.5 h-3.5" /> },
            ].map((item) => (
              <button
                key={item.id}
                type="button"
                onClick={() => setTab(item.id as any)}
                className={`inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                  tab === item.id
                    ? 'bg-[#2329A8] text-white'
                    : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'
                }`}
              >
                {item.icon}
                {item.label}
              </button>
            ))}
          </div>
        }
      />

      {isLoading ? (
        <div className="py-16 flex justify-center"><Spinner size="lg" /></div>
      ) : tab === 'bibliotheque' ? (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <Card title="Catalogue des ouvrages" subtitle={`${livres.length} titre(s)`}>
            {livres.length === 0 ? (
              <EmptyState title="Catalogue vide" description="Ajoutez vos manuels et romans scolaires." />
            ) : (
              <div className="space-y-2">
                {livres.map((l) => (
                  <div key={l.id} className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] flex items-center justify-between gap-2">
                    <div>
                      <div className="text-xs font-bold text-[#181b2e] dark:text-white">{l.titre}</div>
                      <div className="text-[11px] text-[#5a607a] dark:text-[#9aa3c7]">{l.auteur || 'Auteur N/A'} · {l.categorie}</div>
                    </div>
                    <Badge variant={l.exemplaires_disponibles > 0 ? 'success' : 'danger'} size="sm">
                      {l.exemplaires_disponibles}/{l.exemplaires_total} dispo
                    </Badge>
                  </div>
                ))}
              </div>
            )}
          </Card>

          <Card title="Prêts en cours & retours" subtitle={`${prets.length} prêt(s)`}>
            {prets.length === 0 ? (
              <EmptyState title="Aucun prêt" description="Enregistrez un emprunt d'ouvrage par un élève." />
            ) : (
              <div className="space-y-2">
                {prets.map((p) => (
                  <div key={p.id} className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] flex items-center justify-between gap-2">
                    <div>
                      <div className="text-xs font-bold text-[#181b2e] dark:text-white">{p.livre_titre}</div>
                      <div className="text-[11px] text-[#5a607a] dark:text-[#9aa3c7]">
                        {p.eleve_prenoms} {p.eleve_nom} · Retour prévu : {p.date_retour_prevue}
                      </div>
                    </div>
                    {p.statut === 'en_cours' ? (
                      <Button
                        size="sm"
                        variant="outline"
                        onClick={() => submit(() => api.post(`/services-annexes/prets/${p.id}/retour`).then(() => {}), 'Retour enregistré.')}
                      >
                        <RotateCcw className="w-3.5 h-3.5" />
                        Retour
                      </Button>
                    ) : (
                      <Badge variant="success" size="sm">Rendu</Badge>
                    )}
                  </div>
                ))}
              </div>
            )}
          </Card>
        </div>
      ) : tab === 'cantine' ? (
        cantineAbos.length === 0 ? (
          <EmptyState title="Aucun abonné cantine" description="Inscrivez les élèves bénéficiant de la cantine scolaire." />
        ) : (
          <Card title="Abonnements cantine" subtitle={`${cantineAbos.length} élève(s)`}>
            <div className="space-y-2">
              {cantineAbos.map((c) => (
                <div key={c.id} className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] flex flex-wrap items-center justify-between gap-2">
                  <div>
                    <div className="text-xs font-bold text-[#181b2e] dark:text-white">
                      {c.eleve_prenoms} {c.eleve_nom} ({c.eleve_matricule})
                    </div>
                    <div className="text-[11px] text-[#5a607a] dark:text-[#9aa3c7]">
                      Formule {c.formule} · Du {c.date_debut} au {c.date_fin}
                      {c.regime_alimentaire ? ` · Régime : ${c.regime_alimentaire}` : ''}
                    </div>
                  </div>
                  <div className="flex items-center gap-2">
                    <span className="text-xs font-bold text-[#2329A8] dark:text-[#8aa4ff]">
                      {Number(c.montant_fcfa).toLocaleString('fr-FR')} FCFA
                    </span>
                    <Badge variant="success" size="sm">{c.statut}</Badge>
                  </div>
                </div>
              ))}
            </div>
          </Card>
        )
      ) : (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <Card title="Lignes de transport" subtitle={`${lignes.length} circuit(s)`}>
            {lignes.length === 0 ? (
              <EmptyState title="Aucune ligne" description="Créez vos circuits de ramassage scolaire." />
            ) : (
              <div className="space-y-2">
                {lignes.map((l) => (
                  <div key={l.id} className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] space-y-1">
                    <div className="flex items-center justify-between">
                      <span className="text-xs font-bold text-[#181b2e] dark:text-white">{l.nom}</span>
                      <Badge variant="info" size="sm">{Number(l.tarif_mensuel_fcfa).toLocaleString('fr-FR')} FCFA/mois</Badge>
                    </div>
                    <p className="text-[11px] text-[#5a607a] dark:text-[#9aa3c7]">{l.quartiers_desservis}</p>
                    {l.chauffeur_nom && (
                      <p className="text-[11px] text-[#848aa3]">Chauffeur : {l.chauffeur_nom} ({l.chauffeur_telephone || 'N/A'}) · Capacité {l.capacite}</p>
                    )}
                  </div>
                ))}
              </div>
            )}
          </Card>

          <Card title="Élèves abonnés au transport" subtitle={`${transportAbos.length} inscrit(s)`}>
            {transportAbos.length === 0 ? (
              <EmptyState title="Aucun élève abonné" description="Affectez les élèves aux lignes de ramassage." />
            ) : (
              <div className="space-y-2">
                {transportAbos.map((t) => (
                  <div key={t.id} className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] flex items-center justify-between gap-2">
                    <div>
                      <div className="text-xs font-bold text-[#181b2e] dark:text-white">{t.eleve_prenoms} {t.eleve_nom}</div>
                      <div className="text-[11px] text-[#5a607a] dark:text-[#9aa3c7]">
                        {t.ligne_nom}{t.point_arret ? ` · Arrêt : ${t.point_arret}` : ''}
                      </div>
                    </div>
                    <Badge variant="success" size="sm">{t.statut}</Badge>
                  </div>
                ))}
              </div>
            )}
          </Card>
        </div>
      )}

      {/* Modales */}
      <Modal isOpen={modal === 'livre'} onClose={() => setModal(null)} title="Ajouter un ouvrage">
        <form onSubmit={(e) => { e.preventDefault(); submit(() => api.post('/services-annexes/livres', { ...livreForm, exemplaires_total: Number(livreForm.exemplaires_total) }).then(() => {}), 'Ouvrage ajouté.'); }} className="space-y-3">
          <Input label="Titre *" required value={livreForm.titre} onChange={(e) => setLivreForm({ ...livreForm, titre: e.target.value })} />
          <Input label="Auteur" value={livreForm.auteur} onChange={(e) => setLivreForm({ ...livreForm, auteur: e.target.value })} />
          <div className="grid grid-cols-2 gap-3">
            <Input label="Catégorie" value={livreForm.categorie} onChange={(e) => setLivreForm({ ...livreForm, categorie: e.target.value })} />
            <Input label="Exemplaires *" type="number" min={1} required value={livreForm.exemplaires_total} onChange={(e) => setLivreForm({ ...livreForm, exemplaires_total: e.target.value })} />
          </div>
          <div className="flex justify-end gap-2 pt-2"><Button type="button" variant="outline" onClick={() => setModal(null)}>Annuler</Button><Button type="submit" isLoading={saving}>Ajouter</Button></div>
        </form>
      </Modal>

      <Modal isOpen={modal === 'pret'} onClose={() => setModal(null)} title="Enregistrer un prêt d'ouvrage">
        <form onSubmit={(e) => { e.preventDefault(); submit(() => api.post('/services-annexes/prets', { ...pretForm, livre_id: Number(pretForm.livre_id), eleve_id: Number(pretForm.eleve_id) }).then(() => {}), 'Prêt enregistré.'); }} className="space-y-3">
          <div>
            <label className="block text-xs font-semibold mb-1">Ouvrage *</label>
            <select required value={pretForm.livre_id} onChange={(e) => setPretForm({ ...pretForm, livre_id: e.target.value })} className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]">
              <option value="">Sélectionner...</option>
              {livres.filter((l) => l.exemplaires_disponibles > 0).map((l) => <option key={l.id} value={l.id}>{l.titre} ({l.exemplaires_disponibles} dispo)</option>)}
            </select>
          </div>
          <div>
            <label className="block text-xs font-semibold mb-1">Élève *</label>
            <select required value={pretForm.eleve_id} onChange={(e) => setPretForm({ ...pretForm, eleve_id: e.target.value })} className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]">
              <option value="">Sélectionner...</option>
              {eleves.map((el) => <option key={el.id} value={el.id}>{el.nom} {el.prenoms}</option>)}
            </select>
          </div>
          <div className="grid grid-cols-2 gap-3">
            <Input label="Date emprunt *" type="date" required value={pretForm.date_emprunt} onChange={(e) => setPretForm({ ...pretForm, date_emprunt: e.target.value })} />
            <Input label="Retour prévu *" type="date" required value={pretForm.date_retour_prevue} onChange={(e) => setPretForm({ ...pretForm, date_retour_prevue: e.target.value })} />
          </div>
          <div className="flex justify-end gap-2 pt-2"><Button type="button" variant="outline" onClick={() => setModal(null)}>Annuler</Button><Button type="submit" isLoading={saving}>Enregistrer</Button></div>
        </form>
      </Modal>

      <Modal isOpen={modal === 'cantine'} onClose={() => setModal(null)} title="Abonnement cantine">
        <form onSubmit={(e) => { e.preventDefault(); submit(() => api.post('/services-annexes/cantine', { ...cantineForm, eleve_id: Number(cantineForm.eleve_id), montant_fcfa: Number(cantineForm.montant_fcfa) }).then(() => {}), 'Abonnement cantine créé.'); }} className="space-y-3">
          <div>
            <label className="block text-xs font-semibold mb-1">Élève *</label>
            <select required value={cantineForm.eleve_id} onChange={(e) => setCantineForm({ ...cantineForm, eleve_id: e.target.value })} className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]">
              <option value="">Sélectionner...</option>
              {eleves.map((el) => <option key={el.id} value={el.id}>{el.nom} {el.prenoms}</option>)}
            </select>
          </div>
          <div className="grid grid-cols-2 gap-3">
            <Input label="Formule *" required value={cantineForm.formule} onChange={(e) => setCantineForm({ ...cantineForm, formule: e.target.value })} />
            <Input label="Montant (FCFA) *" type="number" required value={cantineForm.montant_fcfa} onChange={(e) => setCantineForm({ ...cantineForm, montant_fcfa: e.target.value })} />
          </div>
          <div className="grid grid-cols-2 gap-3">
            <Input label="Début *" type="date" required value={cantineForm.date_debut} onChange={(e) => setCantineForm({ ...cantineForm, date_debut: e.target.value })} />
            <Input label="Fin *" type="date" required value={cantineForm.date_fin} onChange={(e) => setCantineForm({ ...cantineForm, date_fin: e.target.value })} />
          </div>
          <Input label="Régime / allergies (optionnel)" value={cantineForm.regime_alimentaire} onChange={(e) => setCantineForm({ ...cantineForm, regime_alimentaire: e.target.value })} />
          <div className="flex justify-end gap-2 pt-2"><Button type="button" variant="outline" onClick={() => setModal(null)}>Annuler</Button><Button type="submit" isLoading={saving}>Enregistrer</Button></div>
        </form>
      </Modal>

      <Modal isOpen={modal === 'ligne'} onClose={() => setModal(null)} title="Nouvelle ligne de transport">
        <form onSubmit={(e) => { e.preventDefault(); submit(() => api.post('/services-annexes/transport/lignes', { ...ligneForm, tarif_mensuel_fcfa: Number(ligneForm.tarif_mensuel_fcfa), capacite: Number(ligneForm.capacite) }).then(() => {}), 'Ligne créée.'); }} className="space-y-3">
          <Input label="Nom de la ligne *" required placeholder="Ex. Ligne 1 — Calavi" value={ligneForm.nom} onChange={(e) => setLigneForm({ ...ligneForm, nom: e.target.value })} />
          <Input label="Quartiers desservis *" required placeholder="Ex. Calavi, Godomey, Fidjrossè" value={ligneForm.quartiers_desservis} onChange={(e) => setLigneForm({ ...ligneForm, quartiers_desservis: e.target.value })} />
          <div className="grid grid-cols-2 gap-3">
            <Input label="Chauffeur" value={ligneForm.chauffeur_nom} onChange={(e) => setLigneForm({ ...ligneForm, chauffeur_nom: e.target.value })} />
            <Input label="Téléphone" value={ligneForm.chauffeur_telephone} onChange={(e) => setLigneForm({ ...ligneForm, chauffeur_telephone: e.target.value })} />
          </div>
          <div className="grid grid-cols-2 gap-3">
            <Input label="Tarif mensuel (FCFA) *" type="number" required value={ligneForm.tarif_mensuel_fcfa} onChange={(e) => setLigneForm({ ...ligneForm, tarif_mensuel_fcfa: e.target.value })} />
            <Input label="Capacité places *" type="number" required value={ligneForm.capacite} onChange={(e) => setLigneForm({ ...ligneForm, capacite: e.target.value })} />
          </div>
          <div className="flex justify-end gap-2 pt-2"><Button type="button" variant="outline" onClick={() => setModal(null)}>Annuler</Button><Button type="submit" isLoading={saving}>Créer</Button></div>
        </form>
      </Modal>

      <Modal isOpen={modal === 'transport_abo'} onClose={() => setModal(null)} title="Inscrire un élève au transport">
        <form onSubmit={(e) => { e.preventDefault(); submit(() => api.post('/services-annexes/transport/abonnements', { ...transportAboForm, ligne_transport_id: Number(transportAboForm.ligne_transport_id), eleve_id: Number(transportAboForm.eleve_id) }).then(() => {}), 'Inscription transport enregistrée.'); }} className="space-y-3">
          <div>
            <label className="block text-xs font-semibold mb-1">Ligne *</label>
            <select required value={transportAboForm.ligne_transport_id} onChange={(e) => setTransportAboForm({ ...transportAboForm, ligne_transport_id: e.target.value })} className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]">
              <option value="">Sélectionner...</option>
              {lignes.map((l) => <option key={l.id} value={l.id}>{l.nom}</option>)}
            </select>
          </div>
          <div>
            <label className="block text-xs font-semibold mb-1">Élève *</label>
            <select required value={transportAboForm.eleve_id} onChange={(e) => setTransportAboForm({ ...transportAboForm, eleve_id: e.target.value })} className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]">
              <option value="">Sélectionner...</option>
              {eleves.map((el) => <option key={el.id} value={el.id}>{el.nom} {el.prenoms}</option>)}
            </select>
          </div>
          <Input label="Point d'arrêt" placeholder="Ex. Carrefour IITA" value={transportAboForm.point_arret} onChange={(e) => setTransportAboForm({ ...transportAboForm, point_arret: e.target.value })} />
          <div className="flex justify-end gap-2 pt-2"><Button type="button" variant="outline" onClick={() => setModal(null)}>Annuler</Button><Button type="submit" isLoading={saving}>Inscrire</Button></div>
        </form>
      </Modal>
    </div>
  );
};
