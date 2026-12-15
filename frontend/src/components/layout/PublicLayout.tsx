import React, { useEffect, useState } from 'react';
import { Link, NavLink, Outlet, useLocation } from 'react-router-dom';
import { Menu, X, ArrowUpRight, ArrowRight, Mail } from 'lucide-react';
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
  { label: 'Le logiciel', to: '/fonctionnalites' },
  { label: 'Tarifs', to: '/tarifs' },
  { label: 'À propos', to: '/a-propos' },
  { label: 'FAQ', to: '/faq' },
  { label: 'Contact', to: '/contact' },
];

const BeninFlagIcon: React.FC<{ className?: string }> = ({ className = 'w-5 h-3.5' }) => (
  <svg
    viewBox="0 0 30 20"
    className={cn('rounded-[2px] flex-shrink-0', className)}
    aria-hidden="true"
  >
    <rect x="0" y="0" width="12" height="20" fill="#008751" />
    <rect x="12" y="0" width="18" height="10" fill="#FCD116" />
    <rect x="12" y="10" width="18" height="10" fill="#E8112D" />
  </svg>
);

export const PublicLayout: React.FC = () => {
  const [menuOpen, setMenuOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const { isAuthenticated } = useAuth();
  const location = useLocation();
  const isHome = location.pathname === '/';

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 36);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  const isTransparentHero = isHome && !scrolled && !menuOpen;

  return (
    <div className="min-h-screen flex flex-col bg-white dark:bg-[#0b0e20] text-[#181b2e] dark:text-[#eef1ff] antialiased selection:bg-[#2329A8] selection:text-white">
      <ScrollToTopOnNavigate />
      <ScrollProgressBar />

      {/* Navigation transparente sur le Hero puis blanche au scroll (style Scolaria) */}
      <header
        className={cn(
          'z-40 transition-all duration-300',
          isHome ? 'fixed top-0 left-0 right-0' : 'sticky top-0',
          isTransparentHero
            ? 'bg-transparent border-b border-transparent'
            : 'bg-white/95 dark:bg-[#0b0e20]/95 backdrop-blur-md border-b border-[#ece3dd]/80 dark:border-[#232b57] scolaris-elev-header'
        )}
      >
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-[72px] flex items-center justify-between gap-6">
          <Link to="/" className="flex items-center gap-2.5 flex-shrink-0">
            <ScolarisLogo size="sm" theme={isTransparentHero ? 'dark' : 'light'} />
            <span
              className={cn(
                'font-display font-extrabold text-[18px] tracking-[-0.02em] transition-colors',
                isTransparentHero ? 'text-white' : 'text-[#181b2e] dark:text-white'
              )}
            >
              Scolaris
            </span>
          </Link>

          <nav className="hidden lg:flex items-center gap-8" aria-label="Navigation principale">
            {NAV_LINKS.map((item) => (
              <NavLink
                key={item.to}
                to={item.to}
                className={({ isActive }) =>
                  cn(
                    'text-[13.5px] font-medium transition-colors py-1',
                    isTransparentHero
                      ? isActive
                        ? 'text-[#EE9B29] font-semibold'
                        : 'text-white/90 hover:text-white'
                      : isActive
                        ? 'text-[#2329A8] dark:text-[#93c5fd] font-semibold'
                        : 'text-[#4c536e] dark:text-[#b4bddf] hover:text-[#181b2e] dark:hover:text-white'
                  )
                }
              >
                {item.label}
              </NavLink>
            ))}
          </nav>

          <div className="hidden lg:flex items-center gap-3">
            <ThemeLangControls />
            {isAuthenticated ? (
              <Link
                to="/espace"
                className="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#EE9B29] hover:bg-[#e08d1c] text-[#090d2e] text-[13px] font-bold transition-colors"
              >
                Mon espace
                <ArrowUpRight className="w-3.5 h-3.5" />
              </Link>
            ) : (
              <>
                <Link
                  to="/connexion"
                  className={cn(
                    'px-3.5 py-2 text-[13px] font-semibold transition-colors',
                    isTransparentHero
                      ? 'text-white/90 hover:text-white'
                      : 'text-[#181b2e] dark:text-white hover:text-[#2329A8] dark:hover:text-[#93c5fd]'
                  )}
                >
                  Connexion
                </Link>
                <Link
                  to="/contact?motif=demo"
                  className="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#EE9B29] hover:bg-[#e08d1c] text-[#090d2e] text-[13px] font-bold transition-colors"
                >
                  Demander une démo
                  <ArrowRight className="w-3.5 h-3.5" />
                </Link>
              </>
            )}
          </div>

          <div className="lg:hidden flex items-center gap-2">
            <ThemeLangControls />
            <button
              type="button"
              onClick={() => setMenuOpen((prev) => !prev)}
              className={cn(
                'p-2 rounded-lg transition-colors',
                isTransparentHero
                  ? 'text-white hover:bg-white/10'
                  : 'text-[#181b2e] dark:text-white hover:bg-[#faf6f3] dark:hover:bg-[#151c42]'
              )}
              aria-label="Ouvrir le menu"
            >
              {menuOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
            </button>
          </div>
        </div>

        {/* Menu Mobile */}
        {menuOpen && (
          <div className="lg:hidden bg-white dark:bg-[#0b0e20] border-b border-[#ece3dd] dark:border-[#232b57] px-4 py-4 space-y-1">
            <NavLink
              to="/"
              end
              onClick={() => setMenuOpen(false)}
              className={({ isActive }) =>
                cn(
                  'block px-3 py-2.5 rounded-lg text-sm font-medium',
                  isActive
                    ? 'bg-[#faf6f3] dark:bg-[#151c42] text-[#2329A8] dark:text-[#93c5fd] font-semibold'
                    : 'text-[#4e546d] dark:text-[#b4bddf]'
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
                    isActive
                      ? 'bg-[#faf6f3] dark:bg-[#151c42] text-[#2329A8] dark:text-[#93c5fd] font-semibold'
                      : 'text-[#4e546d] dark:text-[#b4bddf]'
                  )
                }
              >
                {item.label}
              </NavLink>
            ))}
            <div className="pt-3 mt-2 border-t border-[#ece3dd] dark:border-[#232b57] flex flex-col gap-2">
              {isAuthenticated ? (
                <Link
                  to="/espace"
                  onClick={() => setMenuOpen(false)}
                  className="w-full text-center px-4 py-2.5 rounded-full bg-[#EE9B29] text-[#090d2e] text-sm font-bold"
                >
                  Mon espace
                </Link>
              ) : (
                <>
                  <Link
                    to="/connexion"
                    onClick={() => setMenuOpen(false)}
                    className="w-full text-center px-4 py-2.5 rounded-full border border-[#d6c8bf] dark:border-[#2a3466] text-[#181b2e] dark:text-white text-sm font-semibold"
                  >
                    Se connecter
                  </Link>
                  <Link
                    to="/contact?motif=demo"
                    onClick={() => setMenuOpen(false)}
                    className="w-full text-center px-4 py-2.5 rounded-full bg-[#EE9B29] text-[#090d2e] text-sm font-bold"
                  >
                    Demander une démo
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

      {/* Footer 4 colonnes sombre institutionnel (style Scolaria Bénin) */}
      <footer className="bg-[#090d2a] text-white">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 grid grid-cols-1 md:grid-cols-12 gap-10">
          <div className="md:col-span-4 space-y-5">
            <div className="flex items-center gap-2.5">
              <ScolarisLogo size="sm" theme="dark" />
              <span className="font-display font-extrabold text-lg tracking-tight">Scolaris</span>
            </div>
            <p className="text-[13px] text-white/65 leading-relaxed max-w-xs">
              Le logiciel de gestion scolaire pensé pour les écoles primaires, collèges et lycées du Bénin.
            </p>
            <div>
              <Link
                to="/contact?motif=demo"
                className="inline-flex items-center gap-2 px-5 py-2.5 rounded-full border border-white/25 hover:border-white/50 text-xs font-semibold text-white transition-colors"
              >
                Demander une démo
                <ArrowRight className="w-3.5 h-3.5" />
              </Link>
            </div>
          </div>

          <div className="md:col-span-3 space-y-3.5">
            <p className="text-[11px] font-bold uppercase tracking-[0.14em] text-white/45">
              Le logiciel
            </p>
            <ul className="space-y-2.5 text-[13px] text-white/75">
              <li><Link to="/connexion" className="hover:text-white transition-colors">Administration &amp; direction</Link></li>
              <li><Link to="/connexion" className="hover:text-white transition-colors">Espace enseignants</Link></li>
              <li><Link to="/connexion" className="hover:text-white transition-colors">Espace parents &amp; élèves</Link></li>
              <li><Link to="/fonctionnalites" className="hover:text-white transition-colors">Notes, bulletins &amp; éditions</Link></li>
              <li><Link to="/fonctionnalites" className="hover:text-white transition-colors">Emplois du temps</Link></li>
              <li><Link to="/fonctionnalites" className="hover:text-white transition-colors">Paiements scolaires FCFA</Link></li>
              <li><Link to="/pre-inscription/DEMO-LYCEE" className="hover:text-white transition-colors">Pré-inscription en ligne</Link></li>
            </ul>
          </div>

          <div className="md:col-span-2 space-y-3.5">
            <p className="text-[11px] font-bold uppercase tracking-[0.14em] text-white/45">
              Scolaris
            </p>
            <ul className="space-y-2.5 text-[13px] text-white/75">
              <li><Link to="/fonctionnalites" className="hover:text-white transition-colors">Services</Link></li>
              <li><Link to="/tarifs" className="hover:text-white transition-colors">Tarifs &amp; Devis</Link></li>
              <li><Link to="/a-propos" className="hover:text-white transition-colors">À propos</Link></li>
              <li><Link to="/faq" className="hover:text-white transition-colors">Questions fréquentes</Link></li>
              <li><Link to="/contact" className="hover:text-white transition-colors">Contact</Link></li>
            </ul>
          </div>

          <div className="md:col-span-3 space-y-4">
            <p className="text-[11px] font-bold uppercase tracking-[0.14em] text-white/45">
              Nous joindre
            </p>
            <div className="space-y-3 text-[13px] text-white/75">
              <div className="space-y-1">
                <p className="flex items-center gap-2 font-semibold text-white">
                  <BeninFlagIcon />
                  <span>Bénin</span>
                </p>
                <p className="pl-7">
                  <a href="tel:+2290197000001" className="hover:text-white">
                    +229 01 97 00 00 01
                  </a>
                </p>
                <p className="pl-7 text-xs text-white/55">Cotonou · 12 départements</p>
              </div>
              <div className="space-y-1">
                <p className="flex items-center gap-2 font-semibold text-white">
                  <Mail className="w-4 h-4 text-[#EE9B29]" />
                  <span>E-mail</span>
                </p>
                <p className="pl-6">
                  <a href="mailto:contact@scolaris.bj" className="hover:text-white">
                    contact@scolaris.bj
                  </a>
                </p>
              </div>
            </div>
          </div>
        </div>

        <div className="border-t border-white/10">
          <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-[12px] text-white/45">
            <span>&copy; {new Date().getFullYear()} Scolaris Bénin — Conforme à l&apos;arrêté MESTFP 2024. Tous droits réservés.</span>
            <div className="flex items-center gap-4">
              <Link to="/a-propos" className="hover:text-white transition-colors">Mentions légales</Link>
              <span>&middot;</span>
              <Link to="/faq" className="hover:text-white transition-colors">Confidentialité</Link>
            </div>
          </div>
        </div>
      </footer>
      <BackToTopButton />
    </div>
  );
};
