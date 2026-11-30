import React, { useState, useEffect } from 'react';
import { useQuery } from '@tanstack/react-query';
import { parentService, ParentDashboardData, AbsenceItem } from '../../services/parentService';
import { EnfantSelector } from '../../components/parent/EnfantSelector';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Spinner } from '../../components/ui/Spinner';
import { ErrorState } from '../../components/ui/ErrorState';
import { EmptyState } from '../../components/ui/EmptyState';
import { CalendarCheck, Clock, CheckCircle2, AlertTriangle } from 'lucide-react';

export const ParentAssiduitePage: React.FC = () => {
  const { data: dashboardData, isLoading: isDashboardLoading } = useQuery<ParentDashboardData>({
    queryKey: ['dashboard-parent'],
    queryFn: () => parentService.getDashboard(),
  });

  const [selectedEnfantId, setSelectedEnfantId] = useState<number | null>(null);
  const enfants = dashboardData?.enfants || [];

  useEffect(() => {
    if (enfants.length > 0 && selectedEnfantId === null) {
      setSelectedEnfantId(enfants[0].eleve_id);
    }
  }, [enfants, selectedEnfantId]);

  const currentEnfant = enfants.find((e) => e.eleve_id === selectedEnfantId) || enfants[0];

  // Liste des absences de l'enfant
  const {
    data: absences = [],
    isLoading: isAbsencesLoading,
    isError,
    error,
    refetch,
  } = useQuery<AbsenceItem[]>({
    queryKey: ['absences-enfant', selectedEnfantId],
    queryFn: () => parentService.getAbsencesEleve(Number(selectedEnfantId)),
    enabled: Boolean(selectedEnfantId),
  });

  const totalAbsences = absences.filter((a) => a.type === 'absence').length;
  const totalRetards = absences.filter((a) => a.type === 'retard').length;
  const totalJustifiees = absences.filter((a) => a.justifiee).length;
  const totalInjustifiees = absences.filter((a) => !a.justifiee).length;

  if (isDashboardLoading) {
    return (
      <div className="flex justify-center items-center py-24">
        <Spinner size="lg" />
      </div>
    );
  }

  return (
    <div className="space-y-6">
      {/* En-tête */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Suivi de l'Assiduité</h2>
          <p className="text-xs text-slate-500 mt-1">
            Consultez les absences et retards de votre enfant avec le statut de justification.
          </p>
        </div>
      </div>

      {/* Sélecteur d'enfant */}
      <EnfantSelector
        enfants={enfants}
        selectedEnfantId={selectedEnfantId}
        onSelectEnfant={(id) => setSelectedEnfantId(id)}
      />

      {/* Cartes récapitulatives */}
      <div className="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm">
          <p className="text-xs text-slate-500 font-medium uppercase tracking-wider">Total Absences</p>
          <p className="text-2xl font-black text-slate-900 mt-1">{totalAbsences}</p>
        </div>

        <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm">
          <p className="text-xs text-slate-500 font-medium uppercase tracking-wider">Total Retards</p>
          <p className="text-2xl font-black text-slate-900 mt-1">{totalRetards}</p>
        </div>

        <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm">
          <p className="text-xs text-slate-500 font-medium uppercase tracking-wider">Justifiées</p>
          <p className="text-2xl font-black text-emerald-700 mt-1">{totalJustifiees}</p>
        </div>

        <div className="p-4 bg-white border border-slate-200/80 rounded-xl shadow-sm">
          <p className="text-xs text-slate-500 font-medium uppercase tracking-wider">Non Justifiées</p>
          <p className={`text-2xl font-black mt-1 ${totalInjustifiees > 0 ? 'text-rose-600' : 'text-slate-900'}`}>
            {totalInjustifiees}
          </p>
        </div>
      </div>

      {/* Liste détaillée */}
      {isAbsencesLoading ? (
        <div className="flex justify-center py-16">
          <Spinner size="lg" />
        </div>
      ) : isError ? (
        <ErrorState
          title="Erreur lors du chargement des absences"
          message={(error as any)?.message || 'Impossible de récupérer la liste.'}
          onRetry={() => refetch()}
        />
      ) : absences.length === 0 ? (
        <EmptyState
          title="Aucune absence enregistrée"
          description={`Félicitations, aucune absence ou retard n'a été signalé pour ${currentEnfant?.prenoms || 'cet enfant'}.`}
        />
      ) : (
        <div className="bg-white border border-slate-200/80 rounded-xl shadow-sm overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead className="bg-slate-50 border-b border-slate-200/80 text-slate-600 font-semibold uppercase tracking-wider">
                <tr>
                  <th className="px-4 py-3">Date</th>
                  <th className="px-4 py-3">Type</th>
                  <th className="px-4 py-3">Matière / Période</th>
                  <th className="px-4 py-3">Durée retard</th>
                  <th className="px-4 py-3">Motif constaté</th>
                  <th className="px-4 py-3 text-right">Statut Justification</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {absences.map((abs) => (
                  <tr key={abs.id} className="hover:bg-slate-50/70 transition-colors">
                    <td className="px-4 py-3 font-semibold text-slate-900">{abs.date}</td>
                    <td className="px-4 py-3">
                      <Badge variant={abs.type === 'absence' ? 'danger' : 'warning'}>
                        {abs.type === 'absence' ? 'Absence' : 'Retard'}
                      </Badge>
                    </td>
                    <td className="px-4 py-3 text-slate-600">
                      <div>{abs.matiere?.libelle || 'Cours général'}</div>
                      <span className="text-[11px] text-slate-400">{abs.periode?.libelle || '—'}</span>
                    </td>
                    <td className="px-4 py-3 font-mono text-slate-700">
                      {abs.duree_minutes ? `${abs.duree_minutes} min` : '—'}
                    </td>
                    <td className="px-4 py-3 text-slate-600 italic">
                      {abs.motif || 'Aucun motif renseigné'}
                    </td>
                    <td className="px-4 py-3 text-right">
                      {abs.justifiee ? (
                        <span className="inline-flex items-center gap-1 text-emerald-700 font-semibold bg-emerald-50 px-2.5 py-1 rounded-md border border-emerald-200">
                          <CheckCircle2 className="w-3.5 h-3.5" />
                          Justifiée
                        </span>
                      ) : (
                        <span className="inline-flex items-center gap-1 text-rose-600 font-semibold bg-rose-50 px-2.5 py-1 rounded-md border border-rose-200">
                          <AlertTriangle className="w-3.5 h-3.5" />
                          Non justifiée
                        </span>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </div>
  );
};
