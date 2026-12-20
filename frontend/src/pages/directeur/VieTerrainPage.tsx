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
import { Input } from '../../components/ui/Input';
import { useToast } from '../../components/ui/Toast';
import { QrCode, CalendarDays, Users, DoorOpen, Package, Plus } from 'lucide-react';

export const VieTerrainPage: React.FC = () => {
  const { user } = useAuth();
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();
  const isEncadrement = Boolean(user && ROLES_ENCADREMENT.includes(user.role));

  const [tab, setTab] = useState<'qr' | 'calendrier' | 'rdv' | 'sorties' | 'materiel'>(
    isEncadrement ? 'qr' : 'calendrier'
  );
  const [saving, setSaving] = useState(false);

  const [qrCode, setQrCode] = useState('');
  const [calForm, setCalForm] = useState({ titre: '', type: 'reunion', date_debut: new Date().toISOString().slice(0, 10), lieu: '', public_vitrine: true });
  const [sortieForm, setSortieForm] = useState({ eleve_id: '', date_sortie: new Date().toISOString().slice(0, 10), heure_sortie: '11:00', motif: '', personne_accompagnante: '' });
  const [matForm, setMatForm] = useState({ designation: '', categorie: 'Équipement', quantite: '1', etat: 'bon', responsable: '', localisation: '' });

  const { data: pointages = [] } = useQuery<any[]>({
    queryKey: ['terrain-pointages'],
    queryFn: async () => (await api.get('/pointage/journal')).data?.data || [],
    enabled: isEncadrement && tab === 'qr',
  });

  const { data: calendrier = [] } = useQuery<any[]>({
    queryKey: ['terrain-calendrier'],
    queryFn: async () => (await api.get('/calendrier')).data?.data || [],
    enabled: tab === 'calendrier',
  });

  const { data: rdvs = [] } = useQuery<any[]>({
    queryKey: ['terrain-rdvs'],
    queryFn: async () => (await api.get('/rendez-vous')).data?.data || [],
    enabled: tab === 'rdv',
  });

  const { data: sorties = [] } = useQuery<any[]>({
    queryKey: ['terrain-sorties'],
    queryFn: async () => (await api.get('/autorisations-sortie')).data?.data || [],
    enabled: isEncadrement && tab === 'sorties',
  });

  const { data: materiels = [] } = useQuery<any[]>({
    queryKey: ['terrain-materiels'],
    queryFn: async () => (await api.get('/materiels')).data?.data || [],
    enabled: isEncadrement && tab === 'materiel',
  });

  const { data: elevesData } = useQuery({
    queryKey: ['terrain-eleves'],
    queryFn: () => directeurService.getEleves({ per_page: 200 }),
    enabled: isEncadrement && tab === 'sorties',
  });

  const eleves: any[] = elevesData?.data || (Array.isArray(elevesData) ? elevesData : []);

  const run = async (fn: () => Promise<any>, queryKey: string, fallbackMsg: string) => {
    setSaving(true);
    try {
      const res = await fn();
      success(res?.data?.message || fallbackMsg);
      queryClient.invalidateQueries({ queryKey: [queryKey] });
    } catch (err: any) {
      toastError(err?.message || 'Opération impossible.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Vie de l'établissement & Terrain"
        title="Pointage QR, Calendrier, RDV, Sorties & Matériel"
        subtitle="Outils quotidiens de contrôle d'entrée par QR code, agenda partagé, rendez-vous parents-professeurs, autorisations de sortie et inventaire."
        footer={
          <div className="flex items-center gap-1.5 flex-wrap">
            {isEncadrement && (
              <button type="button" onClick={() => setTab('qr')} className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold ${tab === 'qr' ? 'bg-[#2329A8] text-white' : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'}`}>
                <QrCode className="w-3.5 h-3.5" /> Pointage QR
              </button>
            )}
            <button type="button" onClick={() => setTab('calendrier')} className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold ${tab === 'calendrier' ? 'bg-[#2329A8] text-white' : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'}`}>
              <CalendarDays className="w-3.5 h-3.5" /> Calendrier
            </button>
            <button type="button" onClick={() => setTab('rdv')} className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold ${tab === 'rdv' ? 'bg-[#2329A8] text-white' : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'}`}>
              <Users className="w-3.5 h-3.5" /> Rendez-vous
            </button>
            {isEncadrement && (
              <>
                <button type="button" onClick={() => setTab('sorties')} className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold ${tab === 'sorties' ? 'bg-[#2329A8] text-white' : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'}`}>
                  <DoorOpen className="w-3.5 h-3.5" /> Sorties
                </button>
                <button type="button" onClick={() => setTab('materiel')} className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold ${tab === 'materiel' ? 'bg-[#2329A8] text-white' : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'}`}>
                  <Package className="w-3.5 h-3.5" /> Matériel
                </button>
              </>
            )}
          </div>
        }
      />

      {tab === 'qr' && (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <Card title="Scanner un QR Code / Matricule" subtitle="Branchez une douchette QR ou saisissez le matricule de la carte scolaire">
            <form
              onSubmit={(e) => {
                e.preventDefault();
                if (!qrCode.trim()) return;
                run(() => api.post('/pointage/qr', { code: qrCode.trim() }), 'terrain-pointages', 'Pointage enregistré.').then(() => setQrCode(''));
              }}
              className="flex gap-2"
            >
              <Input
                placeholder="Scanner ou taper le matricule (ex. MAT-2025-001)..."
                value={qrCode}
                onChange={(e) => setQrCode(e.target.value)}
              />
              <Button type="submit" isLoading={saving}>Valider</Button>
            </form>
          </Card>

          <Card title="Pointages du jour" subtitle={`${pointages.length} entrée(s) scannée(s)`}>
            <div className="space-y-2 max-h-72 overflow-y-auto">
              {pointages.map((p) => (
                <div key={p.id} className="p-2.5 rounded-lg bg-[#faf6f3] dark:bg-[#1a2147] flex items-center justify-between text-xs">
                  <span>
                    <strong>{p.type_personne === 'eleve' ? `${p.eleve_prenoms} ${p.eleve_nom}` : `${p.ens_prenoms} ${p.ens_nom}`}</strong> ({p.code_scanne})
                  </span>
                  <div className="flex items-center gap-2">
                    <span className="text-[#848aa3]">{p.heure_entree}</span>
                    <Badge variant={p.statut === 'retard' ? 'warning' : 'success'} size="sm">{p.statut}</Badge>
                  </div>
                </div>
              ))}
            </div>
          </Card>
        </div>
      )}

      {tab === 'calendrier' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
          {isEncadrement && (
            <Card title="Ajouter un événement">
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  run(() => api.post('/calendrier', calForm), 'terrain-calendrier', 'Événement ajouté.').then(() =>
                    setCalForm({ titre: '', type: 'reunion', date_debut: new Date().toISOString().slice(0, 10), lieu: '', public_vitrine: true })
                  );
                }}
                className="space-y-3"
              >
                <Input label="Titre *" required value={calForm.titre} onChange={(e) => setCalForm({ ...calForm, titre: e.target.value })} />
                <div className="grid grid-cols-2 gap-2">
                  <div>
                    <label className="block text-xs font-semibold mb-1">Type</label>
                    <select value={calForm.type} onChange={(e) => setCalForm({ ...calForm, type: e.target.value })} className="w-full h-10 px-2 rounded-lg text-xs border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]">
                      <option value="reunion">Réunion</option>
                      <option value="composition">Composition</option>
                      <option value="examen">Examen</option>
                      <option value="vacances">Vacances</option>
                      <option value="sortie">Sortie scolaire</option>
                    </select>
                  </div>
                  <Input label="Date *" type="date" required value={calForm.date_debut} onChange={(e) => setCalForm({ ...calForm, date_debut: e.target.value })} />
                </div>
                <Input label="Lieu" value={calForm.lieu} onChange={(e) => setCalForm({ ...calForm, lieu: e.target.value })} />
                <label className="inline-flex items-center gap-2 text-xs cursor-pointer">
                  <input type="checkbox" checked={calForm.public_vitrine} onChange={(e) => setCalForm({ ...calForm, public_vitrine: e.target.checked })} />
                  Afficher sur la page vitrine publique de l&apos;école
                </label>
                <Button type="submit" size="sm" isLoading={saving}><Plus className="w-3.5 h-3.5" /> Publier</Button>
              </form>
            </Card>
          )}
          <div className={isEncadrement ? 'lg:col-span-2' : 'lg:col-span-3'}>
            <Card title="Agenda de l'établissement" subtitle={`${calendrier.length} événement(s)`}>
              <div className="space-y-2">
                {calendrier.map((ev) => (
                  <div key={ev.id} className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] flex items-center justify-between gap-2 text-xs">
                    <div>
                      <div className="flex items-center gap-2">
                        <Badge variant="info" size="sm">{ev.type}</Badge>
                        <strong className="text-[#181b2e] dark:text-white">{ev.titre}</strong>
                      </div>
                      {ev.lieu && <div className="text-[11px] text-[#848aa3] mt-0.5">Lieu : {ev.lieu}</div>}
                    </div>
                    <span className="font-semibold text-[#2329A8] dark:text-[#8aa4ff]">{ev.date_debut}</span>
                  </div>
                ))}
              </div>
            </Card>
          </div>
        </div>
      )}

      {tab === 'rdv' && (
        <Card title="Rendez-vous Parents — Enseignants" subtitle={`${rdvs.length} demande(s)`}>
          <div className="space-y-2">
            {rdvs.map((r) => (
              <div key={r.id} className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] flex flex-wrap items-center justify-between gap-2 text-xs">
                <div>
                  <div className="font-bold text-[#181b2e] dark:text-white">
                    {r.parent_nom} ↔ {r.enseignant_nom} ({r.date_rdv} à {r.heure_debut})
                  </div>
                  <div className="text-[#5a607a] dark:text-[#9aa3c7]">{r.motif}</div>
                </div>
                <div className="flex items-center gap-2">
                  <Badge variant={r.statut === 'confirme' ? 'success' : r.statut === 'refuse' ? 'danger' : 'warning'} size="sm">{r.statut}</Badge>
                  {r.statut === 'demande' && (
                    <Button size="sm" variant="outline" onClick={() => run(() => api.patch(`/rendez-vous/${r.id}/statut`, { statut: 'confirme' }), 'terrain-rdvs', 'RDV confirmé.')}>
                      Confirmer
                    </Button>
                  )}
                </div>
              </div>
            ))}
          </div>
        </Card>
      )}

      {tab === 'sorties' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
          <Card title="Valider une autorisation de sortie">
            <form
              onSubmit={(e) => {
                e.preventDefault();
                run(() => api.post('/autorisations-sortie', { ...sortieForm, eleve_id: Number(sortieForm.eleve_id) }), 'terrain-sorties', 'Sortie autorisée et parent notifié.').then(() =>
                  setSortieForm({ eleve_id: '', date_sortie: new Date().toISOString().slice(0, 10), heure_sortie: '11:00', motif: '', personne_accompagnante: '' })
                );
              }}
              className="space-y-3"
            >
              <div>
                <label className="block text-xs font-semibold mb-1">Élève *</label>
                <select required value={sortieForm.eleve_id} onChange={(e) => setSortieForm({ ...sortieForm, eleve_id: e.target.value })} className="w-full h-10 px-2 rounded-lg text-xs border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]">
                  <option value="">Sélectionner...</option>
                  {eleves.map((el) => <option key={el.id} value={el.id}>{el.nom} {el.prenoms}</option>)}
                </select>
              </div>
              <div className="grid grid-cols-2 gap-2">
                <Input label="Date *" type="date" required value={sortieForm.date_sortie} onChange={(e) => setSortieForm({ ...sortieForm, date_sortie: e.target.value })} />
                <Input label="Heure *" type="time" required value={sortieForm.heure_sortie} onChange={(e) => setSortieForm({ ...sortieForm, heure_sortie: e.target.value })} />
              </div>
              <Input label="Motif *" required value={sortieForm.motif} onChange={(e) => setSortieForm({ ...sortieForm, motif: e.target.value })} />
              <Input label="Accompagnant" value={sortieForm.personne_accompagnante} onChange={(e) => setSortieForm({ ...sortieForm, personne_accompagnante: e.target.value })} />
              <Button type="submit" size="sm" isLoading={saving}>Valider &amp; Notifier parent</Button>
            </form>
          </Card>
          <div className="lg:col-span-2">
            <Card title="Historique des sorties autorisées" subtitle={`${sorties.length} sortie(s)`}>
              <div className="space-y-2">
                {sorties.map((s) => (
                  <div key={s.id} className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] flex items-center justify-between text-xs">
                    <div>
                      <div className="font-bold text-[#181b2e] dark:text-white">{s.eleve_prenoms} {s.eleve_nom} · {s.date_sortie} à {s.heure_sortie}</div>
                      <div className="text-[#5a607a] dark:text-[#9aa3c7]">{s.motif}{s.personne_accompagnante ? ` (Avec : ${s.personne_accompagnante})` : ''}</div>
                    </div>
                    <Badge variant="success" size="sm">Parent notifié</Badge>
                  </div>
                ))}
              </div>
            </Card>
          </div>
        </div>
      )}

      {tab === 'materiel' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
          <Card title="Ajouter un équipement">
            <form
              onSubmit={(e) => {
                e.preventDefault();
                run(() => api.post('/materiels', { ...matForm, quantite: Number(matForm.quantite) }), 'terrain-materiels', 'Équipement ajouté.').then(() =>
                  setMatForm({ designation: '', categorie: 'Équipement', quantite: '1', etat: 'bon', responsable: '', localisation: '' })
                );
              }}
              className="space-y-3"
            >
              <Input label="Désignation *" required value={matForm.designation} onChange={(e) => setMatForm({ ...matForm, designation: e.target.value })} />
              <div className="grid grid-cols-2 gap-2">
                <Input label="Quantité *" type="number" min={1} required value={matForm.quantite} onChange={(e) => setMatForm({ ...matForm, quantite: e.target.value })} />
                <div>
                  <label className="block text-xs font-semibold mb-1">État</label>
                  <select value={matForm.etat} onChange={(e) => setMatForm({ ...matForm, etat: e.target.value })} className="w-full h-10 px-2 rounded-lg text-xs border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]">
                    <option value="neuf">Neuf</option>
                    <option value="bon">Bon état</option>
                    <option value="usage">Usagé</option>
                    <option value="hors_service">Hors service</option>
                  </select>
                </div>
              </div>
              <Input label="Responsable" value={matForm.responsable} onChange={(e) => setMatForm({ ...matForm, responsable: e.target.value })} />
              <Input label="Localisation / Salle" value={matForm.localisation} onChange={(e) => setMatForm({ ...matForm, localisation: e.target.value })} />
              <Button type="submit" size="sm" isLoading={saving}><Plus className="w-3.5 h-3.5" /> Ajouter</Button>
            </form>
          </Card>
          <div className="lg:col-span-2">
            <Card title="Inventaire du matériel" subtitle={`${materiels.length} ligne(s)`}>
              <div className="space-y-2">
                {materiels.map((m) => (
                  <div key={m.id} className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] flex items-center justify-between text-xs">
                    <div>
                      <div className="font-bold text-[#181b2e] dark:text-white">{m.designation} (×{m.quantite})</div>
                      <div className="text-[#5a607a] dark:text-[#9aa3c7]">{m.localisation || 'Établissement'}{m.responsable ? ` · Resp. : ${m.responsable}` : ''}</div>
                    </div>
                    <Badge variant={m.etat === 'hors_service' ? 'danger' : m.etat === 'usage' ? 'warning' : 'success'} size="sm">{m.etat}</Badge>
                  </div>
                ))}
              </div>
            </Card>
          </div>
        </div>
      )}
    </div>
  );
};
