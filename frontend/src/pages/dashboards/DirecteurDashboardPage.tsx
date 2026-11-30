import React from 'react';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { useAuth } from '../../context/AuthContext';
import { Users, GraduationCap, CalendarCheck, CreditCard } from 'lucide-react';

export const DirecteurDashboardPage: React.FC = () => {
  const { etablissement, anneeCourante } = useAuth();

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Tableau de bord Direction</h2>
          <p className="text-xs text-slate-500 mt-1">
            Indicateurs clés de gestion pour l'année {anneeCourante?.libelle || '2026-2027'} &bull; {etablissement?.nom}
          </p>
        </div>
        <Badge variant="success">Direction Générale</Badge>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <Card>
          <div className="flex items-center gap-3">
            <div className="p-3 bg-emerald-50 text-emerald-700 rounded-xl">
              <Users className="w-5 h-5" />
            </div>
            <div>
              <p className="text-xs text-slate-500 font-medium">Effectifs Actifs</p>
              <p className="text-xl font-bold text-slate-900 mt-0.5">Synthèse</p>
            </div>
          </div>
        </Card>

        <Card>
          <div className="flex items-center gap-3">
            <div className="p-3 bg-blue-50 text-blue-700 rounded-xl">
              <GraduationCap className="w-5 h-5" />
            </div>
            <div>
              <p className="text-xs text-slate-500 font-medium">Académique</p>
              <p className="text-xl font-bold text-slate-900 mt-0.5">Moyennes</p>
            </div>
          </div>
        </Card>

        <Card>
          <div className="flex items-center gap-3">
            <div className="p-3 bg-amber-50 text-amber-700 rounded-xl">
              <CalendarCheck className="w-5 h-5" />
            </div>
            <div>
              <p className="text-xs text-slate-500 font-medium">Discipline</p>
              <p className="text-xl font-bold text-slate-900 mt-0.5">Assiduité</p>
            </div>
          </div>
        </Card>

        <Card>
          <div className="flex items-center gap-3">
            <div className="p-3 bg-purple-50 text-purple-700 rounded-xl">
              <CreditCard className="w-5 h-5" />
            </div>
            <div>
              <p className="text-xs text-slate-500 font-medium">Finances FCFA</p>
              <p className="text-xl font-bold text-slate-900 mt-0.5">Recouvrement</p>
            </div>
          </div>
        </Card>
      </div>
    </div>
  );
};
