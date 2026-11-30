import React from 'react';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { useAuth } from '../../context/AuthContext';
import { BookOpen, CheckSquare, Clock } from 'lucide-react';

export const EnseignantDashboardPage: React.FC = () => {
  const { user, etablissement } = useAuth();

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Espace Enseignant</h2>
          <p className="text-xs text-slate-500 mt-1">
            Bienvenue {user?.prenoms} {user?.nom} &bull; {etablissement?.nom}
          </p>
        </div>
        <Badge variant="info">Enseignant</Badge>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
        <Card title="Mes Classes">
          <div className="flex items-center gap-3 text-sm text-slate-700">
            <BookOpen className="w-5 h-5 text-primary-600" />
            <span>Consultation des classes et matières affectées</span>
          </div>
        </Card>

        <Card title="Saisie des Évaluations">
          <div className="flex items-center gap-3 text-sm text-slate-700">
            <CheckSquare className="w-5 h-5 text-emerald-600" />
            <span>Saisie, clôture et historique des notes</span>
          </div>
        </Card>

        <Card title="Appel & Présences">
          <div className="flex items-center gap-3 text-sm text-slate-700">
            <Clock className="w-5 h-5 text-amber-600" />
            <span>Registre d'absences et de retards</span>
          </div>
        </Card>
      </div>
    </div>
  );
};
