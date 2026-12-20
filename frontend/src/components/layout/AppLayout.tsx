import React, { useState, useEffect, useMemo } from 'react';
import { Outlet, NavLink, useNavigate, useLocation } from 'react-router-dom';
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
  Search,
  ChevronRight,
  Briefcase,
  Wallet,
  Megaphone,
  UserPlus,
  HeartPulse,
  Bus,
} from 'lucide-react';
import { ScolaBotDrawer } from '../scolabot/ScolaBotDrawer';
import { cn } from '../../utils/cn';
import { api } from '../../lib/api';

interface MenuItem {
  label: string;
  path: string;
  icon: React.ReactNode;
  keywords?: string;
}

export const AppLayout: React.FC = () => {
  const { user, logout, etablissement, anneeCourante, hasPermission } = useAuth();
  const navigate = useNavigate();
  const location = useLocation();
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [isOnline, setIsOnline] = useState(navigator.onLine);
  const [commandOpen, setCommandOpen] = useState(false);
  const [commandQuery, setCommandQuery] = useState('');
  const [globalResults, setGlobalResults] = useState<{
    eleves: any[];
    parents: any[];
    paiements: any[];
    classes: any[];
  } | null>(null);

  useEffect(() => {
    const q = commandQuery.trim();
    if (!commandOpen || q.length < 2 || !user || !ROLES_ENCADREMENT.includes(user.role)) {
      setGlobalResults(null);
      return;
    }
    const timer = window.setTimeout(() => {
      api
        .get('/recherche-globale', { params: { q } })
        .then((res) => setGlobalResults(res.data))
        .catch(() => setGlobalResults(null));
    }, 220);
    return () => window.clearTimeout(timer);
  }, [commandQuery, commandOpen, user]);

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

  // Raccourci clavier Ctrl+K / Cmd+K pour la recherche rapide
  useEffect(() => {
    const onKeyDown = (e: KeyboardEvent) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        setCommandOpen((open) => !open);
        setCommandQuery('');
      } else if (e.key === 'Escape') {
        setCommandOpen(false);
      }
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, []);

  const navItems: MenuItem[] = useMemo(() => {
    if (!user) return [];

    if (user.role === 'admin') {
      return [
        { label: 'Tableau de bord', path: '/admin', icon: <LayoutDashboard className="w-4 h-4" />, keywords: 'kpi accueil synthese' },
        { label: 'ScolaBot', path: '/admin/scolabot', icon: <Bot className="w-4 h-4" />, keywords: 'ia assistant chatbot' },
        { label: 'Établissements', path: '/admin/etablissements', icon: <School className="w-4 h-4" />, keywords: 'ecoles colleges lycees' },
        { label: 'Abonnements SaaS', path: '/admin/abonnements', icon: <CreditCard className="w-4 h-4" />, keywords: 'plans facturation mrr essai' },
        { label: 'Journal d\'audit', path: '/admin/audit', icon: <Shield className="w-4 h-4" />, keywords: 'tracabilite historique' },
        { label: 'Directeurs & Équipes', path: '/admin/utilisateurs', icon: <Shield className="w-4 h-4" />, keywords: 'comptes roles acces' },
      ];
    }

    if (ROLES_ENCADREMENT.includes(user.role)) {
      const items: MenuItem[] = [
        { label: "Vue d'ensemble", path: '/directeur', icon: <LayoutDashboard className="w-4 h-4" />, keywords: 'dashboard kpi accueil' },
        { label: 'ScolaBot', path: '/directeur/scolabot', icon: <Bot className="w-4 h-4" />, keywords: 'ia assistant' },
      ];
      if (hasPermission('eleves.gerer')) {
        items.push({ label: 'Élèves', path: '/directeur/eleves', icon: <Users className="w-4 h-4" />, keywords: 'apprenants matricule fiche' });
        items.push({ label: 'Pré-inscriptions', path: '/directeur/pre-inscriptions', icon: <UserPlus className="w-4 h-4" />, keywords: 'admissions en ligne dossier' });
      }
      if (hasPermission('inscriptions.gerer')) {
        items.push({ label: 'Inscriptions', path: '/directeur/inscriptions', icon: <ClipboardList className="w-4 h-4" />, keywords: 'reinscription classe' });
      }
      if (hasPermission('classes.gerer', 'pedagogie.gerer')) {
        items.push({ label: 'Classes & Affectations', path: '/directeur/classes', icon: <School className="w-4 h-4" />, keywords: 'matieres enseignants prof' });
        items.push({ label: 'Emploi du temps & Devoirs', path: '/directeur/emploi-du-temps', icon: <Calendar className="w-4 h-4" />, keywords: 'planning cours cahier texte' });
      }
      if (hasPermission('pedagogie.gerer')) {
        items.push({ label: 'Bulletins', path: '/directeur/bulletins', icon: <FileText className="w-4 h-4" />, keywords: 'notes moyennes pdf' });
        items.push({ label: 'Conseil de Classe', path: '/directeur/conseil-classe', icon: <Award className="w-4 h-4" />, keywords: 'deliberations mentions felicitations' });
        items.push({ label: 'Suivi, Décrochage & Orientation', path: '/directeur/suivi-pedagogique', icon: <GraduationCap className="w-4 h-4" />, keywords: 'decrochage progression orientation livret transfert' });
        items.push({ label: 'QCM en ligne', path: '/directeur/qcm', icon: <ClipboardList className="w-4 h-4" />, keywords: 'quiz devoirs auto correction' });
        items.push({ label: 'Examens & Inspection', path: '/directeur/examens', icon: <GraduationCap className="w-4 h-4" />, keywords: 'bepc bac stats rapport ddestfp' });
      }
      if (hasPermission('vie_scolaire.gerer', 'discipline.gerer')) {
        items.push({ label: 'Vie scolaire & Discipline', path: '/directeur/assiduite', icon: <CalendarCheck className="w-4 h-4" />, keywords: 'absences retards faits sanctions' });
        items.push({ label: 'QR Code, Agenda, RDV & Matériel', path: '/directeur/vie-terrain', icon: <Calendar className="w-4 h-4" />, keywords: 'pointage qr calendrier rendez-vous sorties inventaire' });
      }
      if (hasPermission('eleves.gerer', 'vie_scolaire.gerer', 'discipline.gerer')) {
        items.push({ label: 'Santé & Infirmerie', path: '/directeur/sante', icon: <HeartPulse className="w-4 h-4" />, keywords: 'dossier medical allergies groupe sanguin' });
      }
      if (hasPermission('eleves.gerer', 'vie_scolaire.gerer', 'finances.gerer')) {
        items.push({ label: 'Bibliothèque, Cantine & Bus', path: '/directeur/services-annexes', icon: <Bus className="w-4 h-4" />, keywords: 'livres prets transport scolaire' });
      }
      if (hasPermission('finances.gerer')) {
        items.push({ label: 'Finances & Frais', path: '/directeur/finances', icon: <CreditCard className="w-4 h-4" />, keywords: 'scolarite fcfa paiements impayes' });
        items.push({ label: 'Dépenses & Budget', path: '/directeur/depenses', icon: <Wallet className="w-4 h-4" />, keywords: 'charges sbee soneb tresorerie' });
      }
      if (hasPermission('finances.gerer', 'personnel.gerer')) {
        items.push({ label: 'RH & Vacations', path: '/directeur/rh', icon: <Briefcase className="w-4 h-4" />, keywords: 'contrats paie heures enseignants' });
      }
      items.push({ label: 'Circulaires & Messagerie', path: '/directeur/circulaires', icon: <Megaphone className="w-4 h-4" />, keywords: 'annonces communication messages' });
      if (hasPermission('dashboard.directeur', 'parametres.gerer')) {
        items.push({ label: 'Journal d\'audit', path: '/directeur/audit', icon: <Shield className="w-4 h-4" />, keywords: 'tracabilite historique notes paiements' });
      }
      if (hasPermission('personnel.gerer')) {
        items.push({ label: 'Équipe & Rôles', path: '/directeur/personnel', icon: <Shield className="w-4 h-4" />, keywords: 'censeur surveillant prefet' });
      }
      if (hasPermission('parametres.gerer')) {
        items.push({ label: 'Paramètres & Sauvegardes', path: '/directeur/notifications', icon: <Bell className="w-4 h-4" />, keywords: 'logo seuil relances config export backup' });
      }
      if (hasPermission('dashboard.directeur', 'parametres.gerer')) {
        items.push({ label: 'Mon abonnement SaaS', path: '/directeur/abonnement', icon: <CreditCard className="w-4 h-4" />, keywords: 'plan factures saas quota' });
      }
      return items;
    }

    if (user.role === 'enseignant') {
      return [
        { label: 'Tableau de bord', path: '/enseignant', icon: <LayoutDashboard className="w-4 h-4" />, keywords: 'accueil kpi' },
        { label: 'ScolaBot', path: '/enseignant/scolabot', icon: <Bot className="w-4 h-4" />, keywords: 'ia assistant' },
        { label: 'Mes Classes', path: '/enseignant/classes', icon: <School className="w-4 h-4" />, keywords: 'affectations matieres' },
        { label: 'Emploi du temps & Devoirs', path: '/enseignant/emploi-du-temps', icon: <Calendar className="w-4 h-4" />, keywords: 'planning cahier texte' },
        { label: 'Évaluations', path: '/enseignant/evaluations', icon: <Award className="w-4 h-4" />, keywords: 'devoirs interrogations' },
        { label: 'Saisie des Notes', path: '/enseignant/notes', icon: <GraduationCap className="w-4 h-4" />, keywords: 'grille moyenne' },
        { label: 'Appel de Classe', path: '/enseignant/appel', icon: <CalendarCheck className="w-4 h-4" />, keywords: 'absences retards' },
        { label: 'Examens Blancs', path: '/enseignant/examens-blancs', icon: <FileText className="w-4 h-4" />, keywords: 'bepc bac' },
        { label: 'QCM en ligne', path: '/enseignant/qcm', icon: <ClipboardList className="w-4 h-4" />, keywords: 'quiz devoirs' },
        { label: 'Calendrier & RDV', path: '/enseignant/calendrier', icon: <Calendar className="w-4 h-4" />, keywords: 'agenda rendez-vous' },
        { label: 'Circulaires & Messagerie', path: '/enseignant/circulaires', icon: <Megaphone className="w-4 h-4" />, keywords: 'annonces direction messages' },
      ];
    }

    if (user.role === 'parent') {
      return [
        { label: 'Mes Enfants', path: '/parent', icon: <LayoutDashboard className="w-4 h-4" />, keywords: 'accueil tableau bord' },
        { label: 'ScolaBot', path: '/parent/scolabot', icon: <Bot className="w-4 h-4" />, keywords: 'ia assistant' },
        { label: 'Bulletins', path: '/parent/bulletins', icon: <FileText className="w-4 h-4" />, keywords: 'notes pdf moyennes' },
        { label: 'Emploi du temps & Devoirs', path: '/parent/emploi-du-temps', icon: <Calendar className="w-4 h-4" />, keywords: 'cours planning cahier texte' },
        { label: 'Absences & Retards', path: '/parent/assiduite', icon: <CalendarCheck className="w-4 h-4" />, keywords: 'assiduite' },
        { label: 'Finances & Frais', path: '/parent/finances', icon: <CreditCard className="w-4 h-4" />, keywords: 'scolarite fcfa recus' },
        { label: 'Notifications', path: '/parent/notifications', icon: <Bell className="w-4 h-4" />, keywords: 'alertes messages' },
        { label: 'Calendrier & RDV', path: '/parent/calendrier', icon: <Calendar className="w-4 h-4" />, keywords: 'agenda rendez-vous' },
        { label: 'Circulaires & Messagerie', path: '/parent/circulaires', icon: <Megaphone className="w-4 h-4" />, keywords: 'annonces ecole messages' },
      ];
    }

    if (user.role === 'eleve') {
      return [
        { label: 'Mon espace', path: '/eleve', icon: <LayoutDashboard className="w-4 h-4" />, keywords: 'accueil tableau bord' },
        { label: 'ScolaBot', path: '/eleve/scolabot', icon: <Bot className="w-4 h-4" />, keywords: 'ia revisions aide' },
        { label: 'Mes Notes', path: '/eleve/notes', icon: <GraduationCap className="w-4 h-4" />, keywords: 'devoirs interrogations' },
        { label: 'Mes Bulletins', path: '/eleve/bulletins', icon: <FileText className="w-4 h-4" />, keywords: 'moyenne pdf rang' },
        { label: 'Emploi du temps & Devoirs', path: '/eleve/emploi-du-temps', icon: <Calendar className="w-4 h-4" />, keywords: 'cours planning cahier texte' },
        { label: 'QCM en ligne', path: '/eleve/qcm', icon: <ClipboardList className="w-4 h-4" />, keywords: 'quiz devoirs' },
        { label: 'Mes Absences', path: '/eleve/assiduite', icon: <CalendarCheck className="w-4 h-4" />, keywords: 'retards assiduite' },
        { label: 'Mon Profil', path: '/eleve/profil', icon: <UserIcon className="w-4 h-4" />, keywords: 'matricule classe' },
        { label: 'Circulaires', path: '/eleve/circulaires', icon: <Megaphone className="w-4 h-4" />, keywords: 'annonces ecole' },
      ];
    }

    return [];
  }, [user, hasPermission]);

  const currentNav = location.pathname.endsWith('/securite')
    ? { label: 'Sécurité & 2FA', path: location.pathname, icon: <Shield className="w-4 h-4" /> }
    : navItems.find((item) => item.path === location.pathname) || navItems[0];

  const filteredCommands = useMemo(() => {
    const q = commandQuery.trim().toLowerCase();
    if (!q) return navItems;
    return navItems.filter(
      (item) =>
        item.label.toLowerCase().includes(q) ||
        (item.keywords && item.keywords.toLowerCase().includes(q))
    );
  }, [commandQuery, navItems]);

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
    <div className="min-h-screen bg-[#faf6f3] dark:bg-[#0b0e20] flex transition-colors duration-200">
      {/* Overlay Mobile */}
      {sidebarOpen && (
        <div
          className="fixed inset-0 bg-[#0b0e20]/60 z-40 lg:hidden transition-opacity"
          onClick={() => setSidebarOpen(false)}
        />
      )}

      {/* Sidebar Institutionnelle Sombre Persistante (#0f1435) */}
      <aside
        className={cn(
          'fixed inset-y-0 left-0 z-50 w-64 bg-[#0f1435] text-white border-r border-[#1f275a] flex flex-col transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static shrink-0',
          sidebarOpen ? 'translate-x-0' : '-translate-x-full'
        )}
      >
        {/* Marque Scolaris */}
        <div className="h-16 px-5 border-b border-white/10 flex items-center justify-between">
          <div className="flex items-center gap-2.5 min-w-0">
            <ScolarisLogo size="sm" theme="dark" />
            <div className="min-w-0">
              <span className="font-display font-extrabold text-base tracking-tight text-white block leading-none">
                Scolaris
              </span>
              <span className="block text-[10px] text-[#EE9B29] font-semibold uppercase tracking-[0.14em] mt-1 truncate max-w-[140px]">
                {roleLabel}
              </span>
            </div>
          </div>
          <button
            onClick={() => setSidebarOpen(false)}
            className="lg:hidden p-1.5 rounded-lg text-white/70 hover:text-white hover:bg-white/10"
            aria-label="Fermer le menu"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Badge Établissement + Année scolaire */}
        {etablissement && (
          <div className="mx-3.5 mt-4 p-3 rounded-xl bg-white/[0.06] border border-white/10">
            <div className="flex items-center gap-2.5">
              {(etablissement as any).logo_url ? (
                <img
                  src={(etablissement as any).logo_url}
                  alt={etablissement.nom}
                  className="w-7 h-7 rounded-lg object-cover bg-white/10 shrink-0 border border-white/15"
                />
              ) : (
                <div className="w-7 h-7 rounded-lg bg-[#355CF5]/25 border border-[#355CF5]/40 flex items-center justify-center shrink-0">
                  <School className="w-3.5 h-3.5 text-[#8aa4ff]" />
                </div>
              )}
              <div className="min-w-0">
                <p className="text-xs font-semibold text-white truncate">{etablissement.nom}</p>
                <div className="flex items-center gap-1 text-[11px] text-[#9aa3c7] mt-0.5">
                  <Calendar className="w-3 h-3 text-[#EE9B29] shrink-0" />
                  <span className="truncate">{anneeCourante?.libelle || '2026-2027'}</span>
                </div>
              </div>
            </div>
          </div>
        )}

        {/* Navigation principale */}
        <nav className="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
          <p className="px-3 pb-1.5 text-[10px] font-semibold uppercase tracking-[0.15em] text-white/40">
            Navigation
          </p>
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
                  'relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium transition-colors duration-150',
                  isActive
                    ? 'bg-white/[0.11] text-white font-semibold'
                    : 'text-[#b5bee0] hover:bg-white/[0.06] hover:text-white'
                )
              }
            >
              {({ isActive }) => (
                <>
                  {isActive && (
                    <span className="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FF6624]" />
                  )}
                  <span className={isActive ? 'text-[#EE9B29]' : 'text-[#7c87b2]'}>{item.icon}</span>
                  <span className="flex-1 truncate">{item.label}</span>
                </>
              )}
            </NavLink>
          ))}
        </nav>

        {/* Pied de sidebar : Profil + Sécurité + Déconnexion */}
        <div className="p-3 border-t border-white/10 bg-[#0b0f2a]">
          <div className="flex items-center gap-2.5 p-2.5 rounded-xl bg-white/[0.05] border border-white/10 mb-2">
            <div className="w-8 h-8 rounded-full bg-[#355CF5] text-white flex items-center justify-center font-bold text-xs shrink-0">
              {displayName ? displayName.charAt(0).toUpperCase() : <UserIcon className="w-4 h-4" />}
            </div>
            <div className="flex-1 min-w-0">
              <p className="text-xs font-semibold text-white truncate">{displayName}</p>
              <p className="text-[10px] text-[#9aa3c7] truncate">{roleLabel}</p>
            </div>
          </div>

          <div className="grid grid-cols-2 gap-1.5">
            <NavLink
              to={securitePath}
              onClick={() => setSidebarOpen(false)}
              className="flex items-center justify-center gap-1.5 px-2.5 py-2 text-[11px] font-medium text-[#c7d0f0] hover:bg-white/10 hover:text-white rounded-lg transition-colors"
            >
              <Shield className="w-3.5 h-3.5 text-[#EE9B29]" />
              <span>Sécurité</span>
            </NavLink>

            <button
              onClick={() => logout()}
              className="flex items-center justify-center gap-1.5 px-2.5 py-2 text-[11px] font-medium text-[#ff9b73] hover:bg-[#FF6624]/15 hover:text-white rounded-lg transition-colors"
            >
              <LogOut className="w-3.5 h-3.5" />
              <span>Quitter</span>
            </button>
          </div>
        </div>
      </aside>

      {/* Zone de contenu principale */}
      <div className="flex-1 flex flex-col min-w-0 overflow-hidden">
        {/* Bandeau hors ligne */}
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

        {/* Barre supérieure allégée avec fil d'Ariane et recherche rapide Ctrl+K */}
        <header className="h-16 bg-white/95 dark:bg-[#121733]/95 backdrop-blur-sm border-b border-[#e5d8d0] dark:border-[#252d5c] px-4 sm:px-6 flex items-center justify-between gap-3 sticky top-0 z-30">
          <div className="flex items-center gap-3 min-w-0">
            <button
              onClick={() => setSidebarOpen(true)}
              className="lg:hidden p-2 rounded-lg text-[#2329A8] dark:text-[#eef1fb] hover:bg-[#eef2ff] dark:hover:bg-[#1a2147] focus:outline-none"
              aria-label="Ouvrir le menu"
            >
              <Menu className="w-5 h-5" />
            </button>

            <div className="flex items-center gap-2 min-w-0">
              <span className="hidden md:inline text-xs font-medium text-[#5a607a] dark:text-[#9aa3c7] truncate max-w-[200px]">
                {etablissement ? etablissement.nom : 'Plateforme Scolaris'}
              </span>
              {currentNav && (
                <>
                  <ChevronRight className="w-3.5 h-3.5 text-[#848aa3] hidden md:inline shrink-0" />
                  <h1 className="font-display text-sm font-bold text-[#181b2e] dark:text-white truncate">
                    {currentNav.label}
                  </h1>
                </>
              )}
              {anneeCourante?.libelle && (
                <span className="hidden xl:inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-[#F2E7E1] dark:bg-[#1a2147] text-[#2329A8] dark:text-[#8aa4ff] border border-[#e5d4cb] dark:border-[#252d5c]">
                  {anneeCourante.libelle}
                </span>
              )}
            </div>
          </div>

          <div className="flex items-center gap-2.5 sm:gap-3 shrink-0">
            {/* Bouton recherche rapide Ctrl+K */}
            <button
              type="button"
              onClick={() => {
                setCommandOpen(true);
                setCommandQuery('');
              }}
              className="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs text-[#5a607a] dark:text-[#9aa3c7] bg-[#faf6f3] dark:bg-[#0e132b] border border-[#e5d8d0] dark:border-[#252d5c] hover:border-[#355CF5] transition-colors"
              aria-label="Recherche rapide"
            >
              <Search className="w-3.5 h-3.5 text-[#848aa3]" />
              <span>Accès rapide…</span>
              <kbd className="hidden md:inline-block px-1.5 py-0.5 text-[10px] font-mono rounded bg-white dark:bg-[#121733] border border-[#e5d8d0] dark:border-[#252d5c] text-[#5a607a] dark:text-[#9aa3c7]">
                Ctrl K
              </kbd>
            </button>

            <ThemeLangControls />

            <div className="hidden lg:flex items-center gap-2.5 pl-2 border-l border-[#e5d8d0] dark:border-[#252d5c]">
              <div className="text-right">
                <span className="text-xs font-semibold text-[#181b2e] dark:text-white block leading-tight">
                  {displayName}
                </span>
                <span className="text-[11px] text-[#5a607a] dark:text-[#9aa3c7] block leading-tight">
                  {roleLabel}
                </span>
              </div>
            </div>
          </div>
        </header>

        {/* Contenu de la page */}
        <main className="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
          <div className="max-w-[1440px] mx-auto">
            <Outlet />
          </div>
        </main>
      </div>

      {/* Modale d'accès rapide (Ctrl+K) */}
      {commandOpen && (
        <div
          className="fixed inset-0 z-50 bg-[#0b0e20]/60 flex items-start justify-center pt-[14vh] px-4"
          onClick={() => setCommandOpen(false)}
        >
          <div
            className="w-full max-w-md rounded-2xl bg-white dark:bg-[#121733] border border-[#e5d8d0] dark:border-[#252d5c] overflow-hidden"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="flex items-center gap-2.5 px-4 py-3 border-b border-[#ece3dd] dark:border-[#252d5c]">
              <Search className="w-4 h-4 text-[#355CF5] shrink-0" />
              <input
                type="text"
                autoFocus
                value={commandQuery}
                onChange={(e) => setCommandQuery(e.target.value)}
                placeholder="Aller vers un module (élèves, notes, bulletins, finances…)"
                className="w-full text-sm bg-transparent border-none focus:outline-none text-[#181b2e] dark:text-white placeholder:text-[#848aa3]"
              />
              <button
                type="button"
                onClick={() => setCommandOpen(false)}
                className="text-[11px] px-1.5 py-0.5 rounded border border-[#e5d8d0] dark:border-[#252d5c] text-[#5a607a] dark:text-[#9aa3c7]"
              >
                Échap
              </button>
            </div>
            <div className="max-h-80 overflow-y-auto p-2 space-y-1">
              {globalResults && (globalResults.eleves.length > 0 || globalResults.parents.length > 0 || globalResults.paiements.length > 0) && (
                <div className="pb-2 mb-2 border-b border-[#ece3dd] dark:border-[#252d5c] space-y-1">
                  <p className="px-3 pt-1 text-[10px] font-bold uppercase tracking-wider text-[#848aa3]">
                    Résultats base de données
                  </p>
                  {globalResults.eleves.map((el) => (
                    <button
                      key={`el-${el.id}`}
                      type="button"
                      onClick={() => { navigate('/directeur/eleves'); setCommandOpen(false); }}
                      className="w-full flex items-center justify-between px-3 py-2 rounded-lg text-left text-xs hover:bg-[#eef2ff] dark:hover:bg-[#1a2147]"
                    >
                      <span className="font-semibold text-[#181b2e] dark:text-white">Élève : {el.prenoms} {el.nom}</span>
                      <span className="text-[10px] text-[#848aa3]">{el.matricule}</span>
                    </button>
                  ))}
                  {globalResults.parents.map((pa) => (
                    <button
                      key={`pa-${pa.id}`}
                      type="button"
                      onClick={() => { navigate('/directeur/eleves'); setCommandOpen(false); }}
                      className="w-full flex items-center justify-between px-3 py-2 rounded-lg text-left text-xs hover:bg-[#eef2ff] dark:hover:bg-[#1a2147]"
                    >
                      <span className="font-semibold text-[#181b2e] dark:text-white">Parent : {pa.prenoms} {pa.nom}</span>
                      <span className="text-[10px] text-[#848aa3]">{pa.telephone}</span>
                    </button>
                  ))}
                  {globalResults.paiements.map((pm) => (
                    <button
                      key={`pm-${pm.id}`}
                      type="button"
                      onClick={() => { navigate('/directeur/finances'); setCommandOpen(false); }}
                      className="w-full flex items-center justify-between px-3 py-2 rounded-lg text-left text-xs hover:bg-[#eef2ff] dark:hover:bg-[#1a2147]"
                    >
                      <span className="font-semibold text-[#181b2e] dark:text-white">Reçu {pm.numero_recu || `#${pm.id}`} — {pm.eleve_prenoms} {pm.eleve_nom}</span>
                      <span className="text-[10px] font-bold text-[#2329A8] dark:text-[#8aa4ff]">{Number(pm.montant).toLocaleString('fr-FR')} FCFA</span>
                    </button>
                  ))}
                </div>
              )}
              {filteredCommands.length === 0 ? (
                <p className="text-xs text-center text-[#5a607a] dark:text-[#9aa3c7] py-6">
                  Aucun module correspondant.
                </p>
              ) : (
                filteredCommands.map((item) => (
                  <button
                    key={item.path}
                    type="button"
                    onClick={() => {
                      navigate(item.path);
                      setCommandOpen(false);
                    }}
                    className="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-left text-xs font-medium text-[#181b2e] dark:text-[#eef1fb] hover:bg-[#eef2ff] dark:hover:bg-[#1a2147] transition-colors"
                  >
                    <span className="text-[#355CF5] dark:text-[#8aa4ff]">{item.icon}</span>
                    <span className="flex-1">{item.label}</span>
                    <ChevronRight className="w-3.5 h-3.5 text-[#848aa3]" />
                  </button>
                ))
              )}
            </div>
          </div>
        </div>
      )}

      {/* Tiroir rapide ScolaBot */}
      <ScolaBotDrawer fullPagePath={scolabotPath} />
    </div>
  );
};
