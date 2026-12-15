import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { HeroBanner, FuturisticKpiTile, PriorityActionBar } from '../../components/dashboard/DashboardWidgets';
import { useAuth } from '../../context/AuthContext';
import { adminService } from '../../services/adminService';
import {
  ShieldCheck,
  Server,
  Database,
  Building2,
  Users,
  ArrowRight,
  Lock,
  LayoutDashboard,
} from 'lucide-react';

export const AdminDashboardPage: React.FC = () => {
  const { user } = useAuth();
  const [totalEtablissements, setTotalEtablissements] = useState<number | string>('—');
  const [totalPersonnel, setTotalPersonnel] = useState<number | string>('—');

  useEffect(() => {
    let mounted = true;
    adminService
      .getEtablissements(1)
      .then((res) => {
        if (!mounted) return;
        const count = res?.total ?? res?.meta?.total ?? (Array.isArray(res?.data) ? res.data.length : 0);
        setTotalEtablissements(count);
      })
      .catch(() => {});

    adminService
      .getPersonnel({ page: 1 })
      .then((res) => {
        if (!mounted) return;
        const count = res?.total ?? res?.meta?.total ?? (Array.isArray(res?.data) ? res.data.length : 0);
        setTotalPersonnel(count);
      })
      .catch(() => {});

    return () => {
      mounted = false;
    };
  }, []);

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Espace Administrateur Système"
        title="Panneau d'Administration"
        subtitle="Supervision globale de la plateforme multi-établissements Scolaris, sécurité 2FA et gestion des collèges et lycées."
        meta={user?.email ? `Session active : ${user.email}` : undefined}
        actions={
          <>
            <Link to="/admin/etablissements">
              <Button
                variant="primary"
                size="sm"
                className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
              >
                <Building2 className="w-3.5 h-3.5" />
                Gérer les établissements
              </Button>
            </Link>
            <Link to="/admin/utilisateurs">
              <Button variant="outline" size="sm">
                <Users className="w-3.5 h-3.5" />
                Personnel & Rôles
              </Button>
            </Link>
          </>
        }
      />

      {/* Accès rapides prioritaires */}
      <PriorityActionBar
        title="Raccourcis d'administration"
        items={[
          {
            id: 'etabs',
            label: 'Gérer les collèges & lycées',
            detail: 'Création, logos officiels et paramètres',
            count: totalEtablissements,
            tone: 'info',
            to: '/admin/etablissements',
          },
          {
            id: 'users',
            label: 'Directeurs & équipes',
            detail: 'Attribuer les rôles et permissions RBAC',
            count: totalPersonnel,
            tone: 'success',
            to: '/admin/utilisateurs',
          },
          {
            id: 'secu',
            label: 'Sécurité & Double Facteur',
            detail: 'Configuration 2FA TOTP de votre session',
            tone: 'warning',
            to: '/admin/securite',
          },
        ]}
      />

      {/* Grille Bento KPI Admin */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <FuturisticKpiTile
          label="Établissements"
          value={totalEtablissements}
          icon={<Building2 className="w-5 h-5" />}
          accent="blue"
          subtext="Collèges & Lycées actifs"
          action={<Badge variant="info" size="sm">Multi-tenant</Badge>}
        />

        <FuturisticKpiTile
          label="Équipes & Comptes"
          value={totalPersonnel}
          icon={<Users className="w-5 h-5" />}
          accent="indigo"
          subtext="Encadrement & personnel"
          action={<Badge variant="neutral" size="sm">RBAC</Badge>}
        />

        <FuturisticKpiTile
          label="État du Système"
          value="Opérationnel"
          icon={<Server className="w-5 h-5" />}
          accent="emerald"
          progress={100}
          subtext="Serveur API Nginx + PHP-FPM"
        />

        <FuturisticKpiTile
          label="Base de données"
          value="PostgreSQL"
          icon={<Database className="w-5 h-5" />}
          accent="gold"
          progress={100}
          subtext="PostgreSQL multi-tenant actif"
        />
      </div>

      {/* Cartes d'accès rapide */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
        <Card
          title="Établissements & Insignes"
          subtitle="Créer un collège/lycée, configurer son logo officiel et ses coordonnées."
        >
          <div className="flex items-center justify-between pt-2">
            <Badge variant="info">Multi-établissements</Badge>
            <Link
              to="/admin/etablissements"
              className="inline-flex items-center gap-1 text-xs font-semibold text-[#355CF5] hover:text-[#2329A8]"
            >
              Ouvrir
              <ArrowRight className="w-3.5 h-3.5" />
            </Link>
          </div>
        </Card>

        <Card
          title="Supervision Direction"
          subtitle="Consulter les KPIs décisionnels, finances FCFA, bulletins et exports."
        >
          <div className="flex items-center justify-between pt-2">
            <Badge variant="warning">Pilotage</Badge>
            <Link
              to="/directeur"
              className="inline-flex items-center gap-1 text-xs font-semibold text-[#355CF5] hover:text-[#2329A8]"
            >
              Tableau Directeur
              <LayoutDashboard className="w-3.5 h-3.5" />
            </Link>
          </div>
        </Card>

        <Card
          title="Sécurité & Double Facteur"
          subtitle="Activer la 2FA TOTP, gérer les codes de secours et réinitialiser les accès."
        >
          <div className="flex items-center justify-between pt-2">
            <span className="inline-flex items-center gap-1.5 text-xs font-medium text-[#2329A8]">
              <ShieldCheck className="w-4 h-4 text-[#EE9B29]" />
              Protection 2FA active
            </span>
            <Link
              to="/admin/securite"
              className="inline-flex items-center gap-1 text-xs font-semibold text-[#355CF5] hover:text-[#2329A8]"
            >
              Configurer
              <Lock className="w-3.5 h-3.5" />
            </Link>
          </div>
        </Card>
      </div>
    </div>
  );
};
