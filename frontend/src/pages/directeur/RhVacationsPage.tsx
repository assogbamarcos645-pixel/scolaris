import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { directeurService } from '../../services/directeurService';
import { HeroBanner, FuturisticKpiTile } from '../../components/dashboard/DashboardWidgets';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Modal } from '../../components/ui/Modal';
import { Input } from '../../components/ui/Input';
import { Spinner } from '../../components/ui/Spinner';
import { useToast } from '../../components/ui/Toast';
import { formatFCFA, formatDate } from '../../utils/formatters';
import { downloadBlob } from '../../utils/download';
import { Briefcase, Clock, Download, Plus, CheckCircle2, Wallet, Users } from 'lucide-react';

export const RhVacationsPage: React.FC = () => {
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const [tab, setTab] = useState<'paie' | 'contrats' | 'heures'>('paie');
  const [mois, setMois] = useState<string>(new Date().toISOString().slice(0, 7));
  const [contratModal, setContratModal] = useState<any | null>(null);
  const [heureModalOpen, setHeureModalOpen] = useState(false);
  const [saving, setSaving] = useState(false);

  const [contratForm, setContratForm] = useState({
    type_contrat: 'vacataire',
    salaire_mensuel_fcfa: '0',
    taux_horaire_fcfa: '5000',
  });

  const [heureForm, setHeureForm] = useState({
    enseignant_id: '',
    classe_id: '',
    matiere_id: '',
    date_cours: new Date().toISOString().split('T')[0],
    heures: '2',
    observation: '',
  });

  const { data: etatPaie, isLoading: loadingPaie } = useQuery({
    queryKey: ['rh-etat-paie', mois],
    queryFn: async () => (await api.get('/rh/etat-paie', { params: { mois } })).data?.data,
  });

  const { data: contrats = [], isLoading: loadingContrats } = useQuery<any[]>({
    queryKey: ['rh-contrats'],
    queryFn: async () => (await api.get('/rh/contrats')).data?.data || [],
  });

  const { data: heures = [], isLoading: loadingHeures } = useQuery<any[]>({
    queryKey: ['rh-heures', mois],
    queryFn: async () => (await api.get('/rh/heures', { params: { mois } })).data?.data || [],
  });

  const { data: classes = [] } = useQuery<any[]>({
    queryKey: ['rh-classes'],
    queryFn: () => directeurService.getClasses(),
  });

  const { data: matieres = [] } = useQuery<any[]>({
    queryKey: ['rh-matieres'],
    queryFn: () => directeurService.getMatieres(),
  });

  const handleExportPdf = async () => {
    try {
      const res = await api.get('/rh/etat-paie/pdf', { params: { mois }, responseType: 'blob' });
      downloadBlob(res, `scolaris-etat-paie-${mois}.pdf`);
      success('État de paie mensuel PDF téléchargé.');
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de la génération du PDF.');
    }
  };

  const handleSaveContrat = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!contratModal) return;
    setSaving(true);
    try {
      await api.post('/rh/contrats', {
        enseignant_id: contratModal.enseignant_id,
        type_contrat: contratForm.type_contrat,
        salaire_mensuel_fcfa: Number(contratForm.salaire_mensuel_fcfa) || 0,
        taux_horaire_fcfa: Number(contratForm.taux_horaire_fcfa) || 0,
      });
      success('Contrat enseignant enregistré.');
      setContratModal(null);
      queryClient.invalidateQueries({ queryKey: ['rh-contrats'] });
      queryClient.invalidateQueries({ queryKey: ['rh-etat-paie'] });
    } catch (err: any) {
      toastError(err?.message || 'Impossible d\'enregistrer ce contrat.');
    } finally {
      setSaving(false);
    }
  };

  const handleSaveHeure = async (e: React.FormEvent) => {
    e.preventDefault();
    setSaving(true);
    try {
      await api.post('/rh/heures', {
        enseignant_id: Number(heureForm.enseignant_id),
        classe_id: heureForm.classe_id ? Number(heureForm.classe_id) : null,
        matiere_id: heureForm.matiere_id ? Number(heureForm.matiere_id) : null,
        date_cours: heureForm.date_cours,
        heures: Number(heureForm.heures),
        observation: heureForm.observation || undefined,
        valider_immediatement: true,
      });
      success('Heures de cours enregistrées et validées.');
      setHeureModalOpen(false);
      queryClient.invalidateQueries({ queryKey: ['rh-heures'] });
      queryClient.invalidateQueries({ queryKey: ['rh-etat-paie'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de la saisie des heures.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Ressources Humaines & Paie"
        title="Vacations & États de Paie Enseignants"
        subtitle="Contrats (Permanent / Vacataire), pointage des heures assurées et calcul mensuel automatique en FCFA."
        actions={
          <>
            <input
              type="month"
              aria-label="Mois de paie"
              value={mois}
              onChange={(e) => setMois(e.target.value)}
              className="h-9 px-3 rounded-lg text-xs font-semibold border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
            />
            <Button variant="outline" size="sm" onClick={() => setHeureModalOpen(true)}>
              <Plus className="w-3.5 h-3.5" />
              Pointer des heures
            </Button>
            <Button
              size="sm"
              onClick={handleExportPdf}
              className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
            >
              <Download className="w-3.5 h-3.5" />
              État de paie PDF
            </Button>
          </>
        }
        footer={
          <div className="flex flex-wrap items-center gap-1.5" role="tablist">
            {[
              { id: 'paie', label: 'État de paie mensuel', icon: <Wallet className="w-3.5 h-3.5" /> },
              { id: 'contrats', label: `Contrats (${contrats.length})`, icon: <Briefcase className="w-3.5 h-3.5" /> },
              { id: 'heures', label: `Heures pointées (${heures.length})`, icon: <Clock className="w-3.5 h-3.5" /> },
            ].map((t) => (
              <button
                key={t.id}
                type="button"
                onClick={() => setTab(t.id as any)}
                className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                  tab === t.id
                    ? 'bg-[#2329A8] text-white'
                    : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'
                }`}
              >
                {t.icon}
                {t.label}
              </button>
            ))}
          </div>
        }
      />

      {etatPaie && (
        <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <FuturisticKpiTile
            label="Masse salariale du mois"
            value={formatFCFA(etatPaie.masse_salariale_fcfa)}
            icon={<Wallet className="w-5 h-5" />}
            accent="orange"
            featured
            subtext={`Période ${etatPaie.mois}`}
          />
          <FuturisticKpiTile
            label="Heures validées"
            value={`${etatPaie.total_heures} h`}
            icon={<Clock className="w-5 h-5" />}
            accent="blue"
            subtext="Cours assurés ce mois"
          />
          <FuturisticKpiTile
            label="Enseignants suivis"
            value={contrats.length}
            icon={<Users className="w-5 h-5" />}
            accent="indigo"
            subtext="Permanents & vacataires"
          />
        </div>
      )}

      {tab === 'paie' && (
        <Card title={`État de paie — ${mois}`} subtitle="Net à payer = Salaire fixe + (Heures validées × Taux horaire).">
          {loadingPaie ? (
            <div className="py-10 flex justify-center"><Spinner /></div>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs">
                <thead>
                  <tr className="border-b border-[#ece3dd] dark:border-[#252d5c] text-[#5a607a]">
                    <th className="py-2.5 pr-3">Enseignant</th>
                    <th className="py-2.5 pr-3">Contrat</th>
                    <th className="py-2.5 pr-3 text-right">Fixe</th>
                    <th className="py-2.5 pr-3 text-right">Heures</th>
                    <th className="py-2.5 pr-3 text-right">Taux/h</th>
                    <th className="py-2.5 pr-3 text-right">Vacations</th>
                    <th className="py-2.5 text-right">Net à payer</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-[#f2e7e1] dark:divide-[#1e254d]">
                  {(etatPaie?.lignes || []).map((l: any) => (
                    <tr key={l.enseignant_id}>
                      <td className="py-2.5 pr-3 font-semibold text-[#181b2e] dark:text-white">{l.nom_complet}</td>
                      <td className="py-2.5 pr-3">
                        <Badge variant={l.type_contrat === 'permanent' ? 'info' : 'warning'} size="sm">
                          {l.type_contrat}
                        </Badge>
                      </td>
                      <td className="py-2.5 pr-3 text-right tabular-nums">{formatFCFA(l.salaire_fixe_fcfa)}</td>
                      <td className="py-2.5 pr-3 text-right tabular-nums">{l.heures_validees} h</td>
                      <td className="py-2.5 pr-3 text-right tabular-nums">{formatFCFA(l.taux_horaire_fcfa)}</td>
                      <td className="py-2.5 pr-3 text-right tabular-nums">{formatFCFA(l.montant_vacations_fcfa)}</td>
                      <td className="py-2.5 text-right font-bold text-[#2329A8] dark:text-[#8aa4ff] tabular-nums">
                        {formatFCFA(l.net_a_payer_fcfa)}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </Card>
      )}

      {tab === 'contrats' && (
        <Card title="Contrats & Barèmes Enseignants" subtitle="Configurez le statut (permanent ou vacataire) et le taux horaire FCFA.">
          {loadingContrats ? (
            <div className="py-10 flex justify-center"><Spinner /></div>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs">
                <thead>
                  <tr className="border-b border-[#ece3dd] dark:border-[#252d5c] text-[#5a607a]">
                    <th className="py-2.5 pr-3">Enseignant</th>
                    <th className="py-2.5 pr-3">Spécialité</th>
                    <th className="py-2.5 pr-3">Type</th>
                    <th className="py-2.5 pr-3 text-right">Salaire fixe</th>
                    <th className="py-2.5 pr-3 text-right">Taux horaire</th>
                    <th className="py-2.5 text-right">Action</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-[#f2e7e1] dark:divide-[#1e254d]">
                  {contrats.map((c) => (
                    <tr key={c.enseignant_id}>
                      <td className="py-2.5 pr-3 font-semibold">{c.nom_complet}</td>
                      <td className="py-2.5 pr-3 text-[#5a607a]">{c.specialite || '—'}</td>
                      <td className="py-2.5 pr-3">
                        <Badge variant={c.type_contrat === 'permanent' ? 'info' : 'warning'} size="sm">
                          {c.type_contrat}
                        </Badge>
                      </td>
                      <td className="py-2.5 pr-3 text-right tabular-nums">{formatFCFA(c.salaire_mensuel_fcfa)}</td>
                      <td className="py-2.5 pr-3 text-right tabular-nums">{formatFCFA(c.taux_horaire_fcfa)}/h</td>
                      <td className="py-2.5 text-right">
                        <Button
                          size="sm"
                          variant="outline"
                          onClick={() => {
                            setContratModal(c);
                            setContratForm({
                              type_contrat: c.type_contrat,
                              salaire_mensuel_fcfa: String(c.salaire_mensuel_fcfa),
                              taux_horaire_fcfa: String(c.taux_horaire_fcfa),
                            });
                          }}
                        >
                          Configurer
                        </Button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </Card>
      )}

      {tab === 'heures' && (
        <Card title={`Pointages d'heures — ${mois}`}>
          {loadingHeures ? (
            <div className="py-10 flex justify-center"><Spinner /></div>
          ) : heures.length === 0 ? (
            <p className="text-xs text-[#5a607a] py-8 text-center">Aucune heure pointée pour ce mois.</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs">
                <thead>
                  <tr className="border-b border-[#ece3dd] dark:border-[#252d5c] text-[#5a607a]">
                    <th className="py-2.5 pr-3">Date</th>
                    <th className="py-2.5 pr-3">Enseignant</th>
                    <th className="py-2.5 pr-3">Classe / Matière</th>
                    <th className="py-2.5 pr-3 text-right">Heures</th>
                    <th className="py-2.5">Statut</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-[#f2e7e1] dark:divide-[#1e254d]">
                  {heures.map((h) => (
                    <tr key={h.id}>
                      <td className="py-2.5 pr-3">{formatDate(h.date_cours)}</td>
                      <td className="py-2.5 pr-3 font-semibold">{h.enseignant_nom}</td>
                      <td className="py-2.5 pr-3 text-[#5a607a]">{h.classe_libelle} · {h.matiere_libelle}</td>
                      <td className="py-2.5 pr-3 text-right font-bold tabular-nums">{h.heures} h</td>
                      <td className="py-2.5">
                        <Badge variant={h.statut === 'valide' ? 'success' : 'warning'} size="sm">
                          {h.statut === 'valide' ? (
                            <><CheckCircle2 className="w-3 h-3 mr-1" />Validé</>
                          ) : 'En attente'}
                        </Badge>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </Card>
      )}

      {/* Modal contrat */}
      <Modal
        isOpen={Boolean(contratModal)}
        onClose={() => setContratModal(null)}
        title={`Contrat — ${contratModal?.nom_complet || ''}`}
      >
        <form onSubmit={handleSaveContrat} className="space-y-4">
          <div>
            <label className="block text-xs font-semibold mb-1">Type de contrat</label>
            <select
              value={contratForm.type_contrat}
              onChange={(e) => setContratForm({ ...contratForm, type_contrat: e.target.value })}
              className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
            >
              <option value="vacataire">Vacataire (rémunéré à l&apos;heure)</option>
              <option value="permanent">Permanent (salaire mensuel fixe + heures sup.)</option>
            </select>
          </div>
          <Input
            label="Salaire mensuel fixe (FCFA)"
            type="number"
            min={0}
            value={contratForm.salaire_mensuel_fcfa}
            onChange={(e) => setContratForm({ ...contratForm, salaire_mensuel_fcfa: e.target.value })}
          />
          <Input
            label="Taux horaire / Vacation (FCFA / h)"
            type="number"
            min={0}
            value={contratForm.taux_horaire_fcfa}
            onChange={(e) => setContratForm({ ...contratForm, taux_horaire_fcfa: e.target.value })}
          />
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setContratModal(null)}>Annuler</Button>
            <Button type="submit" isLoading={saving}>Enregistrer</Button>
          </div>
        </form>
      </Modal>

      {/* Modal pointage heures */}
      <Modal isOpen={heureModalOpen} onClose={() => setHeureModalOpen(false)} title="Pointer des heures assurées">
        <form onSubmit={handleSaveHeure} className="space-y-4">
          <div>
            <label className="block text-xs font-semibold mb-1">Enseignant *</label>
            <select
              required
              value={heureForm.enseignant_id}
              onChange={(e) => setHeureForm({ ...heureForm, enseignant_id: e.target.value })}
              className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
            >
              <option value="">Sélectionner...</option>
              {contrats.map((c) => (
                <option key={c.enseignant_id} value={c.enseignant_id}>{c.nom_complet}</option>
              ))}
            </select>
          </div>
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold mb-1">Classe</label>
              <select
                value={heureForm.classe_id}
                onChange={(e) => setHeureForm({ ...heureForm, classe_id: e.target.value })}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                <option value="">Optionnel</option>
                {classes.map((c: any) => <option key={c.id} value={c.id}>{c.libelle}</option>)}
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Matière</label>
              <select
                value={heureForm.matiere_id}
                onChange={(e) => setHeureForm({ ...heureForm, matiere_id: e.target.value })}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                <option value="">Optionnel</option>
                {matieres.map((m: any) => <option key={m.id} value={m.id}>{m.libelle}</option>)}
              </select>
            </div>
          </div>
          <div className="grid grid-cols-2 gap-3">
            <Input
              label="Date du cours *"
              type="date"
              required
              value={heureForm.date_cours}
              onChange={(e) => setHeureForm({ ...heureForm, date_cours: e.target.value })}
            />
            <Input
              label="Nombre d'heures *"
              type="number"
              step="0.5"
              min="0.5"
              max="12"
              required
              value={heureForm.heures}
              onChange={(e) => setHeureForm({ ...heureForm, heures: e.target.value })}
            />
          </div>
          <Input
            label="Observation"
            placeholder="Ex. Cours de rattrapage ou séance normale"
            value={heureForm.observation}
            onChange={(e) => setHeureForm({ ...heureForm, observation: e.target.value })}
          />
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setHeureModalOpen(false)}>Annuler</Button>
            <Button type="submit" isLoading={saving}>Enregistrer</Button>
          </div>
        </form>
      </Modal>
    </div>
  );
};
