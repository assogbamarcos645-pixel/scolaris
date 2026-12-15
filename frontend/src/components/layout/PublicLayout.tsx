import React, { useState } from 'react';
import { Link, NavLink, Outlet } from 'react-router-dom';
import { Menu, X, ArrowUpRight, Phone, Mail, MapPin } from 'lucide-react';
import { ScolarisLogo } from '../ui/ScolarisLogo';
import { ThemeLangControls } from '../ui/ThemeLangControls';
import {
  ScrollProgressBar,
  BackToTopButton,
  ScrollToTopOnNavigate,
} from '../ui/ScrollEffects';
import { useAuth } from '../../context/AuthContext';
import { cn } from '../../utils/cn';

const NAV_LINKS = [
  { label: 'Fonctionnalités', to: '/fonctionnalites' },
  { label: 'Tarifs', to: '/tarifs' },
  { label: 'À propos', to: '/a-propos' },
  { label: 'FAQ', to: '/faq' },
  { label: 'Contact', to: '/contact' },
];

export const PublicLayout: React.FC = () => {
  const [menuOpen, setMenuOpen] = useState(false);
  const { isAuthenticated } = useAuth();

  return (
    <div className="min-h-screen flex flex-col bg-white text-[#181b2e] antialiased selection:bg-[#2329A8] selection:text-white">
      <ScrollToTopOnNavigate />
      <ScrollProgressBar />
      {/* Navigation sobre et structurée */}
      <header className="sticky top-0 z-40 bg-white/95 backdrop-blur-sm border-b border-[#ece3dd]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-6">
          <div className="flex items-center gap-10">
            <Link to="/" className="flex items-center gap-2.5 flex-shrink-0">
              <ScolarisLogo size="sm" theme="light" />
              <span className="font-display font-extrabold text-[17px] tracking-[-0.02em] text-[#181b2e]">
                Scolaris
              </span>
            </Link>

            <nav className="hidden lg:flex items-center gap-7" aria-label="Navigation principale">
              {NAV_LINKS.map((item) => (
                <NavLink
                  key={item.to}
                  to={item.to}
                  className={({ isActive }) =>
                    cn(
                      'text-[13px] font-medium transition-colors py-1 border-b-2',
                      isActive
                        ? 'text-[#2329A8] border-[#FF6624]'
                        : 'text-[#5a607a] border-transparent hover:text-[#181b2e]'
                    )
                  }
                >
                  {item.label}
                </NavLink>
              ))}
            </nav>
          </div>

          <div className="hidden lg:flex items-center gap-3">
            <ThemeLangControls />
            {isAuthenticated ? (
              <Link
                to="/espace"
                className="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#2329A8] hover:bg-[#1b2085] text-white text-[13px] font-semibold transition-colors"
              >
                Mon espace
                <ArrowUpRight className="w-3.5 h-3.5" />
              </Link>
            ) : (
              <>
                <Link
                  to="/connexion"
                  className="px-3.5 py-2 text-[13px] font-semibold text-[#181b2e] hover:text-[#2329A8] transition-colors"
                >
                  Se connecter
                </Link>
                <Link
                  to="/contact?motif=demo"
                  className="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#2329A8] hover:bg-[#1b2085] text-white text-[13px] font-semibold transition-colors"
                >
                  Demander une démo
                </Link>
              </>
            )}
          </div>

          <div className="lg:hidden flex items-center gap-2">
            <ThemeLangControls />
            <button
              type="button"
              onClick={() => setMenuOpen((prev) => !prev)}
              className="p-2 rounded-lg text-[#181b2e] hover:bg-[#faf6f3]"
              aria-label="Ouvrir le menu"
            >
              {menuOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
            </button>
          </div>
        </div>

        {/* Menu Mobile */}
        {menuOpen && (
          <div className="lg:hidden bg-white border-b border-[#ece3dd] px-4 py-4 space-y-1">
            <NavLink
              to="/"
              end
              onClick={() => setMenuOpen(false)}
              className={({ isActive }) =>
                cn(
                  'block px-3 py-2.5 rounded-lg text-sm font-medium',
                  isActive ? 'bg-[#faf6f3] text-[#2329A8] font-semibold' : 'text-[#4e546d]'
                )
              }
            >
              Accueil
            </NavLink>
            {NAV_LINKS.map((item) => (
              <NavLink
                key={item.to}
                to={item.to}
                onClick={() => setMenuOpen(false)}
                className={({ isActive }) =>
                  cn(
                    'block px-3 py-2.5 rounded-lg text-sm font-medium',
                    isActive ? 'bg-[#faf6f3] text-[#2329A8] font-semibold' : 'text-[#4e546d]'
                  )
                }
              >
                {item.label}
              </NavLink>
            ))}
            <div className="pt-3 mt-2 border-t border-[#ece3dd] flex flex-col gap-2">
              {isAuthenticated ? (
                <Link
                  to="/espace"
                  onClick={() => setMenuOpen(false)}
                  className="w-full text-center px-4 py-2.5 rounded-lg bg-[#2329A8] text-white text-sm font-semibold"
                >
                  Mon espace
                </Link>
              ) : (
                <>
                  <Link
                    to="/connexion"
                    onClick={() => setMenuOpen(false)}
                    className="w-full text-center px-4 py-2.5 rounded-lg border border-[#d6c8bf] text-[#181b2e] text-sm font-semibold"
                  >
                    Se connecter
                  </Link>
                  <Link
                    to="/contact?motif=demo"
                    onClick={() => setMenuOpen(false)}
                    className="w-full text-center px-4 py-2.5 rounded-lg bg-[#2329A8] text-white text-sm font-semibold"
                  >
                    Demander une démonstration
                  </Link>
                </>
              )}
            </div>
          </div>
        )}
      </header>

      <main className="flex-1">
        <Outlet />
      </main>

      {/* Footer éditorial sobre */}
      <footer className="bg-[#12154a] text-white">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 grid grid-cols-1 md:grid-cols-12 gap-10">
          <div className="md:col-span-4 space-y-4">
            <div className="flex items-center gap-2.5">
              <ScolarisLogo size="sm" theme="dark" />
              <span className="font-display font-extrabold text-base tracking-tight">Scolaris</span>
            </div>
            <p className="text-xs text-white/65 leading-relaxed max-w-xs">
              La gestion scolaire, simplement. Conçue pour les collèges et lycées d&apos;enseignement général et technique au Bénin.
            </p>
          </div>

          <div className="md:col-span-2 space-y-3">
            <p className="text-[11px] font-semibold uppercase tracking-wider text-white/45">Produit</p>
            <ul className="space-y-2 text-xs text-white/80">
              <li><Link to="/fonctionnalites" className="hover:text-white">Fonctionnalités</Link></li>
              <li><Link to="/tarifs" className="hover:text-white">Tarifs &amp; Devis</Link></li>
              <li><Link to="/faq" className="hover:text-white">FAQ</Link></li>
            </ul>
          </div>

          <div className="md:col-span-3 space-y-3">
            <p className="text-[11px] font-semibold uppercase tracking-wider text-white/45">Entreprise</p>
            <ul className="space-y-2 text-xs text-white/80">
              <li><Link to="/a-propos" className="hover:text-white">À propos de Scolaris</Link></li>
              <li><Link to="/contact?motif=demo" className="hover:text-white">Demander une démonstration</Link></li>
              <li><Link to="/connexion" className="hover:text-white">Connexion établissement</Link></li>
            </ul>
          </div>

          <div className="md:col-span-3 space-y-3">
            <p className="text-[11px] font-semibold uppercase tracking-wider text-white/45">Contact</p>
            <ul className="space-y-2.5 text-xs text-white/75">
              <li className="flex items-center gap-2">
                <MapPin className="w-3.5 h-3.5 text-[#EE9B29] flex-shrink-0" />
                <span>Cotonou, Littoral, Bénin</span>
              </li>
              <li className="flex items-center gap-2">
                <Phone className="w-3.5 h-3.5 text-[#EE9B29] flex-shrink-0" />
                <span>+229 01 97 00 00 00</span>
              </li>
              <li className="flex items-center gap-2">
                <Mail className="w-3.5 h-3.5 text-[#EE9B29] flex-shrink-0" />
                <span>contact@scolaris.bj</span>
              </li>
            </ul>
          </div>
        </div>

        <div className="border-t border-white/10">
          <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-white/50">
            <span>&copy; {new Date().getFullYear()} Scolaris. Tous droits réservés.</span>
            <span>Conforme à l&apos;arrêté n°029/MESTFP du 6 mai 2024</span>
          </div>
        </div>
      </footer>
      <BackToTopButton />
    </div>
  );
};
