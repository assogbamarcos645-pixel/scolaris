import React, { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { HeroBanner } from '../../components/dashboard/DashboardWidgets';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Input } from '../../components/ui/Input';
import { Spinner } from '../../components/ui/Spinner';
import { EmptyState } from '../../components/ui/EmptyState';
import { ShieldCheck, FileText, CreditCard, AlertTriangle } from 'lucide-react';

const ENTITE_OPTIONS = [
  { value: '', label: 'Toutes les opérations' },
  { value: 'note', label: 'Notes & Évaluations' },
  { value: 'paiement', label: 'Paiements & Annulations' },
  { value: 'sanction', label: 'Sanctions disciplinaires' },
  { value: 'emploi_du_temps', label: 'Verrouillages Emploi du temps' },
];

export const JournalAuditPage: React.FC = () => {
  const [entiteType, setEntiteType] = useState('');
  const [search, setSearch] = useState('');
  const [dateDebut, setDateDebut] = useState('');
  const [dateFin, setDateFin] = useState('');

  const { data, isLoading } = useQuery({
    queryKey: ['journal-audit', entiteType, search, dateDebut, dateFin],
    queryFn: async () => {
      const res = await api.get('/audit', {
        params: {
          ...(entiteType ? { entite_type: entiteType } : {}),
          ...(search.trim() ? { q: search.trim() } : {}),
          ...(dateDebut ? { date_debut: dateDebut } : {}),
          ...(dateFin ? { date_fin: dateFin } : {}),
        },
      });
      return res.data;
    },
  });

  const entries: any[] = data?.data || [];
  const stats = data?.stats || { total: 0, notes: 0, paiements: 0, discipline: 0 };

  const badgeForAction = (action: string) => {
    if (action.includes('annule') || action.includes('sanction')) return 'danger';
    if (action.includes('paiement')) return 'success';
    if (action.includes('note')) return 'info';
    return 'warning';
  };

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Traçabilité & Gouvernance"
        title="Journal d'audit de l'établissement"
        subtitle="Suivez avec précision qui a saisi ou modifié une note, enregistré ou annulé un paiement, prononcé une sanction ou verrouillé un emploi du temps."
      />

      <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <Card>
          <div className="flex items-center justify-between">
            <div>
              <p className="text-[11px] font-semibold uppercase text-[#5a607a] dark:text-[#9aa3c7]">Total tracé</p>
              <p className="font-display text-2xl font-bold text-[#181b2e] dark:text-white mt-1">{stats.total}</p>
            </div>
            <ShieldCheck className="w-7 h-7 text-[#2329A8] dark:text-[#8aa4ff]" />
          </div>
        </Card>
        <Card>
          <div className="flex items-center justify-between">
            <div>
              <p className="text-[11px] font-semibold uppercase text-[#5a607a] dark:text-[#9aa3c7]">Opérations notes</p>
              <p className="font-display text-2xl font-bold text-[#181b2e] dark:text-white mt-1">{stats.notes}</p>
            </div>
            <FileText className="w-7 h-7 text-[#355CF5]" />
          </div>
        </Card>
        <Card>
          <div className="flex items-center justify-between">
            <div>
              <p className="text-[11px] font-semibold uppercase text-[#5a607a] dark:text-[#9aa3c7]">Opérations paiements</p>
              <p className="font-display text-2xl font-bold text-[#181b2e] dark:text-white mt-1">{stats.paiements}</p>
            </div>
            <CreditCard className="w-7 h-7 text-emerald-600" />
          </div>
        </Card>
        <Card>
          <div className="flex items-center justify-between">
            <div>
              <p className="text-[11px] font-semibold uppercase text-[#5a607a] dark:text-[#9aa3c7]">Sanctions</p>
              <p className="font-display text-2xl font-bold text-[#181b2e] dark:text-white mt-1">{stats.discipline}</p>
            </div>
            <AlertTriangle className="w-7 h-7 text-[#FF6624]" />
          </div>
        </Card>
      </div>

      <Card>
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
          <div>
            <label className="block text-xs font-semibold text-[#4e546d] dark:text-[#c7d0f0] mb-1">
              Catégorie
            </label>
            <select
              value={entiteType}
              onChange={(e) => setEntiteType(e.target.value)}
              className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b] text-[#181b2e] dark:text-[#eef1fb]"
            >
              {ENTITE_OPTIONS.map((opt) => (
                <option key={opt.value} value={opt.value}>{opt.label}</option>
              ))}
            </select>
          </div>
          <Input
            label="Recherche (utilisateur, motif, reçu)"
            placeholder="Ex. paiement, note, nom..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
          <Input
            label="Du"
            type="date"
            value={dateDebut}
            onChange={(e) => setDateDebut(e.target.value)}
          />
          <Input
            label="Au"
            type="date"
            value={dateFin}
            onChange={(e) => setDateFin(e.target.value)}
          />
        </div>
      </Card>

      {isLoading ? (
        <div className="py-16 flex justify-center">
          <Spinner size="lg" label="Chargement du journal d'audit..." />
        </div>
      ) : entries.length === 0 ? (
        <EmptyState
          title="Aucune opération enregistrée"
          description="Les saisies de notes, paiements, annulations, sanctions et verrouillages d'emploi du temps apparaîtront automatiquement ici."
        />
      ) : (
        <Card title="Historique chronologique" subtitle={`${entries.length} événement(s) affiché(s)`}>
          <div className="overflow-x-auto -mx-4 sm:-mx-6 px-4 sm:px-6">
            <table className="w-full text-left border-collapse min-w-[780px]">
              <thead>
                <tr className="border-b border-[#e5d8d0] dark:border-[#252d5c] text-[11px] font-bold uppercase tracking-wider text-[#5a607a] dark:text-[#9aa3c7]">
                  <th className="py-2.5 px-3">Date &amp; heure</th>
                  <th className="py-2.5 px-3">Utilisateur</th>
                  <th className="py-2.5 px-3">Action</th>
                  <th className="py-2.5 px-3">Description</th>
                  <th className="py-2.5 px-3">IP</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[#e5d8d0]/70 dark:divide-[#252d5c]/70 text-xs">
                {entries.map((item) => (
                  <tr key={item.id} className="hover:bg-[#faf6f3]/60 dark:hover:bg-[#1a2147]/40">
                    <td className="py-2.5 px-3 whitespace-nowrap font-mono text-[11px] text-[#5a607a] dark:text-[#9aa3c7]">
                      {item.created_at}
                    </td>
                    <td className="py-2.5 px-3">
                      <div className="font-semibold text-[#181b2e] dark:text-white">{item.user_nom}</div>
                      {item.user_role && (
                        <div className="text-[10px] text-[#848aa3] uppercase">{item.user_role}</div>
                      )}
                    </td>
                    <td className="py-2.5 px-3 whitespace-nowrap">
                      <Badge variant={badgeForAction(item.action) as any} size="sm">
                        {item.action}
                      </Badge>
                    </td>
                    <td className="py-2.5 px-3 text-[#181b2e] dark:text-[#eef1fb]">
                      {item.resume}
                    </td>
                    <td className="py-2.5 px-3 font-mono text-[11px] text-[#848aa3]">
                      {item.ip_address || '—'}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Card>
      )}
    </div>
  );
};
