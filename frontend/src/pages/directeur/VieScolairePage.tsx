import React, { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { directeurService } from '../../services/directeurService';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Select } from '../../components/ui/Select';
import { Input } from '../../components/ui/Input';
import { Modal } from '../../components/ui/Modal';
import { Spinner } from '../../components/ui/Spinner';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import { CheckCircle2, Trash2, CalendarCheck, ShieldAlert, Plus, Bell } from 'lucide-react';

const SANCTIONS_OPTIONS = [
  { value: 'avertissement', label: 'Avertissement' },
  { value: 'blame', label: 'Blâme' },
  { value: 'convocation_parent', label: 'Convocation des parents' },
  { value: 'retenue', label: 'Retenue / Travail d\'intérêt scolaire' },
  { value: 'exclusion_temporaire', label: 'Exclusion temporaire' },
  { value: 'conseil_discipline', label: 'Passage en Conseil de discipline' },
];

const SANCTION_LABELS: Record<string, string> = Object.fromEntries(
  SANCTIONS_OPTIONS.map((s) => [s.value, s.label])
);

export const VieScolairePage: React.FC = () => {
  const queryClient = useQueryClient();
  const { success, error: toastError } = useToast();

  const [activeTab, setActiveTab] = useState<'absences' | 'sanctions'>('absences');
  const [selectedClasseId, setSelectedClasseId] = useState<string>('');
  const [selectedDate, setSelectedDate] = useState<string>(new Date().toISOString().slice(0, 10));
  const [justifierTarget, setJustifierTarget] = useState<any | null>(null);
  const [motifJustif, setMotifJustif] = useState<string>('Certificat médical / justificatif parental');
  const [deleteTarget, setDeleteTarget] = useState<any | null>(null);
  const [sanctionModalOpen, setSanctionModalOpen] = useState(false);
  const [sanctionForm, setSanctionForm] = useState({
    eleve_id: '',
    date_fait: new Date().toISOString().slice(0, 10),
    type_sanction: 'avertissement',
    gravite: 'attention',
    titre: '',
    description: '',
    decision_prise: '',
    notifier_parents: true,
  });

  const { data: classesData, isLoading: loadingClasses } = useQuery({
    queryKey: ['classes-vie-scolaire'],
    queryFn: () => directeurService.getClasses(),
  });

  const classes = classesData?.data || (Array.isArray(classesData) ? classesData : []);
  const classeId = selectedClasseId || (classes[0]?.id ? String(classes[0].id) : '');

  const { data: absencesData, isLoading: loadingAbsences } = useQuery({
    queryKey: ['absences-classe-vie-scolaire', classeId, selectedDate],
    queryFn: async () => {
      const res = await api.get(`/classes/${classeId}/absences`, {
        params: selectedDate ? { date: selectedDate } : {},
      });
      const payload = res.data;
      if (Array.isArray(payload)) return payload;
      if (Array.isArray(payload?.absences)) return payload.absences;
      if (Array.isArray(payload?.data)) return payload.data;
      return [];
    },
    enabled: Boolean(classeId),
  });

  const absences = Array.isArray(absencesData) ? absencesData : [];

  const { data: sanctionsList = [], isLoading: loadingSanctions } = useQuery<any[]>({
    queryKey: ['discipline-sanctions'],
    queryFn: async () => (await api.get('/discipline/sanctions')).data?.data || [],
    enabled: activeTab === 'sanctions',
  });

  const { data: elevesClasse = [] } = useQuery<any[]>({
    queryKey: ['discipline-eleves-classe', classeId],
    queryFn: async () => {
      const res = await api.get(`/classes/${classeId}/eleves`);
      return res.data?.data || (Array.isArray(res.data) ? res.data : []);
    },
    enabled: Boolean(classeId) && sanctionModalOpen,
  });

  const createSanctionMutation = useMutation({
    mutationFn: async () => {
      const res = await api.post(`/eleves/${sanctionForm.eleve_id}/faits`, {
        date_fait: sanctionForm.date_fait,
        type: 'discipline',
        gravite: sanctionForm.gravite,
        type_sanction: sanctionForm.type_sanction,
        decision_prise: sanctionForm.decision_prise.trim() || undefined,
        titre: sanctionForm.titre.trim(),
        description: sanctionForm.description.trim(),
        notifier_parents: sanctionForm.notifier_parents,
        visible_parent: true,
      });
      return res.data;
    },
    onSuccess: (res) => {
      success(res?.message || 'Sanction enregistrée avec succès.');
      setSanctionModalOpen(false);
      setSanctionForm({
        eleve_id: '',
        date_fait: new Date().toISOString().slice(0, 10),
        type_sanction: 'avertissement',
        gravite: 'attention',
        titre: '',
        description: '',
        decision_prise: '',
        notifier_parents: true,
      });
      queryClient.invalidateQueries({ queryKey: ['discipline-sanctions'] });
    },
    onError: (err: any) => {
      toastError(err?.message || 'Impossible d\'enregistrer cette sanction.');
    },
  });

  const justifierMutation = useMutation({
    mutationFn: async ({ absenceId, motif }: { absenceId: number; motif: string }) => {
      await api.patch(`/absences/${absenceId}/justifier`, {
        motif: motif.trim() || 'Justifié par la vie scolaire',
      });
    },
    onSuccess: () => {
      success('Absence justifiée avec succès.');
      setJustifierTarget(null);
      queryClient.invalidateQueries({ queryKey: ['absences-classe-vie-scolaire'] });
    },
    onError: (err: any) => {
      toastError(err?.message || 'Erreur lors de la justification.');
    },
  });

  const supprimerMutation = useMutation({
    mutationFn: async (absenceId: number) => {
      await api.delete(`/absences/${absenceId}`);
    },
    onSuccess: () => {
      success('Enregistrement supprimé.');
      setDeleteTarget(null);
      queryClient.invalidateQueries({ queryKey: ['absences-classe-vie-scolaire'] });
    },
    onError: (err: any) => {
      toastError(err?.message || 'Erreur lors de la suppression.');
    },
  });

  if (loadingClasses) {
    return (
      <div className="flex justify-center py-24">
        <Spinner size="lg" label="Chargement des classes..." />
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h2 className="font-display text-xl font-bold text-[#2329A8] dark:text-[#8aa4ff] tracking-tight">
            Vie Scolaire, Assiduité &amp; Discipline
          </h2>
          <p className="text-xs text-[#5a607a] dark:text-[#9aa3c7] mt-1">
            Suivi des absences et retards par classe, sanctions disciplinaires formelles et notification automatique aux parents.
          </p>
        </div>

        <div className="flex items-center gap-2">
          <div className="inline-flex items-center p-0.5 rounded-lg border border-[#e5d8d0] dark:border-[#252d5c] bg-[#faf6f3] dark:bg-[#0e132b]">
            <button
              type="button"
              onClick={() => setActiveTab('absences')}
              className={`px-3 py-1.5 rounded-md text-xs font-semibold transition-colors ${
                activeTab === 'absences'
                  ? 'bg-[#2329A8] text-white'
                  : 'text-[#5a607a] dark:text-[#9aa3c7]'
              }`}
            >
              Absences &amp; Retards
            </button>
            <button
              type="button"
              onClick={() => setActiveTab('sanctions')}
              className={`inline-flex items-center gap-1 px-3 py-1.5 rounded-md text-xs font-semibold transition-colors ${
                activeTab === 'sanctions'
                  ? 'bg-[#2329A8] text-white'
                  : 'text-[#5a607a] dark:text-[#9aa3c7]'
              }`}
            >
              <ShieldAlert className="w-3.5 h-3.5" />
              Sanctions &amp; Discipline
            </button>
          </div>

          {activeTab === 'sanctions' && (
            <Button
              size="sm"
              onClick={() => setSanctionModalOpen(true)}
              className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
            >
              <Plus className="w-4 h-4" />
              Enregistrer une sanction
            </Button>
          )}
        </div>
      </div>

      {activeTab === 'sanctions' ? (
        loadingSanctions ? (
          <div className="flex justify-center py-12">
            <Spinner size="md" label="Chargement des sanctions disciplinaires..." />
          </div>
        ) : sanctionsList.length === 0 ? (
          <EmptyState
            title="Aucune sanction enregistrée"
            description="Les avertissements, blâmes, convocations et décisions disciplinaires apparaîtront ici avec leur statut de notification parentale."
          />
        ) : (
          <div className="space-y-3">
            {sanctionsList.map((s) => (
              <Card key={s.id}>
                <div className="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                  <div className="space-y-1.5">
                    <div className="flex items-center gap-2 flex-wrap">
                      <Badge
                        variant={
                          s.type_sanction === 'exclusion_temporaire' || s.type_sanction === 'conseil_discipline'
                            ? 'danger'
                            : s.type_sanction === 'blame'
                              ? 'warning'
                              : 'info'
                        }
                        size="sm"
                      >
                        {SANCTION_LABELS[s.type_sanction] || 'Discipline'}
                      </Badge>
                      <span className="text-xs font-bold text-[#181b2e] dark:text-white">
                        {s.eleve?.nom_complet || `Élève #${s.eleve_id}`}
                        {s.eleve?.matricule ? ` (${s.eleve.matricule})` : ''}
                      </span>
                      <span className="text-[11px] text-[#848aa3]">{s.date_fait}</span>
                      {s.parent_notifie_le && (
                        <Badge variant="success" size="sm">
                          <Bell className="w-3 h-3 mr-1 inline" />
                          Parent notifié
                        </Badge>
                      )}
                    </div>
                    <h4 className="font-display text-sm font-bold text-[#181b2e] dark:text-white">{s.titre}</h4>
                    <p className="text-xs text-[#4e546d] dark:text-[#c7d0f0]">{s.description}</p>
                    {s.decision_prise && (
                      <p className="text-xs font-semibold text-[#c2410c] dark:text-[#fdba74]">
                        Décision : {s.decision_prise}
                      </p>
                    )}
                  </div>
                  <div className="text-[11px] text-[#848aa3] shrink-0">
                    Par {s.auteur?.name || 'Vie scolaire'}
                  </div>
                </div>
              </Card>
            ))}
          </div>
        )
      ) : (
        <>

      <Card>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <Select
            label="Classe"
            value={classeId}
            onChange={(e) => setSelectedClasseId(e.target.value)}
            options={classes.map((c: any) => ({
              value: String(c.id),
              label: c.libelle,
            }))}
          />
          <Input
            label="Filtrer par date (optionnel)"
            type="date"
            value={selectedDate}
            onChange={(e) => setSelectedDate(e.target.value)}
          />
        </div>
      </Card>

      {loadingAbsences ? (
        <div className="flex justify-center py-12">
          <Spinner size="md" label="Chargement des absences..." />
        </div>
      ) : absences.length === 0 ? (
        <EmptyState
          title="Aucune absence enregistrée"
          description="Aucun retard ni absence trouvé pour cette classe sur la date sélectionnée."
        />
      ) : (
        <div className="bg-white border border-[#e5d8d0] rounded-xl shadow-xs overflow-x-auto">
          <table className="w-full text-left border-collapse">
            <thead>
              <tr className="border-b border-[#e5d8d0] bg-[#faf6f3] text-[11px] font-semibold text-[#5a607a] uppercase tracking-wider">
                <th className="py-3 px-4">Élève</th>
                <th className="py-3 px-4">Date</th>
                <th className="py-3 px-4">Type</th>
                <th className="py-3 px-4">Statut</th>
                <th className="py-3 px-4">Motif</th>
                <th className="py-3 px-4 text-right">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[#F2E7E1] text-xs">
              {absences.map((a: any) => (
                <tr key={a.id} className="hover:bg-[#faf6f3]/70">
                  <td className="py-3 px-4 font-semibold text-[#181b2e]">
                    {a.eleve ? `${a.eleve.nom} ${a.eleve.prenoms}` : `Élève #${a.eleve_id}`}
                  </td>
                  <td className="py-3 px-4 text-[#5a607a]">{a.date}</td>
                  <td className="py-3 px-4">
                    <Badge variant={a.type === 'retard' ? 'warning' : 'danger'}>
                      {a.type === 'retard' ? `Retard (${a.duree_minutes || 0} min)` : 'Absence'}
                    </Badge>
                  </td>
                  <td className="py-3 px-4">
                    <Badge variant={a.justifiee ? 'success' : 'neutral'}>
                      {a.justifiee ? 'Justifiée' : 'Non justifiée'}
                    </Badge>
                  </td>
                  <td className="py-3 px-4 text-[#5a607a]">{a.motif || '—'}</td>
                  <td className="py-3 px-4 text-right space-x-2">
                    {!a.justifiee && (
                      <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => {
                          setJustifierTarget(a);
                          setMotifJustif(a.motif || 'Justificatif parental présenté');
                        }}
                      >
                        <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600" />
                        Justifier
                      </Button>
                    )}
                    <Button
                      variant="ghost"
                      size="sm"
                      onClick={() => setDeleteTarget(a)}
                    >
                      <Trash2 className="w-3.5 h-3.5 text-[#FF6624]" />
                      Supprimer
                    </Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      <div className="flex items-center gap-2 text-xs text-[#5a607a]">
        <CalendarCheck className="w-4 h-4 text-[#355CF5]" />
        <span>Toute justification met automatiquement à jour les indicateurs d&apos;assiduité du tableau de bord.</span>
      </div>
        </>
      )}

      {/* Modal Enregistrer une sanction disciplinaire */}
      <Modal
        isOpen={sanctionModalOpen}
        onClose={() => setSanctionModalOpen(false)}
        title="Enregistrer une sanction disciplinaire"
      >
        <form
          onSubmit={(e) => {
            e.preventDefault();
            if (!sanctionForm.eleve_id || !sanctionForm.titre.trim() || !sanctionForm.description.trim()) {
              toastError('Veuillez renseigner l\'élève, l\'objet et le motif.');
              return;
            }
            createSanctionMutation.mutate();
          }}
          className="space-y-4"
        >
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <Select
              label="Classe de l'élève"
              value={classeId}
              onChange={(e) => {
                setSelectedClasseId(e.target.value);
                setSanctionForm((prev) => ({ ...prev, eleve_id: '' }));
              }}
              options={classes.map((c: any) => ({ value: String(c.id), label: c.libelle }))}
            />
            <div>
              <label className="block text-xs font-semibold mb-1">Élève *</label>
              <select
                required
                value={sanctionForm.eleve_id}
                onChange={(e) => setSanctionForm({ ...sanctionForm, eleve_id: e.target.value })}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                <option value="">Sélectionner un élève...</option>
                {elevesClasse.map((el: any) => (
                  <option key={el.id} value={el.id}>
                    {el.nom} {el.prenoms}
                  </option>
                ))}
              </select>
            </div>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold mb-1">Nature de la sanction *</label>
              <select
                value={sanctionForm.type_sanction}
                onChange={(e) => setSanctionForm({ ...sanctionForm, type_sanction: e.target.value })}
                className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              >
                {SANCTIONS_OPTIONS.map((opt) => (
                  <option key={opt.value} value={opt.value}>{opt.label}</option>
                ))}
              </select>
            </div>
            <Input
              label="Date *"
              type="date"
              required
              value={sanctionForm.date_fait}
              onChange={(e) => setSanctionForm({ ...sanctionForm, date_fait: e.target.value })}
            />
          </div>

          <Input
            label="Objet *"
            required
            placeholder="Ex. Indiscipline répétée / Retard injustifié"
            value={sanctionForm.titre}
            onChange={(e) => setSanctionForm({ ...sanctionForm, titre: e.target.value })}
          />

          <div>
            <label className="block text-xs font-semibold mb-1">Faits constatés *</label>
            <textarea
              required
              rows={3}
              value={sanctionForm.description}
              onChange={(e) => setSanctionForm({ ...sanctionForm, description: e.target.value })}
              className="w-full p-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
              placeholder="Décrivez précisément les faits..."
            />
          </div>

          <Input
            label="Décision / Suite attendue (optionnel)"
            placeholder="Ex. Convocation des parents lundi à 09h00"
            value={sanctionForm.decision_prise}
            onChange={(e) => setSanctionForm({ ...sanctionForm, decision_prise: e.target.value })}
          />

          <label className="inline-flex items-center gap-2 text-xs text-[#4e546d] dark:text-[#c7d0f0] cursor-pointer">
            <input
              type="checkbox"
              checked={sanctionForm.notifier_parents}
              onChange={(e) => setSanctionForm({ ...sanctionForm, notifier_parents: e.target.checked })}
              className="rounded border-[#e5d8d0]"
            />
            Notifier automatiquement le(s) parent(s) (notification in-app + e-mail)
          </label>

          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" size="sm" onClick={() => setSanctionModalOpen(false)}>
              Annuler
            </Button>
            <Button type="submit" size="sm" isLoading={createSanctionMutation.isPending}>
              Enregistrer la sanction
            </Button>
          </div>
        </form>
      </Modal>

      {/* Modal de justification motivée */}
      <Modal
        isOpen={Boolean(justifierTarget)}
        onClose={() => setJustifierTarget(null)}
        title="Justifier une absence ou un retard"
      >
        <div className="space-y-4">
          <p className="text-xs text-[#5a607a]">
            Précisez le motif officiel de justification pour{' '}
            <strong className="text-[#181b2e]">
              {justifierTarget?.eleve
                ? `${justifierTarget.eleve.nom} ${justifierTarget.eleve.prenoms}`
                : `Élève #${justifierTarget?.eleve_id}`}
            </strong>{' '}
            (date : {justifierTarget?.date}).
          </p>
          <Input
            label="Motif de justification"
            value={motifJustif}
            onChange={(e) => setMotifJustif(e.target.value)}
            placeholder="Ex. Certificat médical, convocation familiale..."
          />
          <div className="flex justify-end gap-2 pt-2">
            <Button variant="outline" size="sm" onClick={() => setJustifierTarget(null)}>
              Annuler
            </Button>
            <Button
              variant="primary"
              size="sm"
              isLoading={justifierMutation.isPending}
              onClick={() =>
                justifierTarget &&
                justifierMutation.mutate({ absenceId: justifierTarget.id, motif: motifJustif })
              }
            >
              Confirmer la justification
            </Button>
          </div>
        </div>
      </Modal>

      {/* Modal de confirmation de suppression */}
      <Modal
        isOpen={Boolean(deleteTarget)}
        onClose={() => setDeleteTarget(null)}
        title="Confirmer la suppression"
      >
        <div className="space-y-4">
          <p className="text-xs text-[#5a607a]">
            Voulez-vous vraiment supprimer cet enregistrement d&apos;assiduité du{' '}
            <strong className="text-[#181b2e]">{deleteTarget?.date}</strong> ? Cette action mettra à jour les statistiques d&apos;assiduité.
          </p>
          <div className="flex justify-end gap-2 pt-2">
            <Button variant="outline" size="sm" onClick={() => setDeleteTarget(null)}>
              Annuler
            </Button>
            <Button
              variant="danger"
              size="sm"
              isLoading={supprimerMutation.isPending}
              onClick={() => deleteTarget && supprimerMutation.mutate(deleteTarget.id)}
            >
              Supprimer définitivement
            </Button>
          </div>
        </div>
      </Modal>
    </div>
  );
};
