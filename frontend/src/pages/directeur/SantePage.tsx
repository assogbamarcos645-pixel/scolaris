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
import { HeartPulse, Plus, Stethoscope, Phone } from 'lucide-react';

export const SantePage: React.FC = () => {
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const [activeTab, setActiveTab] = useState<'dossiers' | 'visites'>('dossiers');
  const [dossierModalOpen, setDossierModalOpen] = useState(false);
  const [visiteModalOpen, setVisiteModalOpen] = useState(false);
  const [saving, setSaving] = useState(false);

  const [dossierForm, setDossierForm] = useState({
    eleve_id: '',
    groupe_sanguin: '',
    allergies: '',
    pathologies_chroniques: '',
    traitements_en_cours: '',
    vaccinations: '',
    contact_urgence_nom: '',
    contact_urgence_telephone: '',
    medecin_traitant: '',
    observations: '',
  });

  const [visiteForm, setVisiteForm] = useState({
    eleve_id: '',
    date_visite: new Date().toISOString().slice(0, 10),
    motif: '',
    soins_prodigues: '',
    orientation: 'retour_classe',
    parent_prevenu: true,
  });

  const { data, isLoading } = useQuery({
    queryKey: ['sante-dossiers'],
    queryFn: async () => (await api.get('/sante/dossiers')).data,
  });

  const { data: elevesData } = useQuery({
    queryKey: ['sante-eleves-list'],
    queryFn: () => directeurService.getEleves({ per_page: 200 }),
    enabled: dossierModalOpen || visiteModalOpen,
  });

  const eleves: any[] = elevesData?.data || (Array.isArray(elevesData) ? elevesData : []);
  const dossiers: any[] = data?.dossiers || [];
  const visites: any[] = data?.visites || [];

  const handleSaveDossier = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!dossierForm.eleve_id) {
      toastError('Veuillez sélectionner un élève.');
      return;
    }
    setSaving(true);
    try {
      const { eleve_id, ...payload } = dossierForm;
      await api.put(`/eleves/${eleve_id}/dossier-sante`, payload);
      success('Dossier de santé mis à jour.');
      setDossierModalOpen(false);
      queryClient.invalidateQueries({ queryKey: ['sante-dossiers'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de l\'enregistrement.');
    } finally {
      setSaving(false);
    }
  };

  const handleSaveVisite = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!visiteForm.eleve_id || !visiteForm.motif.trim()) {
      toastError('Veuillez sélectionner un élève et indiquer le motif.');
      return;
    }
    setSaving(true);
    try {
      const { eleve_id, ...payload } = visiteForm;
      await api.post(`/eleves/${eleve_id}/visites-infirmerie`, payload);
      success('Visite à l\'infirmerie enregistrée.');
      setVisiteModalOpen(false);
      setVisiteForm({
        eleve_id: '',
        date_visite: new Date().toISOString().slice(0, 10),
        motif: '',
        soins_prodigues: '',
        orientation: 'retour_classe',
        parent_prevenu: true,
      });
      queryClient.invalidateQueries({ queryKey: ['sante-dossiers'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de l\'enregistrement.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Infirmerie & Santé Scolaire"
        title="Dossiers de santé & Suivi infirmerie"
        subtitle="Groupe sanguin, allergies, pathologies chroniques, contacts d'urgence et registre des passages à l'infirmerie."
        actions={
          <div className="flex items-center gap-2 flex-wrap">
            <Button
              size="sm"
              variant="outline"
              onClick={() => setVisiteModalOpen(true)}
            >
              <Stethoscope className="w-4 h-4" />
              Passage infirmerie
            </Button>
            <Button
              size="sm"
              onClick={() => setDossierModalOpen(true)}
              className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
            >
              <Plus className="w-4 h-4" />
              Fiche médicale élève
            </Button>
          </div>
        }
        footer={
          <div className="flex items-center gap-1.5">
            <button
              type="button"
              onClick={() => setActiveTab('dossiers')}
              className={`inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                activeTab === 'dossiers'
                  ? 'bg-[#2329A8] text-white'
                  : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'
              }`}
            >
              <HeartPulse className="w-3.5 h-3.5" />
              Dossiers médicaux ({dossiers.length})
            </button>
            <button
              type="button"
              onClick={() => setActiveTab('visites')}
              className={`inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                activeTab === 'visites'
                  ? 'bg-[#2329A8] text-white'
                  : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0]'
              }`}
            >
              <Stethoscope className="w-3.5 h-3.5" />
              Visites infirmerie ({visites.length})
            </button>
          </div>
        }
      />

      {isLoading ? (
        <div className="py-16 flex justify-center"><Spinner size="lg" /></div>
      ) : activeTab === 'dossiers' ? (
        dossiers.length === 0 ? (
          <EmptyState
            title="Aucun dossier de santé renseigné"
            description="Créez la fiche médicale d'un élève pour enregistrer son groupe sanguin, ses allergies et son contact d'urgence."
          />
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {dossiers.map((d) => (
              <Card key={d.id}>
                <div className="space-y-2.5">
                  <div className="flex items-center justify-between gap-2">
                    <div>
                      <h3 className="font-display text-sm font-bold text-[#181b2e] dark:text-white">
                        {d.eleve_prenoms} {d.eleve_nom}
                      </h3>
                      <span className="text-[11px] text-[#848aa3]">{d.eleve_matricule}</span>
                    </div>
                    {d.groupe_sanguin && (
                      <Badge variant="danger" size="sm">Groupe {d.groupe_sanguin}</Badge>
                    )}
                  </div>
                  {d.allergies && (
                    <p className="text-xs text-[#9c4213] dark:text-[#fdba74]">
                      <strong>Allergies :</strong> {d.allergies}
                    </p>
                  )}
                  {d.pathologies_chroniques && (
                    <p className="text-xs text-[#4e546d] dark:text-[#c7d0f0]">
                      <strong>Pathologies :</strong> {d.pathologies_chroniques}
                    </p>
                  )}
                  {d.traitements_en_cours && (
                    <p className="text-xs text-[#4e546d] dark:text-[#c7d0f0]">
                      <strong>Traitements :</strong> {d.traitements_en_cours}
                    </p>
                  )}
                  {(d.contact_urgence_nom || d.contact_urgence_telephone) && (
                    <div className="pt-1 flex items-center gap-1.5 text-xs font-semibold text-[#2329A8] dark:text-[#8aa4ff]">
                      <Phone className="w-3.5 h-3.5" />
                      Urgence : {[d.contact_urgence_nom, d.contact_urgence_telephone].filter(Boolean).join(' — ')}
                    </div>
                  )}
                </div>
              </Card>
            ))}
          </div>
        )
      ) : visites.length === 0 ? (
        <EmptyState
          title="Aucun passage à l'infirmerie"
          description="Enregistrez les visites infirmerie, soins prodigués et orientations médicales."
        />
      ) : (
        <div className="space-y-3">
          {visites.map((v) => (
            <Card key={v.id}>
              <div className="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                <div className="space-y-1">
                  <div className="flex items-center gap-2 flex-wrap">
                    <span className="text-xs font-bold text-[#181b2e] dark:text-white">
                      {v.eleve_prenoms} {v.eleve_nom}
                    </span>
                    <Badge variant="info" size="sm">{v.date_visite}</Badge>
                    {v.orientation && <Badge variant="neutral" size="sm">{v.orientation}</Badge>}
                    {v.parent_prevenu ? <Badge variant="success" size="sm">Parent prévenu</Badge> : null}
                  </div>
                  <p className="text-xs font-semibold text-[#2329A8] dark:text-[#8aa4ff]">{v.motif}</p>
                  {v.soins_prodigues && (
                    <p className="text-xs text-[#4e546d] dark:text-[#c7d0f0]">Soins : {v.soins_prodigues}</p>
                  )}
                </div>
                <span className="text-[11px] text-[#848aa3]">{v.auteur_nom || 'Infirmerie'}</span>
              </div>
            </Card>
          ))}
        </div>
      )}

      <Modal isOpen={dossierModalOpen} onClose={() => setDossierModalOpen(false)} title="Fiche médicale d'un élève">
        <form onSubmit={handleSaveDossier} className="space-y-3">
          <div>
            <label className="block text-xs font-semibold mb-1">Élève *</label>
            <select
              required
              value={dossierForm.eleve_id}
              onChange={(e) => setDossierForm({ ...dossierForm, eleve_id: e.target.value })}
              className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
            >
              <option value="">Sélectionner un élève...</option>
              {eleves.map((el: any) => (
                <option key={el.id} value={el.id}>{el.nom} {el.prenoms} ({el.matricule})</option>
              ))}
            </select>
          </div>
          <div className="grid grid-cols-2 gap-3">
            <Input
              label="Groupe sanguin"
              placeholder="Ex. O+, A-, AB+"
              value={dossierForm.groupe_sanguin}
              onChange={(e) => setDossierForm({ ...dossierForm, groupe_sanguin: e.target.value })}
            />
            <Input
              label="Médecin traitant"
              placeholder="Dr ..."
              value={dossierForm.medecin_traitant}
              onChange={(e) => setDossierForm({ ...dossierForm, medecin_traitant: e.target.value })}
            />
          </div>
          <Input
            label="Allergies connues"
            placeholder="Ex. Arachides, pénicilline..."
            value={dossierForm.allergies}
            onChange={(e) => setDossierForm({ ...dossierForm, allergies: e.target.value })}
          />
          <Input
            label="Pathologies chroniques / Traitements"
            placeholder="Ex. Asthme, drépanocytose..."
            value={dossierForm.pathologies_chroniques}
            onChange={(e) => setDossierForm({ ...dossierForm, pathologies_chroniques: e.target.value })}
          />
          <div className="grid grid-cols-2 gap-3">
            <Input
              label="Contact d'urgence (nom)"
              value={dossierForm.contact_urgence_nom}
              onChange={(e) => setDossierForm({ ...dossierForm, contact_urgence_nom: e.target.value })}
            />
            <Input
              label="Téléphone d'urgence"
              placeholder="+229 ..."
              value={dossierForm.contact_urgence_telephone}
              onChange={(e) => setDossierForm({ ...dossierForm, contact_urgence_telephone: e.target.value })}
            />
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setDossierModalOpen(false)}>Annuler</Button>
            <Button type="submit" isLoading={saving}>Enregistrer</Button>
          </div>
        </form>
      </Modal>

      <Modal isOpen={visiteModalOpen} onClose={() => setVisiteModalOpen(false)} title="Enregistrer un passage à l'infirmerie">
        <form onSubmit={handleSaveVisite} className="space-y-3">
          <div>
            <label className="block text-xs font-semibold mb-1">Élève *</label>
            <select
              required
              value={visiteForm.eleve_id}
              onChange={(e) => setVisiteForm({ ...visiteForm, eleve_id: e.target.value })}
              className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
            >
              <option value="">Sélectionner un élève...</option>
              {eleves.map((el: any) => (
                <option key={el.id} value={el.id}>{el.nom} {el.prenoms} ({el.matricule})</option>
              ))}
            </select>
          </div>
          <div className="grid grid-cols-2 gap-3">
            <Input
              label="Date *"
              type="date"
              required
              value={visiteForm.date_visite}
              onChange={(e) => setVisiteForm({ ...visiteForm, date_visite: e.target.value })}
            />
            <div>
              <label className="block text-xs font-semibold mb-1">Orientation</label>
              <select
                value={visiteForm.orientation}
                onChange={(e) => setVisiteForm({ ...visiteForm, orientation: e.target.value })}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                <option value="retour_classe">Retour en classe</option>
                <option value="repos">Repos à l&apos;infirmerie</option>
                <option value="retour_domicile">Retour au domicile</option>
                <option value="transfert_hopital">Transfert centre de santé</option>
              </select>
            </div>
          </div>
          <Input
            label="Motif / Symptômes *"
            required
            placeholder="Ex. Maux de tête, fièvre, chute en EPS..."
            value={visiteForm.motif}
            onChange={(e) => setVisiteForm({ ...visiteForm, motif: e.target.value })}
          />
          <Input
            label="Soins prodigués"
            value={visiteForm.soins_prodigues}
            onChange={(e) => setVisiteForm({ ...visiteForm, soins_prodigues: e.target.value })}
          />
          <label className="inline-flex items-center gap-2 text-xs cursor-pointer">
            <input
              type="checkbox"
              checked={visiteForm.parent_prevenu}
              onChange={(e) => setVisiteForm({ ...visiteForm, parent_prevenu: e.target.checked })}
            />
            Parent prévenu par téléphone / message
          </label>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setVisiteModalOpen(false)}>Annuler</Button>
            <Button type="submit" isLoading={saving}>Enregistrer</Button>
          </div>
        </form>
      </Modal>
    </div>
  );
};
