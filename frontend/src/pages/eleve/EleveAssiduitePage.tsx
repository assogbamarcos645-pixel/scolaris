import React from 'react';
import { useQuery } from '@tanstack/react-query';
import { eleveService } from '../../services/eleveService';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Spinner } from '../../components/ui/Spinner';
import { EmptyState } from '../../components/ui/EmptyState';
import { formatDate } from '../../utils/formatters';

export const EleveAssiduitePage: React.FC = () => {
  const { data: absences = [], isLoading } = useQuery({
    queryKey: ['eleve-absences'],
    queryFn: () => eleveService.getAbsences(),
  });

  if (isLoading) {
    return (
      <div className="flex justify-center py-24">
        <Spinner size="lg" label="Chargement de votre assiduité..." />
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div>
        <h2 className="font-display text-xl font-bold text-[#2329A8]">Mes Absences &amp; Retards</h2>
        <p className="text-xs text-[#5a607a] mt-1">
          Historique de votre présence en classe et statut de justification.
        </p>
      </div>

      {absences.length === 0 ? (
        <EmptyState
          title="Aucune absence enregistrée"
          description="Félicitations ! Aucune absence ni retard n'a été signalé sur votre dossier."
        />
      ) : (
        <Card>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead>
                <tr className="border-b border-[#ece3dd] text-[#5a607a] uppercase text-[11px]">
                  <th className="py-3 px-3">Date</th>
                  <th className="py-3 px-3">Type</th>
                  <th className="py-3 px-3">Statut</th>
                  <th className="py-3 px-3">Motif</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[#F2E7E1]">
                {absences.map((a) => (
                  <tr key={a.id} className="hover:bg-[#faf6f3]">
                    <td className="py-3 px-3 font-semibold text-[#181b2e]">
                      {a.date ? formatDate(a.date) : '—'}
                    </td>
                    <td className="py-3 px-3">
                      <Badge variant={a.type === 'retard' ? 'warning' : 'danger'}>
                        {a.type === 'retard'
                          ? `Retard (${a.duree_minutes || 0} min)`
                          : 'Absence'}
                      </Badge>
                    </td>
                    <td className="py-3 px-3">
                      <Badge variant={a.justifiee ? 'success' : 'neutral'}>
                        {a.justifiee ? 'Justifiée' : 'Non justifiée'}
                      </Badge>
                    </td>
                    <td className="py-3 px-3 text-[#5a607a]">{a.motif || '—'}</td>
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
