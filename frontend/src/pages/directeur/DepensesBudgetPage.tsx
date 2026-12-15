import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { HeroBanner, FuturisticKpiTile } from '../../components/dashboard/DashboardWidgets';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Modal } from '../../components/ui/Modal';
import { Input } from '../../components/ui/Input';
import { Spinner } from '../../components/ui/Spinner';
import { useToast } from '../../components/ui/Toast';
import { formatFCFA, formatDate } from '../../utils/formatters';
import { Wallet, TrendingUp, TrendingDown, Plus, Trash2, PieChart } from 'lucide-react';

const CATEGORIES = [
  { code: 'salaires', label: 'Salaires & Vacations' },
  { code: 'electricite_eau', label: 'Électricité (SBEE) & Eau (SONEB)' },
  { code: 'fournitures', label: 'Fournitures & Pédagogie' },
  { code: 'maintenance', label: 'Entretien & Maintenance' },
  { code: 'loyer', label: 'Loyer & Infrastructure' },
  { code: 'autre', label: 'Autres charges' },
];

export const DepensesBudgetPage: React.FC = () => {
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const [modalOpen, setModalOpen] = useState(false);
  const [saving, setSaving] = useState(false);
  const [form, setForm] = useState({
    categorie: 'electricite_eau',
    libelle: '',
    montant_fcfa: '',
    date_depense: new Date().toISOString().split('T')[0],
    mode_reglement: 'especes',
    beneficiaire: '',
    reference: '',
  });

  const { data, isLoading } = useQuery({
    queryKey: ['depenses-budget'],
    queryFn: async () => (await api.get('/depenses')).data?.data,
  });

  const handleCreate = async (e: React.FormEvent) => {
    e.preventDefault();
    setSaving(true);
    try {
      await api.post('/depenses', {
        ...form,
        montant_fcfa: Number(form.montant_fcfa),
      });
      success('Dépense enregistrée.');
      setModalOpen(false);
      setForm((prev) => ({ ...prev, libelle: '', montant_fcfa: '', beneficiaire: '', reference: '' }));
      queryClient.invalidateQueries({ queryKey: ['depenses-budget'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de l\'enregistrement.');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (id: number) => {
    if (!window.confirm('Supprimer cette dépense ?')) return;
    try {
      await api.delete(`/depenses/${id}`);
      success('Dépense supprimée.');
      queryClient.invalidateQueries({ queryKey: ['depenses-budget'] });
    } catch (err: any) {
      toastError(err?.message || 'Suppression impossible.');
    }
  };

  if (isLoading) {
    return <div className="py-16 flex justify-center"><Spinner size="lg" /></div>;
  }

  const bilan = data?.bilan || { total_encaisse_fcfa: 0, total_depenses_fcfa: 0, solde_net_fcfa: 0, total_budget_prevu_fcfa: 0 };
  const parCategorie = data?.par_categorie || [];
  const depenses = data?.depenses || [];

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Comptabilité & Trésorerie"
        title="Dépenses & Budget de l'Établissement"
        subtitle="Suivi des charges (Salaires, SBEE/SONEB, fournitures, loyer) et résultat net en FCFA."
        actions={
          <Button
            size="sm"
            onClick={() => setModalOpen(true)}
            className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
          >
            <Plus className="w-4 h-4" />
            Enregistrer une dépense
          </Button>
        }
      />

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <FuturisticKpiTile
          label="Recettes encaissées"
          value={formatFCFA(bilan.total_encaisse_fcfa)}
          icon={<TrendingUp className="w-5 h-5" />}
          accent="emerald"
          subtext="Scolarité & frais validés"
        />
        <FuturisticKpiTile
          label="Total dépenses"
          value={formatFCFA(bilan.total_depenses_fcfa)}
          icon={<TrendingDown className="w-5 h-5" />}
          accent="orange"
          subtext="Charges de l'année"
        />
        <FuturisticKpiTile
          label="Solde trésorerie net"
          value={formatFCFA(bilan.solde_net_fcfa)}
          icon={<Wallet className="w-5 h-5" />}
          accent={bilan.solde_net_fcfa >= 0 ? 'blue' : 'orange'}
          featured
          subtext="Recettes − Dépenses"
        />
        <FuturisticKpiTile
          label="Budget prévisionnel"
          value={formatFCFA(bilan.total_budget_prevu_fcfa)}
          icon={<PieChart className="w-5 h-5" />}
          accent="gold"
          subtext="Plafond annuel configuré"
        />
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <Card title="Répartition par poste budgétaire" className="lg:col-span-5">
          <div className="space-y-3">
            {parCategorie.map((cat: any) => (
              <div key={cat.categorie} className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] border border-[#e5d8d0] dark:border-[#252d5c] space-y-1.5 text-xs">
                <div className="flex items-center justify-between gap-2">
                  <span className="font-semibold text-[#181b2e] dark:text-white">{cat.libelle}</span>
                  <span className="font-bold text-[#2329A8] dark:text-[#8aa4ff] tabular-nums">
                    {formatFCFA(cat.realise_fcfa)}
                  </span>
                </div>
                {cat.budget_prevu_fcfa > 0 && (
                  <div className="space-y-1">
                    <div className="w-full h-1.5 rounded-full bg-[#e5d8d0] dark:bg-[#252d5c] overflow-hidden">
                      <div
                        className="h-full bg-[#355CF5]"
                        style={{ width: `${Math.min(100, cat.taux_execution ?? 0)}%` }}
                      />
                    </div>
                    <p className="text-[10px] text-[#5a607a]">
                      Budget prévu : {formatFCFA(cat.budget_prevu_fcfa)} ({cat.taux_execution ?? 0} %)
                    </p>
                  </div>
                )}
              </div>
            ))}
          </div>
        </Card>

        <Card title="Journal des dépenses" className="lg:col-span-7">
          {depenses.length === 0 ? (
            <p className="text-xs text-[#5a607a] py-8 text-center">Aucune dépense enregistrée pour l&apos;année courante.</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs">
                <thead>
                  <tr className="border-b border-[#ece3dd] dark:border-[#252d5c] text-[#5a607a]">
                    <th className="py-2 pr-3">Date</th>
                    <th className="py-2 pr-3">Libellé</th>
                    <th className="py-2 pr-3">Poste</th>
                    <th className="py-2 pr-3 text-right">Montant</th>
                    <th className="py-2"></th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-[#f2e7e1] dark:divide-[#1e254d]">
                  {depenses.map((d: any) => (
                    <tr key={d.id}>
                      <td className="py-2.5 pr-3 whitespace-nowrap">{formatDate(d.date_depense)}</td>
                      <td className="py-2.5 pr-3">
                        <p className="font-semibold text-[#181b2e] dark:text-white">{d.libelle}</p>
                        {d.beneficiaire && <p className="text-[10px] text-[#848aa3]">{d.beneficiaire}</p>}
                      </td>
                      <td className="py-2.5 pr-3">
                        <Badge variant="neutral" size="sm">{d.categorie_libelle}</Badge>
                      </td>
                      <td className="py-2.5 pr-3 text-right font-bold text-[#FF6624] tabular-nums whitespace-nowrap">
                        {formatFCFA(d.montant_fcfa)}
                      </td>
                      <td className="py-2.5 text-right">
                        <button
                          type="button"
                          onClick={() => handleDelete(d.id)}
                          className="text-[#848aa3] hover:text-[#FF6624]"
                          title="Supprimer"
                        >
                          <Trash2 className="w-3.5 h-3.5" />
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </Card>
      </div>

      <Modal isOpen={modalOpen} onClose={() => setModalOpen(false)} title="Nouvelle dépense (FCFA)">
        <form onSubmit={handleCreate} className="space-y-4">
          <div>
            <label className="block text-xs font-semibold mb-1">Catégorie *</label>
            <select
              value={form.categorie}
              onChange={(e) => setForm({ ...form, categorie: e.target.value })}
              className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]"
            >
              {CATEGORIES.map((c) => <option key={c.code} value={c.code}>{c.label}</option>)}
            </select>
          </div>
          <Input
            label="Libellé *"
            placeholder="Ex. Facture SBEE Mars"
            required
            value={form.libelle}
            onChange={(e) => setForm({ ...form, libelle: e.target.value })}
          />
          <div className="grid grid-cols-2 gap-3">
            <Input
              label="Montant (FCFA) *"
              type="number"
              min={1}
              required
              value={form.montant_fcfa}
              onChange={(e) => setForm({ ...form, montant_fcfa: e.target.value })}
            />
            <Input
              label="Date *"
              type="date"
              required
              value={form.date_depense}
              onChange={(e) => setForm({ ...form, date_depense: e.target.value })}
            />
          </div>
          <div className="grid grid-cols-2 gap-3">
            <Input
              label="Bénéficiaire"
              placeholder="SBEE, SONEB, Fournisseur..."
              value={form.beneficiaire}
              onChange={(e) => setForm({ ...form, beneficiaire: e.target.value })}
            />
            <Input
              label="Référence pièce"
              placeholder="N° facture / reçu"
              value={form.reference}
              onChange={(e) => setForm({ ...form, reference: e.target.value })}
            />
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setModalOpen(false)}>Annuler</Button>
            <Button type="submit" isLoading={saving}>Enregistrer</Button>
          </div>
        </form>
      </Modal>
    </div>
  );
};
