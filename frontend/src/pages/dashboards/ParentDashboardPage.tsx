import React from 'react';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { useAuth } from '../../context/AuthContext';
import { Users, FileText, CalendarX, Wallet } from 'lucide-react';

export const ParentDashboardPage: React.FC = () => {
  const { user, etablissement } = useAuth();

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Espace Parent</h2>
          <p className="text-xs text-slate-500 mt-1">
            Suivi de la scolarité de vos enfants &bull; {etablissement?.nom}
          </p>
        </div>
        <Badge variant="neutral">Famille / Tuteur</Badge>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <Card>
          <div className="flex items-center gap-3">
            <div className="p-3 bg-blue-50 text-blue-700 rounded-xl">
              <Users className="w-5 h-5" />
            </div>
            <div>
              <p className="text-xs text-slate-500 font-medium">Enfants</p>
              <p className="text-sm font-bold text-slate-900 mt-0.5">Dossiers scolaires</p>
            </div>
          </div>
        </Card>

        <Card>
          <div className="flex items-center gap-3">
            <div className="p-3 bg-emerald-50 text-emerald-700 rounded-xl">
              <FileText className="w-5 h-5" />
            </div>
            <div>
              <p className="text-xs text-slate-500 font-medium">Bulletins</p>
              <p className="text-sm font-bold text-slate-900 mt-0.5">Dernières notes</p>
            </div>
          </div>
        </Card>

        <Card>
          <div className="flex items-center gap-3">
            <div className="p-3 bg-amber-50 text-amber-700 rounded-xl">
              <CalendarX className="w-5 h-5" />
            </div>
            <div>
              <p className="text-xs text-slate-500 font-medium">Assiduité</p>
              <p className="text-sm font-bold text-slate-900 mt-0.5">Absences & Retards</p>
            </div>
          </div>
        </Card>

        <Card>
          <div className="flex items-center gap-3">
            <div className="p-3 bg-purple-50 text-purple-700 rounded-xl">
              <Wallet className="w-5 h-5" />
            </div>
            <div>
              <p className="text-xs text-slate-500 font-medium">Frais Scolaires</p>
              <p className="text-sm font-bold text-slate-900 mt-0.5">Situation financière</p>
            </div>
          </div>
        </Card>
      </div>
    </div>
  );
};
