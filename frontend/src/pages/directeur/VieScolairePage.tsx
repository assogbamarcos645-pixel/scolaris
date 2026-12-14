import React, { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { directeurService } from '../../services/directeurService';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Select } from '../../components/ui/Select';
import { Input } from '../../components/ui/Input';
import { Spinner } from '../../components/ui/Spinner';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import { CheckCircle2, Trash2, CalendarCheck } from 'lucide-react';

export const VieScolairePage: React.FC = () => {
  const queryClient = useQueryClient();
  const { success, error: toastError } = useToast();

  const [selectedClasseId, setSelectedClasseId] = useState<string>('');
  const [selectedDate, setSelectedDate] = useState<string>(new Date().toISOString().slice(0, 10));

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

  const justifierMutation = useMutation({
    mutationFn: async (absenceId: number) => {
      await api.patch(`/absences/${absenceId}/justifier`, {
        motif: 'Justifié par la vie scolaire',
      });
    },
    onSuccess: () => {
      success('Absence justifiée avec succès.');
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
      <div>
        <h2 className="text-xl font-bold text-slate-900 tracking-tight">
          Vie Scolaire, Assiduité & Discipline
        </h2>
        <p className="text-xs text-slate-500 mt-1">
          Suivi des absences et retards par classe, justification et contrôle disciplinaire.
        </p>
      </div>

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
        <div className="bg-white border border-slate-200/80 rounded-xl shadow-sm overflow-x-auto">
          <table className="w-full text-left border-collapse">
            <thead>
              <tr className="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                <th className="py-3 px-4">Élève</th>
                <th className="py-3 px-4">Date</th>
                <th className="py-3 px-4">Type</th>
                <th className="py-3 px-4">Statut</th>
                <th className="py-3 px-4">Motif</th>
                <th className="py-3 px-4 text-right">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100 text-xs">
              {absences.map((a: any) => (
                <tr key={a.id} className="hover:bg-slate-50/60">
                  <td className="py-3 px-4 font-semibold text-slate-900">
                    {a.eleve ? `${a.eleve.nom} ${a.eleve.prenoms}` : `Élève #${a.eleve_id}`}
                  </td>
                  <td className="py-3 px-4 text-slate-600">{a.date}</td>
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
                  <td className="py-3 px-4 text-slate-600">{a.motif || '—'}</td>
                  <td className="py-3 px-4 text-right space-x-2">
                    {!a.justifiee && (
                      <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => justifierMutation.mutate(a.id)}
                      >
                        <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600" />
                        Justifier
                      </Button>
                    )}
                    <Button
                      variant="ghost"
                      size="sm"
                      onClick={() => supprimerMutation.mutate(a.id)}
                    >
                      <Trash2 className="w-3.5 h-3.5 text-rose-600" />
                      Supprimer
                    </Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      <div className="flex items-center gap-2 text-xs text-slate-500">
        <CalendarCheck className="w-4 h-4 text-primary-600" />
        <span>Toute justification met automatiquement à jour les indicateurs d'assiduité du tableau de bord.</span>
      </div>
    </div>
  );
};
