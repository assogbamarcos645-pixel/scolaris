import React from 'react';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { useAuth } from '../../context/AuthContext';
import { ShieldCheck, Server, Database } from 'lucide-react';

export const AdminDashboardPage: React.FC = () => {
  const { user } = useAuth();

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Panneau d'Administration</h2>
          <p className="text-xs text-slate-500 mt-1">
            Supervision globale de la plateforme multi-établissements Scolaris.
          </p>
        </div>
        <Badge variant="info">Espace Administrateur Système</Badge>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
        <Card title="État du Système">
          <div className="flex items-center gap-3 text-sm text-emerald-700 font-medium">
            <Server className="w-5 h-5 text-emerald-600" />
            <span>Serveur API opérationnel</span>
          </div>
        </Card>

        <Card title="Base de données">
          <div className="flex items-center gap-3 text-sm text-slate-700">
            <Database className="w-5 h-5 text-primary-600" />
            <span>PostgreSQL multi-tenant actif</span>
          </div>
        </Card>

        <Card title="Session">
          <div className="flex items-center gap-3 text-sm text-slate-700">
            <ShieldCheck className="w-5 h-5 text-blue-600" />
            <span>Connecté en tant que {user?.email}</span>
          </div>
        </Card>
      </div>
    </div>
  );
};
