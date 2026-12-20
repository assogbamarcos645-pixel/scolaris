import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { Card } from '../ui/Card';
import { Badge } from '../ui/Badge';
import { CheckCircle2, Circle, ChevronRight, X } from 'lucide-react';

export const OnboardingWizard: React.FC = () => {
  const [dismissed, setDismissed] = useState(false);

  const { data } = useQuery({
    queryKey: ['onboarding-statut'],
    queryFn: async () => (await api.get('/onboarding/statut')).data,
  });

  if (dismissed || !data || data.terminee) {
    return null;
  }

  const etapes: any[] = data.etapes || [];

  return (
    <Card
      title="Assistant de configuration rapide (moins de 15 min)"
      subtitle={`Progression : ${data.progression_pct}% — Complétez ces étapes pour lancer votre établissement sur Scolaris.`}
      action={
        <button
          type="button"
          onClick={() => setDismissed(true)}
          className="text-[#848aa3] hover:text-[#181b2e] dark:hover:text-white"
          title="Masquer"
        >
          <X className="w-4 h-4" />
        </button>
      }
    >
      <div className="space-y-3">
        <div className="w-full h-2 rounded-full bg-[#e5d8d0] dark:bg-[#252d5c] overflow-hidden">
          <div className="h-full bg-[#2329A8] transition-all" style={{ width: `${data.progression_pct}%` }} />
        </div>
        <div className="grid grid-cols-1 md:grid-cols-5 gap-2">
          {etapes.map((e, i) => (
            <Link
              key={e.cle}
              to={e.lien}
              className={`p-2.5 rounded-xl border text-xs transition-colors flex flex-col justify-between gap-2 ${
                e.complete
                  ? 'bg-emerald-50/70 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800/40'
                  : 'bg-[#faf6f3] dark:bg-[#1a2147] border-[#e5d8d0] dark:border-[#252d5c] hover:border-[#2329A8]'
              }`}
            >
              <div className="flex items-center justify-between">
                <Badge variant={e.complete ? 'success' : 'neutral'} size="sm">Étape {i + 1}</Badge>
                {e.complete ? (
                  <CheckCircle2 className="w-4 h-4 text-emerald-600" />
                ) : (
                  <Circle className="w-4 h-4 text-[#848aa3]" />
                )}
              </div>
              <div className="font-semibold text-[#181b2e] dark:text-white leading-snug">{e.titre}</div>
              {!e.complete && (
                <span className="inline-flex items-center gap-0.5 text-[11px] font-semibold text-[#2329A8] dark:text-[#8aa4ff]">
                  Configurer <ChevronRight className="w-3 h-3" />
                </span>
              )}
            </Link>
          ))}
        </div>
      </div>
    </Card>
  );
};
