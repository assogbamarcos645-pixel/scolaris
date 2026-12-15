import React, { useState, useEffect } from 'react';
import { Outlet, NavLink } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { ROLE_LABELS, ROLES_ENCADREMENT } from '../../types';
import { ScolarisLogo } from '../ui/ScolarisLogo';
import { ThemeLangControls } from '../ui/ThemeLangControls';
import {
  LayoutDashboard,
  Users,
  GraduationCap,
  CalendarCheck,
  CreditCard,
  FileText,
  Bell,
  LogOut,
  Menu,
  X,
  School,
  Calendar,
  User as UserIcon,
  Shield,
  Award,
  WifiOff,
  ClipboardList,
  Bot,
} from 'lucide-react';
import { ScolaBotDrawer } from '../scolabot/ScolaBotDrawer';
import { cn } from '../../utils/cn';

interface MenuItem {
  label: string;
  path: string;
  icon: React.ReactNode;
}

export const AppLayout: React.FC = () => {
  const { user, logout, etablissement, anneeCourante, hasPermission } = useAuth();
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [isOnline, setIsOnline] = useState(navigator.onLine);

  useEffect(() => {
    const handleOnline = () => setIsOnline(true);
    const handleOffline = () => setIsOnline(false);

    window.addEventListener('online', handleOnline);
    window.addEventListener('offline', handleOffline);

    return () => {
      window.removeEventListener('online', handleOnline);
      window.removeEventListener('offline', handleOffline);
    };
  }, []);

  const getNavItems = (): MenuItem[] => {
    if (!user) return [];

    if (user.role === 'admin') {
      return [
        { label: 'Tableau de bord', path: '/admin', icon: <LayoutDashboard className="w-4 h-4" /> },
        { label: 'ScolaBot', path: '/admin/scolabot', icon: <Bot className="w-4 h-4" /> },
        { label: 'Établissements', path: '/admin/etablissements', icon: <School className="w-4 h-4" /> },
        { label: 'Directeurs & Équipes', path: '/admin/utilisateurs', icon: <Shield className="w-4 h-4" /> },
      ];
    }

    if (ROLES_ENCADREMENT.includes(user.role)) {
      const items: MenuItem[] = [
        { label: 'Vue d\'ensemble', path: '/directeur', icon: <LayoutDashboard className="w-4 h-4" /> },
        { label: 'ScolaBot', path: '/directeur/scolabot', icon: <Bot className="w-4 h-4" /> },
      ];
      if (hasPermission('eleves.gerer')) {
        items.push({ label: 'Élèves', path: '/directeur/eleves', icon: <Users className="w-4 h-4" /> });
      }
      if (hasPermission('inscriptions.gerer')) {
        items.push({ label: 'Inscriptions', path: '/directeur/inscriptions', icon: <ClipboardList className="w-4 h-4" /> });
      }
      if (hasPermission('classes.gerer', 'pedagogie.gerer')) {
        items.push({ label: 'Classes & Affectations', path: '/directeur/classes', icon: <School className="w-4 h-4" /> });
      }
      if (hasPermission('pedagogie.gerer')) {
        items.push({ label: 'Bulletins', path: '/directeur/bulletins', icon: <FileText className="w-4 h-4" /> });
      }
      if (hasPermission('vie_scolaire.gerer', 'discipline.gerer')) {
        items.push({ label: 'Vie scolaire & Discipline', path: '/directeur/assiduite', icon: <CalendarCheck className="w-4 h-4" /> });
      }
      if (hasPermission('finances.gerer')) {
        items.push({ label: 'Finances & Frais', path: '/directeur/finances', icon: <CreditCard className="w-4 h-4" /> });
      }
      if (hasPermission('personnel.gerer')) {
        items.push({ label: 'Équipe & Rôles', path: '/directeur/personnel', icon: <Shield className="w-4 h-4" /> });
      }
      if (hasPermission('parametres.gerer')) {
        items.push({ label: 'Paramètres & Alertes', path: '/directeur/notifications', icon: <Bell className="w-4 h-4" /> });
      }
      return items;
    }

    if (user.role === 'enseignant') {
      return [
        { label: 'Tableau de bord', path: '/enseignant', icon: <LayoutDashboard className="w-4 h-4" /> },
        { label: 'ScolaBot', path: '/enseignant/scolabot', icon: <Bot className="w-4 h-4" /> },
        { label: 'Mes Classes', path: '/enseignant/classes', icon: <School className="w-4 h-4" /> },
        { label: 'Évaluations', path: '/enseignant/evaluations', icon: <Award className="w-4 h-4" /> },
        { label: 'Saisie des Notes', path: '/enseignant/notes', icon: <GraduationCap className="w-4 h-4" /> },
        { label: 'Appel de Classe', path: '/enseignant/appel', icon: <CalendarCheck className="w-4 h-4" /> },
        { label: 'Examens Blancs', path: '/enseignant/examens-blancs', icon: <FileText className="w-4 h-4" /> },
      ];
    }

    if (user.role === 'parent') {
      return [
        { label: 'Mes Enfants', path: '/parent', icon: <LayoutDashboard className="w-4 h-4" /> },
        { label: 'ScolaBot', path: '/parent/scolabot', icon: <Bot className="w-4 h-4" /> },
        { label: 'Bulletins', path: '/parent/bulletins', icon: <FileText className="w-4 h-4" /> },
        { label: 'Absences & Retards', path: '/parent/assiduite', icon: <CalendarCheck className="w-4 h-4" /> },
        { label: 'Finances & Frais', path: '/parent/finances', icon: <CreditCard className="w-4 h-4" /> },
        { label: 'Notifications', path: '/parent/notifications', icon: <Bell className="w-4 h-4" /> },
      ];
    }

    if (user.role === 'eleve') {
      return [
        { label: 'Mon espace', path: '/eleve', icon: <LayoutDashboard className="w-4 h-4" /> },
        { label: 'ScolaBot', path: '/eleve/scolabot', icon: <Bot className="w-4 h-4" /> },
        { label: 'Mes Notes', path: '/eleve/notes', icon: <GraduationCap className="w-4 h-4" /> },
        { label: 'Mes Bulletins', path: '/eleve/bulletins', icon: <FileText className="w-4 h-4" /> },
        { label: 'Mes Absences', path: '/eleve/assiduite', icon: <CalendarCheck className="w-4 h-4" /> },
        { label: 'Mon Profil', path: '/eleve/profil', icon: <UserIcon className="w-4 h-4" /> },
      ];
    }

    return [];
  };

  const navItems = getNavItems();
  const displayName =
    user?.name || (user?.prenoms ? `${user.prenoms} ${user.nom || ''}`.trim() : user?.nom || user?.email || '');
  const roleLabel = user?.role_label || (user?.role ? ROLE_LABELS[user.role] : '');
  const securitePath =
    user?.role === 'admin'
      ? '/admin/securite'
      : user?.role === 'enseignant'
      ? '/enseignant/securite'
      : user?.role === 'parent'
      ? '/parent/securite'
      : user?.role === 'eleve'
      ? '/eleve/securite'
      : '/directeur/securite';
  const scolabotPath =
    user?.role === 'admin'
      ? '/admin/scolabot'
      : user?.role === 'enseignant'
      ? '/enseignant/scolabot'
      : user?.role === 'parent'
      ? '/parent/scolabot'
      : user?.role === 'eleve'
      ? '/eleve/scolabot'
      : '/directeur/scolabot';

  return (
    <div className="min-h-screen bg-[#faf6f3] flex">
      {/* Overlay Mobile */}
      {sidebarOpen && (
        <div
          className="fixed inset-0 bg-[#151966]/45 z-40 lg:hidden transition-opacity"
          onClick={() => setSidebarOpen(false)}
        />
      )}

      {/* Sidebar Claire & Lumineuse Scolaris */}
      <aside
        className={cn(
          'fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-[#e5d8d0] flex flex-col transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static',
          sidebarOpen ? 'translate-x-0' : '-translate-x-full'
        )}
      >
        {/* Brand / Logo */}
        <div className="h-16 px-5 border-b border-[#F2E7E1] flex items-center justify-between">
          <div className="flex items-center gap-2.5">
            <ScolarisLogo size="sm" theme="light" />
            <div>
              <span className="font-display font-extrabold text-base tracking-tight text-[#2329A8] block">
                Scolaris
              </span>
              <span className="block text-[10px] text-[#FF6624] font-semibold uppercase tracking-wider -mt-0.5 truncate max-w-[140px]">
                {roleLabel}
              </span>
            </div>
          </div>
          <button
            onClick={() => setSidebarOpen(false)}
            className="lg:hidden p-1 rounded-md text-[#5a607a] hover:text-[#2329A8] hover:bg-[#eef2ff]"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Établissement / Année Badge */}
        {etablissement && (
          <div className="mx-3.5 mt-4 p-3 rounded-[10px] bg-[#F2E7E1]/80 border border-[#e5d4cb]">
            <div className="flex items-center gap-2 text-xs font-semibold text-[#2329A8] truncate">
              <School className="w-3.5 h-3.5 text-[#355CF5] flex-shrink-0" />
              <span className="truncate">{etablissement.nom}</span>
            </div>
            <div className="flex items-center gap-1.5 text-[11px] text-[#5a607a] mt-1">
              <Calendar className="w-3 h-3 text-[#EE9B29]" />
              <span>Année : {anneeCourante?.libelle || '2026-2027'}</span>
            </div>
          </div>
        )}

        {/* Navigation Items */}
        <nav className="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
          {navItems.map((item) => (
            <NavLink
              key={item.path}
              to={item.path}
              end={
                item.path === '/admin' ||
                item.path === '/directeur' ||
                item.path === '/enseignant' ||
                item.path === '/parent' ||
                item.path === '/eleve'
              }
              onClick={() => setSidebarOpen(false)}
              className={({ isActive }) =>
                cn(
                  'flex items-center gap-3 px-3 py-2.5 rounded-[10px] text-[13px] font-medium transition-colors duration-150',
                  isActive
                    ? 'bg-[#eef2ff] text-[#2329A8] font-semibold border border-[#c7d2fe]'
                    : 'text-[#4e546d] hover:bg-[#faf6f3] hover:text-[#2329A8] border border-transparent'
                )
              }
            >
              {({ isActive }) => (
                <>
                  <span className={isActive ? 'text-[#355CF5]' : 'text-[#848aa3]'}>{item.icon}</span>
                  <span className="flex-1 truncate">{item.label}</span>
                  {isActive && <span className="w-1.5 h-1.5 rounded-full bg-[#FF6624]" />}
                </>
              )}
            </NavLink>
          ))}
        </nav>

        {/* User Card & Footer */}
        <div className="p-3 border-t border-[#F2E7E1] bg-[#faf6f3]/70">
          <div className="flex items-center gap-3 p-2.5 rounded-[10px] bg-white border border-[#e5d8d0] mb-2">
            <div className="w-8 h-8 rounded-full bg-[#2329A8] text-[#EE9B29] flex items-center justify-center font-bold text-xs">
              {displayName ? displayName.charAt(0).toUpperCase() : <UserIcon className="w-4 h-4" />}
            </div>
            <div className="flex-1 min-w-0">
              <p className="text-xs font-semibold text-[#181b2e] truncate">{displayName}</p>
              <p className="text-[10px] text-[#5a607a] truncate">{roleLabel}</p>
            </div>
          </div>

          <NavLink
            to={securitePath}
            onClick={() => setSidebarOpen(false)}
            className="w-full flex items-center justify-center gap-2 px-3 py-2 mb-1.5 text-xs font-medium text-[#2329A8] hover:bg-[#eef2ff] rounded-[8px] transition-colors"
          >
            <Shield className="w-3.5 h-3.5 text-[#EE9B29]" />
            Sécurité (2FA)
          </NavLink>

          <button
            onClick={() => logout()}
            className="w-full flex items-center justify-center gap-2 px-3 py-2 text-xs font-medium text-[#FF6624] hover:bg-[#fff1eb] rounded-[8px] transition-colors"
          >
            <LogOut className="w-3.5 h-3.5" />
            Déconnexion
          </button>
        </div>
      </aside>

      {/* Main Content Area */}
      <div className="flex-1 flex flex-col min-w-0 overflow-hidden">
        {/* Alerte mode hors ligne dégradé */}
        {!isOnline && (
          <div
            role="alert"
            className="bg-[#FF6624] text-white px-4 py-2 text-xs font-semibold flex items-center justify-center gap-2"
          >
            <WifiOff className="w-4 h-4" />
            <span>
              Mode hors ligne dégradé : Vous n&apos;êtes actuellement pas connecté à Internet. Les données affichées peuvent ne pas être à jour.
            </span>
          </div>
        )}

        {/* Top Navbar */}
        <header className="h-16 bg-white border-b border-[#e5d8d0] px-4 sm:px-6 flex items-center justify-between sticky top-0 z-30">
          <div className="flex items-center gap-3">
            <button
              onClick={() => setSidebarOpen(true)}
              className="lg:hidden p-2 rounded-lg text-[#2329A8] hover:bg-[#eef2ff] focus:outline-none"
              aria-label="Ouvrir le menu"
            >
              <Menu className="w-5 h-5" />
            </button>
            <h1 className="font-display text-sm font-bold text-[#2329A8] truncate hidden sm:block">
              {etablissement ? etablissement.nom : 'Plateforme Scolaris'}
            </h1>
            {anneeCourante?.libelle && (
              <span className="hidden md:inline-flex items-center px-2.5 py-0.5 rounded-[6px] text-[11px] font-medium bg-[#F2E7E1] text-[#2329A8] border border-[#e5d4cb]">
                {anneeCourante.libelle}
              </span>
            )}
          </div>

          <div className="flex items-center gap-3">
            <ThemeLangControls />
            <div className="text-right hidden sm:block">
              <span className="text-xs font-semibold text-[#181b2e] block">{displayName}</span>
              <span className="text-[11px] text-[#5a607a] block">{user?.email}</span>
            </div>
          </div>
        </header>

        {/* Dynamic Page Content */}
        <main className="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
          <Outlet />
        </main>
      </div>

      {/* Bouton flottant et tiroir rapide ScolaBot */}
      <ScolaBotDrawer fullPagePath={scolabotPath} />
    </div>
  );
};
