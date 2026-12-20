import React from 'react';
import { useQuery } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { Card } from '../ui/Card';
import { Badge } from '../ui/Badge';
import { TrendingUp } from 'lucide-react';

export const PrevisionsTresorerieCard: React.FC = () => {
  const { data } = useQuery({
    queryKey: ['finances-previsions-tresorerie'],
    queryFn: async () => (await api.get('/finances/previsions-tresorerie')).data,
  });

  if (!data) return null;

  const projections: any[] = data.projections || [];

  return (
    <Card
      title="Prévisions de trésorerie (30 / 60 / 90 jours)"
      subtitle={`Taux de recouvrement observé : ${data.taux_recouvrement_pct}% · Reste à recouvrer : ${Number(data.reste_a_recouvrer_fcfa || 0).toLocaleString('fr-FR')} FCFA`}
    >
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
        {projections.map((p) => (
          <div
            key={p.horizon}
            className="p-3.5 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] border border-[#e5d8d0] dark:border-[#252d5c] space-y-1.5"
          >
            <div className="flex items-center justify-between">
              <span className="text-xs font-bold text-[#2329A8] dark:text-[#8aa4ff] inline-flex items-center gap-1">
                <TrendingUp className="w-3.5 h-3.5" />
                Horizon {p.horizon}
              </span>
              <Badge variant="info" size="sm">Probable</Badge>
            </div>
            <div className="font-display text-lg font-extrabold text-[#181b2e] dark:text-white">
              {Number(p.montant_probable_fcfa || 0).toLocaleString('fr-FR')} FCFA
            </div>
            <div className="text-[11px] text-[#848aa3]">
              Théorique : {Number(p.montant_theorique_fcfa || 0).toLocaleString('fr-FR')} FCFA
            </div>
          </div>
        ))}
      </div>
    </Card>
  );
};
