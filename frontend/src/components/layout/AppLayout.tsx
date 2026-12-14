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

  const getNavItems = (): MenuItem[] => {
    if (!user) return [];

    if (user.role === 'admin') {
      return [
        { label: 'Tableau de bord', path: '/admin', icon: <LayoutDashboard className="w-4 h-4" /> },
        { label: 'Établissements', path: '/admin/etablissements', icon: <School className="w-4 h-4" /> },
        { label: 'Directeurs & Équipes', path: '/admin/utilisateurs', icon: <Shield className="w-4 h-4" /> },
      ];
    }

    if (ROLES_ENCADREMENT.includes(user.role)) {
      const items: MenuItem[] = [
        { label: 'Vue d\'ensemble', path: '/directeur', icon: <LayoutDashboard className="w-4 h-4" /> },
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
        { label: 'Bulletins', path: '/parent/bulletins', icon: <FileText className="w-4 h-4" /> },
        { label: 'Absences & Retards', path: '/parent/assiduite', icon: <CalendarCheck className="w-4 h-4" /> },
        { label: 'Finances & Frais', path: '/parent/finances', icon: <CreditCard className="w-4 h-4" /> },
        { label: 'Notifications', path: '/parent/notifications', icon: <Bell className="w-4 h-4" /> },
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
      : '/directeur/securite';

  return (
    <div className="min-h-screen bg-[#f0f2f5] flex">
      {/* Overlay Mobile */}
      {sidebarOpen && (
        <div
          className="fixed inset-0 bg-[#12283f]/50 z-40 lg:hidden transition-opacity"
          onClick={() => setSidebarOpen(false)}
        />
      )}

      {/* Sidebar Institutionnelle Bleu Marine */}
      <aside
        className={cn(
          'fixed inset-y-0 left-0 z-50 w-64 bg-[#12283f] text-white flex flex-col transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static',
          sidebarOpen ? 'translate-x-0' : '-translate-x-full'
        )}
      >
        {/* Bande tricolore Bénin 4px */}
        <div className="benin-accent-bar flex-shrink-0">
          <span />
          <span />
          <span />
        </div>

        {/* Brand / Logo */}
        <div className="h-16 px-5 border-b border-white/10 flex items-center justify-between">
          <div className="flex items-center gap-2.5">
            <div className="w-9 h-9 rounded-[8px] bg-white/10 border border-[#c4a265]/40 flex items-center justify-center text-[#c4a265]">
              <GraduationCap className="w-5 h-5" />
            </div>
            <div>
              <span className="font-bold text-base tracking-tight text-white">Scolaris</span>
              <span className="block text-[10px] text-[#c4a265] font-medium uppercase tracking-wider -mt-0.5 truncate max-w-[140px]">
                {roleLabel}
              </span>
            </div>
          </div>
          <button
            onClick={() => setSidebarOpen(false)}
            className="lg:hidden p-1 rounded-md text-white/60 hover:text-white hover:bg-white/10"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Établissement / Année Badge */}
        {etablissement && (
          <div className="mx-3.5 mt-4 p-3 rounded-lg bg-white/[0.06] border border-white/10">
            <div className="flex items-center gap-2 text-xs font-semibold text-white truncate">
              <School className="w-3.5 h-3.5 text-[#c4a265] flex-shrink-0" />
              <span className="truncate">{etablissement.nom}</span>
            </div>
            <div className="flex items-center gap-1.5 text-[11px] text-white/65 mt-1">
              <Calendar className="w-3 h-3 text-white/50" />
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
                item.path === '/parent'
              }
              onClick={() => setSidebarOpen(false)}
              className={({ isActive }) =>
                cn(
                  'flex items-center gap-3 px-3 py-2.5 rounded-[8px] text-[13px] font-medium transition-colors duration-150',
                  isActive
                    ? 'bg-[#1b3a5c] text-white border-l-2 border-[#c4a265] font-semibold'
                    : 'text-white/75 hover:bg-white/[0.07] hover:text-white'
                )
              }
            >
              <span className="text-current opacity-90">{item.icon}</span>
              <span className="flex-1 truncate">{item.label}</span>
              <ChevronRight className="w-3.5 h-3.5 opacity-40" />
            </NavLink>
          ))}
        </nav>

        {/* User Card & Logout Footer */}
        <div className="p-3 border-t border-white/10 bg-[#0e2033]">
          <div className="flex items-center gap-3 p-2 rounded-lg bg-white/[0.06] border border-white/10 mb-2">
            <div className="w-8 h-8 rounded-full bg-[#c4a265]/20 text-[#c4a265] flex items-center justify-center font-bold text-xs">
              {displayName ? displayName.charAt(0).toUpperCase() : <UserIcon className="w-4 h-4" />}
            </div>
            <div className="flex-1 min-w-0">
              <p className="text-xs font-semibold text-white truncate">{displayName}</p>
              <p className="text-[10px] text-white/60 truncate">{roleLabel}</p>
            </div>
          </div>

          <NavLink
            to={securitePath}
            onClick={() => setSidebarOpen(false)}
            className="w-full flex items-center justify-center gap-2 px-3 py-2 mb-1.5 text-xs font-medium text-white/80 hover:bg-white/10 hover:text-white rounded-lg transition-colors"
          >
            <Shield className="w-3.5 h-3.5 text-[#c4a265]" />
            Sécurité (2FA)
          </NavLink>

          <button
            onClick={() => logout()}
            className="w-full flex items-center justify-center gap-2 px-3 py-2 text-xs font-medium text-rose-300 hover:bg-rose-500/15 hover:text-rose-200 rounded-lg transition-colors"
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
            className="bg-[#8f6305] text-white px-4 py-2 text-xs font-semibold flex items-center justify-center gap-2"
          >
            <WifiOff className="w-4 h-4" />
            <span>
              Mode hors ligne dégradé : Vous n&apos;êtes actuellement pas connecté à Internet. Les données affichées peuvent ne pas être à jour.
            </span>
          </div>
        )}

        {/* Top Navbar */}
        <header className="h-16 bg-white border-b border-[#e4e8ee] px-4 sm:px-6 flex items-center justify-between sticky top-0 z-30">
          <div className="flex items-center gap-3">
            <button
              onClick={() => setSidebarOpen(true)}
              className="lg:hidden p-2 rounded-lg text-[#1b3a5c] hover:bg-[#eef2f6] focus:outline-none"
              aria-label="Ouvrir le menu"
            >
              <Menu className="w-5 h-5" />
            </button>
            <h1 className="text-sm font-semibold text-[#1b3a5c] truncate hidden sm:block">
              {etablissement ? etablissement.nom : 'Plateforme Scolaris'}
            </h1>
          </div>

          <div className="flex items-center gap-3">
            <div className="text-right">
              <span className="text-xs font-semibold text-[#1f2937] block">{displayName}</span>
              <span className="text-[11px] text-[#5f6673] block">{user?.email}</span>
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
