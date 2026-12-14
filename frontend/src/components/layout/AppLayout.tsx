import React, { useState, useEffect } from 'react';
import { Outlet, NavLink } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { ROLE_LABELS, ROLES_ENCADREMENT } from '../../types';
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
  ChevronRight,
  Award,
  WifiOff,
  ClipboardList,
} from 'lucide-react';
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

  // Menus dynamiques selon le rôle et les permissions RBAC
  const getNavItems = (): MenuItem[] => {
    if (!user) return [];

    if (user.role === 'admin') {
      return [
        { label: 'Tableau de bord', path: '/admin', icon: <LayoutDashboard className="w-5 h-5" /> },
        { label: 'Établissements', path: '/admin/etablissements', icon: <School className="w-5 h-5" /> },
        { label: 'Directeurs & Équipes', path: '/admin/utilisateurs', icon: <Shield className="w-5 h-5" /> },
      ];
    }

    if (ROLES_ENCADREMENT.includes(user.role)) {
      const items: MenuItem[] = [
        { label: 'Vue d\'ensemble', path: '/directeur', icon: <LayoutDashboard className="w-5 h-5" /> },
      ];
      if (hasPermission('eleves.gerer')) {
        items.push({ label: 'Élèves', path: '/directeur/eleves', icon: <Users className="w-5 h-5" /> });
      }
      if (hasPermission('inscriptions.gerer')) {
        items.push({ label: 'Inscriptions', path: '/directeur/inscriptions', icon: <ClipboardList className="w-5 h-5" /> });
      }
      if (hasPermission('classes.gerer', 'pedagogie.gerer')) {
        items.push({ label: 'Classes & Affectations', path: '/directeur/classes', icon: <School className="w-5 h-5" /> });
      }
      if (hasPermission('pedagogie.gerer')) {
        items.push({ label: 'Bulletins', path: '/directeur/bulletins', icon: <FileText className="w-5 h-5" /> });
      }
      if (hasPermission('vie_scolaire.gerer', 'discipline.gerer')) {
        items.push({ label: 'Vie scolaire & Discipline', path: '/directeur/assiduite', icon: <CalendarCheck className="w-5 h-5" /> });
      }
      if (hasPermission('finances.gerer')) {
        items.push({ label: 'Finances & Frais', path: '/directeur/finances', icon: <CreditCard className="w-5 h-5" /> });
      }
      if (hasPermission('personnel.gerer')) {
        items.push({ label: 'Équipe & Rôles', path: '/directeur/personnel', icon: <Shield className="w-5 h-5" /> });
      }
      if (hasPermission('parametres.gerer')) {
        items.push({ label: 'Paramètres & Alertes', path: '/directeur/notifications', icon: <Bell className="w-5 h-5" /> });
      }
      return items;
    }

    if (user.role === 'enseignant') {
      return [
        { label: 'Tableau de bord', path: '/enseignant', icon: <LayoutDashboard className="w-5 h-5" /> },
        { label: 'Mes Classes', path: '/enseignant/classes', icon: <School className="w-5 h-5" /> },
        { label: 'Évaluations', path: '/enseignant/evaluations', icon: <Award className="w-5 h-5" /> },
        { label: 'Saisie des Notes', path: '/enseignant/notes', icon: <GraduationCap className="w-5 h-5" /> },
        { label: 'Appel de Classe', path: '/enseignant/appel', icon: <CalendarCheck className="w-5 h-5" /> },
        { label: 'Examens Blancs', path: '/enseignant/examens-blancs', icon: <FileText className="w-5 h-5" /> },
      ];
    }

    if (user.role === 'parent') {
      return [
        { label: 'Mes Enfants', path: '/parent', icon: <LayoutDashboard className="w-5 h-5" /> },
        { label: 'Bulletins', path: '/parent/bulletins', icon: <FileText className="w-5 h-5" /> },
        { label: 'Absences & Retards', path: '/parent/assiduite', icon: <CalendarCheck className="w-5 h-5" /> },
        { label: 'Finances & Frais', path: '/parent/finances', icon: <CreditCard className="w-5 h-5" /> },
        { label: 'Notifications', path: '/parent/notifications', icon: <Bell className="w-5 h-5" /> },
      ];
    }

    return [];
  };

  const navItems = getNavItems();
  const displayName = user?.name || (user?.prenoms ? `${user.prenoms} ${user.nom || ''}`.trim() : user?.nom || user?.email || '');
  const roleLabel = user?.role_label || (user?.role ? ROLE_LABELS[user.role] : '');

  return (
    <div className="min-h-screen bg-slate-50 flex">
      {/* Overlay Mobile */}
      {sidebarOpen && (
        <div
          className="fixed inset-0 bg-slate-900/50 z-40 lg:hidden backdrop-blur-xs transition-opacity"
          onClick={() => setSidebarOpen(false)}
        />
      )}

      {/* Sidebar Responsive */}
      <aside
        className={cn(
          'fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200/90 flex flex-col transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static',
          sidebarOpen ? 'translate-x-0' : '-translate-x-full'
        )}
      >
        {/* Brand / Logo */}
        <div className="h-16 px-5 border-b border-slate-100 flex items-center justify-between">
          <div className="flex items-center gap-2.5">
            <div className="w-9 h-9 rounded-xl bg-primary-600 flex items-center justify-center text-white shadow-sm font-black text-lg">
              S
            </div>
            <div>
              <span className="font-bold text-base tracking-tight text-slate-900">Scolaris</span>
              <span className="block text-[10px] text-primary-700 font-medium uppercase tracking-wider -mt-1 truncate max-w-[140px]">
                {roleLabel}
              </span>
            </div>
          </div>
          <button
            onClick={() => setSidebarOpen(false)}
            className="lg:hidden p-1 rounded-md text-slate-400 hover:text-slate-600 hover:bg-slate-100"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Établissement / Année Badge */}
        {etablissement && (
          <div className="mx-4 mt-4 p-3 rounded-xl bg-slate-50 border border-slate-200/80">
            <div className="flex items-center gap-2 text-xs font-semibold text-slate-800 truncate">
              <School className="w-3.5 h-3.5 text-primary-600 flex-shrink-0" />
              <span className="truncate">{etablissement.nom}</span>
            </div>
            <div className="flex items-center gap-1.5 text-[11px] text-slate-500 mt-1">
              <Calendar className="w-3 h-3 text-slate-400" />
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
              end={item.path === '/admin' || item.path === '/directeur' || item.path === '/enseignant' || item.path === '/parent'}
              onClick={() => setSidebarOpen(false)}
              className={({ isActive }) =>
                cn(
                  'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors',
                  isActive
                    ? 'bg-primary-50 text-primary-700 font-semibold shadow-xs'
                    : 'text-slate-600 hover:bg-slate-100/70 hover:text-slate-900'
                )
              }
            >
              <span className="text-current">{item.icon}</span>
              <span className="flex-1">{item.label}</span>
              <ChevronRight className="w-3.5 h-3.5 opacity-40" />
            </NavLink>
          ))}
        </nav>

        {/* User Card & Logout Footer */}
        <div className="p-3 border-t border-slate-100 bg-slate-50/50">
          <div className="flex items-center gap-3 p-2 rounded-lg bg-white border border-slate-200/80 mb-2">
            <div className="w-8 h-8 rounded-full bg-primary-100 text-primary-800 flex items-center justify-center font-bold text-xs">
              {displayName ? displayName.charAt(0).toUpperCase() : <UserIcon className="w-4 h-4" />}
            </div>
            <div className="flex-1 min-w-0">
              <p className="text-xs font-semibold text-slate-800 truncate">{displayName}</p>
              <p className="text-[10px] text-slate-500 truncate">{roleLabel}</p>
            </div>
          </div>

          <NavLink
            to={
              user?.role === 'admin'
                ? '/admin/securite'
                : user?.role === 'enseignant'
                ? '/enseignant/securite'
                : user?.role === 'parent'
                ? '/parent/securite'
                : '/directeur/securite'
            }
            onClick={() => setSidebarOpen(false)}
            className="w-full flex items-center justify-center gap-2 px-3 py-2 mb-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 rounded-lg transition-colors"
          >
            <Shield className="w-3.5 h-3.5 text-primary-600" />
            Sécurité (2FA)
          </NavLink>

          <button
            onClick={() => logout()}
            className="w-full flex items-center justify-center gap-2 px-3 py-2 text-xs font-medium text-red-600 hover:bg-red-50 hover:text-red-700 rounded-lg transition-colors border border-transparent hover:border-red-100"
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
            className="bg-amber-600 text-white px-4 py-2 text-xs font-semibold flex items-center justify-center gap-2 shadow-sm"
          >
            <WifiOff className="w-4 h-4" />
            <span>Mode hors ligne dégradé : Vous n'êtes actuellement pas connecté à Internet. Les données affichées peuvent ne pas être à jour.</span>
          </div>
        )}

        {/* Top Navbar */}
        <header className="h-16 bg-white border-b border-slate-200/80 px-4 sm:px-6 flex items-center justify-between sticky top-0 z-30">
          <div className="flex items-center gap-3">
            <button
              onClick={() => setSidebarOpen(true)}
              className="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100 focus:outline-none"
              aria-label="Ouvrir le menu"
            >
              <Menu className="w-5 h-5" />
            </button>
            <h1 className="text-sm font-semibold text-slate-700 truncate hidden sm:block">
              {etablissement ? etablissement.nom : 'Plateforme Scolaris'}
            </h1>
          </div>

          <div className="flex items-center gap-3">
            <div className="text-right">
              <span className="text-xs font-semibold text-slate-800 block">{displayName}</span>
              <span className="text-[11px] text-slate-400 block">{user?.email}</span>
            </div>
          </div>
        </header>

        {/* Dynamic Page Content */}
        <main className="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
          <Outlet />
        </main>
      </div>
    </div>
  );
};
