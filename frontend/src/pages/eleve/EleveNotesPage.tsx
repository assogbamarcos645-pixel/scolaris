import React, { useMemo, useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { eleveService, EleveNoteItem } from '../../services/eleveService';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Spinner } from '../../components/ui/Spinner';
import { EmptyState } from '../../components/ui/EmptyState';
import { formatDate } from '../../utils/formatters';

export const EleveNotesPage: React.FC = () => {
  const [selectedMatiere, setSelectedMatiere] = useState<string>('toutes');

  const { data: notes = [], isLoading } = useQuery({
    queryKey: ['eleve-notes'],
    queryFn: () => eleveService.getNotes(),
  });

  const matieres = useMemo(
    () => Array.from(new Set(notes.map((n) => n.matiere))).sort(),
    [notes]
  );

  const filtered = useMemo(
    () =>
      selectedMatiere === 'toutes'
        ? notes
        : notes.filter((n) => n.matiere === selectedMatiere),
    [notes, selectedMatiere]
  );

  if (isLoading) {
    return (
      <div className="flex justify-center py-24">
        <Spinner size="lg" label="Chargement de vos notes..." />
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h2 className="font-display text-xl font-bold text-[#2329A8]">Mes Notes Publiées</h2>
          <p className="text-xs text-[#5a607a] mt-1">
            Toutes vos notes d&apos;interrogations et de devoirs publiées par vos enseignants.
          </p>
        </div>

        {matieres.length > 0 && (
          <select
            value={selectedMatiere}
            onChange={(e) => setSelectedMatiere(e.target.value)}
            className="px-3 py-2 text-xs bg-white border border-[#d6c8bf] rounded-lg focus:outline-none focus:border-[#2329A8]"
          >
            <option value="toutes">Toutes les matières ({notes.length})</option>
            {matieres.map((m) => (
              <option key={m} value={m}>
                {m}
              </option>
            ))}
          </select>
        )}
      </div>

      {filtered.length === 0 ? (
        <EmptyState
          title="Aucune note publiée"
          description="Vos notes apparaîtront ici dès que vos enseignants les publieront."
        />
      ) : (
        <Card>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead>
                <tr className="border-b border-[#ece3dd] text-[#5a607a] uppercase text-[11px]">
                  <th className="py-3 px-3">Matière</th>
                  <th className="py-3 px-3">Évaluation</th>
                  <th className="py-3 px-3">Type</th>
                  <th className="py-3 px-3">Période</th>
                  <th className="py-3 px-3">Note</th>
                  <th className="py-3 px-3">Date</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[#F2E7E1]">
                {filtered.map((n: EleveNoteItem) => (
                  <tr key={n.id} className="hover:bg-[#faf6f3]">
                    <td className="py-3 px-3 font-semibold text-[#181b2e]">{n.matiere}</td>
                    <td className="py-3 px-3 text-[#4e546d]">{n.evaluation_titre}</td>
                    <td className="py-3 px-3">
                      <Badge variant={n.evaluation_type === 'devoir' ? 'info' : 'neutral'}>
                        {n.evaluation_type === 'devoir' ? 'Devoir' : 'Interrogation'}
                      </Badge>
                    </td>
                    <td className="py-3 px-3 text-[#5a607a]">{n.periode}</td>
                    <td className="py-3 px-3">
                      {n.absent ? (
                        <Badge variant="warning">Absent</Badge>
                      ) : (
                        <span className="font-bold text-[#2329A8]">
                          {n.valeur !== null ? `${n.valeur.toFixed(2).replace('.', ',')} / ${n.bareme}` : '—'}
                        </span>
                      )}
                    </td>
                    <td className="py-3 px-3 text-[#5a607a]">
                      {n.date_evaluation ? formatDate(n.date_evaluation) : '—'}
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
