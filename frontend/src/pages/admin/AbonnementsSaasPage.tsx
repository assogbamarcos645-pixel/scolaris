import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { useAuth } from '../../context/AuthContext';
import { HeroBanner } from '../../components/dashboard/DashboardWidgets';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Modal } from '../../components/ui/Modal';
import { Input } from '../../components/ui/Input';
import { Spinner } from '../../components/ui/Spinner';
import { useToast } from '../../components/ui/Toast';
import { CreditCard, CheckCircle2, Receipt, Building2 } from 'lucide-react';

export const AbonnementsSaasPage: React.FC = () => {
  const { user } = useAuth();
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();
  const isAdmin = user?.role === 'admin';

  const [editTarget, setEditTarget] = useState<any | null>(null);
  const [factureTarget, setFactureTarget] = useState<any | null>(null);
  const [saving, setSaving] = useState(false);

  const [planForm, setPlanForm] = useState({
    plan: 'standard',
    statut: 'actif',
    limite_eleves: '500',
    montant_mensuel_fcfa: '25000',
    date_fin: '',
  });

  const [factureForm, setFactureForm] = useState({
    periode_libelle: new Date().toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' }),
    montant_fcfa: '25000',
    date_echeance: new Date(Date.now() + 15 * 86400000).toISOString().slice(0, 10),
  });

  const { data: adminData, isLoading: loadingAdmin } = useQuery({
    queryKey: ['admin-abonnements-saas'],
    queryFn: async () => (await api.get('/admin/abonnements')).data,
    enabled: isAdmin,
  });

  const { data: directeurData, isLoading: loadingDir } = useQuery({
    queryKey: ['directeur-mon-abonnement'],
    queryFn: async () => (await api.get('/saas/mon-abonnement')).data,
    enabled: !isAdmin,
  });

  const handleSavePlan = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!editTarget) return;
    setSaving(true);
    try {
      await api.put(`/admin/etablissements/${editTarget.etablissement_id}/abonnement`, {
        plan: planForm.plan,
        statut: planForm.statut,
        limite_eleves: Number(planForm.limite_eleves),
        montant_mensuel_fcfa: Number(planForm.montant_mensuel_fcfa),
        date_fin: planForm.date_fin || undefined,
      });
      success('Abonnement SaaS mis à jour.');
      setEditTarget(null);
      queryClient.invalidateQueries({ queryKey: ['admin-abonnements-saas'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de la mise à jour.');
    } finally {
      setSaving(false);
    }
  };

  const handleCreateFacture = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!factureTarget) return;
    setSaving(true);
    try {
      await api.post(`/admin/abonnements/${factureTarget.abonnement.id}/factures`, {
        periode_libelle: factureForm.periode_libelle,
        montant_fcfa: Number(factureForm.montant_fcfa),
        date_echeance: factureForm.date_echeance,
      });
      success('Facture SaaS émise.');
      setFactureTarget(null);
      queryClient.invalidateQueries({ queryKey: ['admin-abonnements-saas'] });
    } catch (err: any) {
      toastError(err?.message || 'Impossible de créer la facture.');
    } finally {
      setSaving(false);
    }
  };

  const handleMarquerPayee = async (factureId: number) => {
    try {
      await api.post(`/admin/factures-saas/${factureId}/marquer-payee`);
      success('Facture marquée payée.');
      queryClient.invalidateQueries({ queryKey: ['admin-abonnements-saas'] });
    } catch (err: any) {
      toastError(err?.message || 'Action impossible.');
    }
  };

  if (loadingAdmin || loadingDir) {
    return <div className="py-16 flex justify-center"><Spinner size="lg" /></div>;
  }

  if (!isAdmin) {
    const abo = directeurData?.abonnement;
    const factures: any[] = directeurData?.factures || [];
    const nbEleves = directeurData?.nb_eleves_actuels || 0;
    const pct = abo?.limite_eleves ? Math.min(100, Math.round((nbEleves / abo.limite_eleves) * 100)) : 0;

    return (
      <div className="space-y-6">
        <HeroBanner
          badge="Abonnement Scolaris SaaS"
          title="Mon plan & Facturation"
          subtitle="Suivez votre formule active, votre quota d'élèves et l'historique de vos factures Scolaris."
        />

        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          <Card>
            <p className="text-[11px] uppercase font-semibold text-[#5a607a] dark:text-[#9aa3c7]">Plan actuel</p>
            <p className="font-display text-xl font-bold text-[#2329A8] dark:text-[#8aa4ff] mt-1 capitalize">
              {abo?.plan || 'essai'}
            </p>
            <Badge variant={abo?.statut === 'actif' ? 'success' : 'warning'} size="sm">{abo?.statut || 'essai'}</Badge>
          </Card>
          <Card>
            <p className="text-[11px] uppercase font-semibold text-[#5a607a] dark:text-[#9aa3c7]">Redevance mensuelle</p>
            <p className="font-display text-xl font-bold text-[#181b2e] dark:text-white mt-1">
              {Number(abo?.montant_mensuel_fcfa || 0).toLocaleString('fr-FR')} FCFA
            </p>
            <p className="text-[11px] text-[#848aa3]">Échéance : {abo?.date_fin || '—'}</p>
          </Card>
          <Card>
            <p className="text-[11px] uppercase font-semibold text-[#5a607a] dark:text-[#9aa3c7]">Quota élèves</p>
            <p className="font-display text-xl font-bold text-[#181b2e] dark:text-white mt-1">
              {nbEleves} / {abo?.limite_eleves || 150} ({pct}%)
            </p>
            <div className="w-full h-2 rounded-full bg-[#e5d8d0] dark:bg-[#252d5c] mt-2 overflow-hidden">
              <div className="h-full bg-[#2329A8]" style={{ width: `${pct}%` }} />
            </div>
          </Card>
        </div>

        <Card title="Factures Scolaris" subtitle={`${factures.length} facture(s)`}>
          {factures.length === 0 ? (
            <p className="text-xs text-[#848aa3] py-4">Aucune facture émise pour le moment.</p>
          ) : (
            <div className="space-y-2">
              {factures.map((f) => (
                <div key={f.id} className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] flex items-center justify-between gap-2 text-xs">
                  <div>
                    <span className="font-bold text-[#181b2e] dark:text-white">{f.numero}</span>
                    <span className="text-[#5a607a] dark:text-[#9aa3c7]"> · {f.periode_libelle} · Échéance {f.date_echeance}</span>
                  </div>
                  <div className="flex items-center gap-2">
                    <span className="font-bold">{Number(f.montant_fcfa).toLocaleString('fr-FR')} FCFA</span>
                    <Badge variant={f.statut === 'payee' ? 'success' : 'warning'} size="sm">{f.statut}</Badge>
                  </div>
                </div>
              ))}
            </div>
          )}
        </Card>
      </div>
    );
  }

  const items: any[] = adminData?.data || [];

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Administration SaaS"
        title="Abonnements & Facturation des établissements"
        subtitle={`Revenu mensuel récurrent actif (MRR) : ${Number(adminData?.mrr_fcfa || 0).toLocaleString('fr-FR')} FCFA sur ${items.length} établissement(s).`}
      />

      <div className="space-y-4">
        {items.map((item) => (
          <Card key={item.etablissement_id}>
            <div className="space-y-3">
              <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-2.5">
                  <Building2 className="w-5 h-5 text-[#2329A8] dark:text-[#8aa4ff]" />
                  <div>
                    <h3 className="font-display text-sm font-bold text-[#181b2e] dark:text-white">
                      {item.etablissement_nom} ({item.etablissement_code})
                    </h3>
                    <p className="text-xs text-[#5a607a] dark:text-[#9aa3c7]">
                      Plan <strong className="uppercase">{item.abonnement.plan}</strong> · {item.nb_eleves}/{item.abonnement.limite_eleves} élèves · {Number(item.abonnement.montant_mensuel_fcfa).toLocaleString('fr-FR')} FCFA/mois
                    </p>
                  </div>
                </div>

                <div className="flex items-center gap-2">
                  <Badge variant={item.abonnement.statut === 'actif' ? 'success' : 'warning'} size="sm">
                    {item.abonnement.statut}
                  </Badge>
                  <Button
                    size="sm"
                    variant="outline"
                    onClick={() => {
                      setEditTarget(item);
                      setPlanForm({
                        plan: item.abonnement.plan,
                        statut: item.abonnement.statut,
                        limite_eleves: String(item.abonnement.limite_eleves),
                        montant_mensuel_fcfa: String(item.abonnement.montant_mensuel_fcfa),
                        date_fin: item.abonnement.date_fin || '',
                      });
                    }}
                  >
                    <CreditCard className="w-3.5 h-3.5" />
                    Modifier plan
                  </Button>
                  <Button
                    size="sm"
                    onClick={() => {
                      setFactureTarget(item);
                      setFactureForm((prev) => ({
                        ...prev,
                        montant_fcfa: String(item.abonnement.montant_mensuel_fcfa || 25000),
                      }));
                    }}
                  >
                    <Receipt className="w-3.5 h-3.5" />
                    Facturer
                  </Button>
                </div>
              </div>

              {item.factures?.length > 0 && (
                <div className="space-y-1.5 pt-2 border-t border-[#e5d8d0] dark:border-[#252d5c]">
                  {item.factures.map((f: any) => (
                    <div key={f.id} className="flex items-center justify-between text-xs py-1 px-2 rounded bg-[#faf6f3] dark:bg-[#1a2147]">
                      <span>
                        <strong>{f.numero}</strong> · {f.periode_libelle} · {Number(f.montant_fcfa).toLocaleString('fr-FR')} FCFA
                      </span>
                      <div className="flex items-center gap-2">
                        <Badge variant={f.statut === 'payee' ? 'success' : 'warning'} size="sm">{f.statut}</Badge>
                        {f.statut !== 'payee' && (
                          <button
                            type="button"
                            onClick={() => handleMarquerPayee(f.id)}
                            className="inline-flex items-center gap-1 text-emerald-600 font-semibold hover:underline"
                          >
                            <CheckCircle2 className="w-3.5 h-3.5" />
                            Encaisser
                          </button>
                        )}
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>
          </Card>
        ))}
      </div>

      <Modal isOpen={Boolean(editTarget)} onClose={() => setEditTarget(null)} title={`Plan SaaS — ${editTarget?.etablissement_nom || ''}`}>
        <form onSubmit={handleSavePlan} className="space-y-3">
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold mb-1">Plan</label>
              <select value={planForm.plan} onChange={(e) => setPlanForm({ ...planForm, plan: e.target.value })} className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]">
                <option value="essai">Essai gratuit</option>
                <option value="standard">Standard (25 000 FCFA)</option>
                <option value="professionnel">Professionnel (50 000 FCFA)</option>
                <option value="etablissement">Établissement (95 000 FCFA)</option>
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Statut</label>
              <select value={planForm.statut} onChange={(e) => setPlanForm({ ...planForm, statut: e.target.value })} className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]">
                <option value="essai">Essai</option>
                <option value="actif">Actif</option>
                <option value="suspendu">Suspendu</option>
                <option value="expire">Expiré</option>
              </select>
            </div>
          </div>
          <div className="grid grid-cols-2 gap-3">
            <Input label="Limite élèves" type="number" value={planForm.limite_eleves} onChange={(e) => setPlanForm({ ...planForm, limite_eleves: e.target.value })} />
            <Input label="Montant mensuel (FCFA)" type="number" value={planForm.montant_mensuel_fcfa} onChange={(e) => setPlanForm({ ...planForm, montant_mensuel_fcfa: e.target.value })} />
          </div>
          <Input label="Date de fin / renouvellement" type="date" value={planForm.date_fin} onChange={(e) => setPlanForm({ ...planForm, date_fin: e.target.value })} />
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setEditTarget(null)}>Annuler</Button>
            <Button type="submit" isLoading={saving}>Enregistrer</Button>
          </div>
        </form>
      </Modal>

      <Modal isOpen={Boolean(factureTarget)} onClose={() => setFactureTarget(null)} title={`Émettre une facture — ${factureTarget?.etablissement_nom || ''}`}>
        <form onSubmit={handleCreateFacture} className="space-y-3">
          <Input label="Période *" required value={factureForm.periode_libelle} onChange={(e) => setFactureForm({ ...factureForm, periode_libelle: e.target.value })} />
          <div className="grid grid-cols-2 gap-3">
            <Input label="Montant (FCFA) *" type="number" required value={factureForm.montant_fcfa} onChange={(e) => setFactureForm({ ...factureForm, montant_fcfa: e.target.value })} />
            <Input label="Date d'échéance *" type="date" required value={factureForm.date_echeance} onChange={(e) => setFactureForm({ ...factureForm, date_echeance: e.target.value })} />
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setFactureTarget(null)}>Annuler</Button>
            <Button type="submit" isLoading={saving}>Émettre la facture</Button>
          </div>
        </form>
      </Modal>
    </div>
  );
};
