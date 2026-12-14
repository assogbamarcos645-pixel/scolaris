import React, { useState } from 'react';
import { Link, NavLink, Outlet } from 'react-router-dom';
import { Menu, X, ArrowRight, Phone, Mail, MapPin, ShieldCheck, LayoutDashboard } from 'lucide-react';
import { ScolarisLogo } from '../ui/ScolarisLogo';
import { useAuth } from '../../context/AuthContext';
import { cn } from '../../utils/cn';

const NAV_LINKS = [
  { label: 'Accueil', to: '/' },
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
    <div className="min-h-screen flex flex-col bg-[#faf6f3] text-[#181b2e]">
      {/* Barre de navigation publique */}
      <header className="sticky top-0 z-40 bg-white/90 backdrop-blur-md border-b border-[#e5d8d0]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
          <Link to="/" className="flex items-center gap-2.5 flex-shrink-0">
            <ScolarisLogo size="sm" theme="light" />
            <div>
              <span className="font-display font-extrabold text-lg tracking-tight text-[#2329A8] block leading-none">
                Scolaris
              </span>
              <span className="text-[10px] font-semibold uppercase tracking-wider text-[#FF6624]">
                Gestion Scolaire
              </span>
            </div>
          </Link>

          {/* Navigation Desktop */}
          <nav className="hidden lg:flex items-center gap-1" aria-label="Navigation principale">
            {NAV_LINKS.map((item) => (
              <NavLink
                key={item.to}
                to={item.to}
                end={item.to === '/'}
                className={({ isActive }) =>
                  cn(
                    'px-3.5 py-2 rounded-lg text-sm font-medium transition-colors',
                    isActive
                      ? 'bg-[#eef2ff] text-[#2329A8] font-semibold'
                      : 'text-[#4e546d] hover:text-[#2329A8] hover:bg-[#faf6f3]'
                  )
                }
              >
                {item.label}
              </NavLink>
            ))}
          </nav>

          {/* Actions CTA Desktop */}
          <div className="hidden lg:flex items-center gap-2.5">
            {isAuthenticated ? (
              <Link
                to="/espace"
                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#2329A8] hover:bg-[#355CF5] text-white text-sm font-semibold transition-colors"
              >
                <LayoutDashboard className="w-4 h-4" />
                Mon espace
              </Link>
            ) : (
              <>
                <Link
                  to="/connexion"
                  className="px-4 py-2 rounded-xl border border-[#d6c8bf] bg-white hover:bg-[#faf6f3] text-[#2329A8] text-sm font-semibold transition-colors"
                >
                  Se connecter
                </Link>
                <Link
                  to="/contact?motif=demo"
                  className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#FF6624] hover:bg-[#e55517] text-white text-sm font-semibold shadow-sm transition-colors"
                >
                  Demander une démo
                  <ArrowRight className="w-4 h-4" />
                </Link>
              </>
            )}
          </div>

          {/* Bouton Menu Mobile */}
          <button
            type="button"
            onClick={() => setMenuOpen((prev) => !prev)}
            className="lg:hidden p-2 rounded-lg text-[#2329A8] hover:bg-[#eef2ff]"
            aria-label="Ouvrir le menu de navigation"
          >
            {menuOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
          </button>
        </div>

        {/* Menu Mobile */}
        {menuOpen && (
          <div className="lg:hidden bg-white border-b border-[#e5d8d0] px-4 py-4 space-y-2">
            {NAV_LINKS.map((item) => (
              <NavLink
                key={item.to}
                to={item.to}
                end={item.to === '/'}
                onClick={() => setMenuOpen(false)}
                className={({ isActive }) =>
                  cn(
                    'block px-3.5 py-2.5 rounded-xl text-sm font-medium',
                    isActive
                      ? 'bg-[#eef2ff] text-[#2329A8] font-semibold'
                      : 'text-[#4e546d] hover:bg-[#faf6f3]'
                  )
                }
              >
                {item.label}
              </NavLink>
            ))}
            <div className="pt-3 border-t border-[#F2E7E1] flex flex-col gap-2">
              {isAuthenticated ? (
                <Link
                  to="/espace"
                  onClick={() => setMenuOpen(false)}
                  className="w-full text-center px-4 py-2.5 rounded-xl bg-[#2329A8] text-white text-sm font-semibold"
                >
                  Accéder à mon espace
                </Link>
              ) : (
                <>
                  <Link
                    to="/connexion"
                    onClick={() => setMenuOpen(false)}
                    className="w-full text-center px-4 py-2.5 rounded-xl border border-[#d6c8bf] text-[#2329A8] text-sm font-semibold"
                  >
                    Se connecter
                  </Link>
                  <Link
                    to="/contact?motif=demo"
                    onClick={() => setMenuOpen(false)}
                    className="w-full text-center px-4 py-2.5 rounded-xl bg-[#FF6624] text-white text-sm font-semibold"
                  >
                    Demander une démonstration
                  </Link>
                </>
              )}
            </div>
          </div>
        )}
      </header>

      {/* Contenu de la page publique */}
      <main className="flex-1">
        <Outlet />
      </main>

      {/* Footer Institutionnel */}
      <footer className="bg-[#181d78] text-white border-t border-[#2b33a8]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
          <div className="space-y-3">
            <div className="flex items-center gap-2.5">
              <ScolarisLogo size="sm" theme="dark" />
              <span className="font-display font-extrabold text-lg tracking-tight">Scolaris</span>
            </div>
            <p className="text-xs text-white/75 leading-relaxed">
              La gestion scolaire, simplement. Plateforme conçue pour les collèges et lycées du Bénin, conforme aux grilles officielles MESTFP 2024.
            </p>
            <div className="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#EE9B29]">
              <ShieldCheck className="w-4 h-4" />
              Documents certifiés par QR Code
            </div>
          </div>

          <div>
            <h3 className="font-display text-xs font-bold uppercase tracking-wider text-[#EE9B29] mb-3">
              Plateforme
            </h3>
            <ul className="space-y-2 text-xs text-white/80">
              <li><Link to="/fonctionnalites" className="hover:text-white">Fonctionnalités</Link></li>
              <li><Link to="/tarifs" className="hover:text-white">Tarifs &amp; Devis</Link></li>
              <li><Link to="/a-propos" className="hover:text-white">À propos</Link></li>
              <li><Link to="/faq" className="hover:text-white">Questions fréquentes (FAQ)</Link></li>
            </ul>
          </div>

          <div>
            <h3 className="font-display text-xs font-bold uppercase tracking-wider text-[#EE9B29] mb-3">
              Accès rapide
            </h3>
            <ul className="space-y-2 text-xs text-white/80">
              <li><Link to="/connexion" className="hover:text-white">Connexion établissement</Link></li>
              <li><Link to="/connexion" className="hover:text-white">Espace Enseignants</Link></li>
              <li><Link to="/connexion" className="hover:text-white">Espace Parents</Link></li>
              <li><Link to="/contact?motif=demo" className="hover:text-white">Demander une démonstration</Link></li>
            </ul>
          </div>

          <div>
            <h3 className="font-display text-xs font-bold uppercase tracking-wider text-[#EE9B29] mb-3">
              Contact
            </h3>
            <ul className="space-y-2.5 text-xs text-white/80">
              <li className="flex items-center gap-2">
                <MapPin className="w-3.5 h-3.5 text-[#FF6624] flex-shrink-0" />
                <span>Cotonou, Littoral — République du Bénin</span>
              </li>
              <li className="flex items-center gap-2">
                <Phone className="w-3.5 h-3.5 text-[#FF6624] flex-shrink-0" />
                <span>+229 01 97 00 00 00</span>
              </li>
              <li className="flex items-center gap-2">
                <Mail className="w-3.5 h-3.5 text-[#FF6624] flex-shrink-0" />
                <span>contact@scolaris.bj</span>
              </li>
            </ul>
          </div>
        </div>

        <div className="border-t border-white/10 py-4 px-4 text-center text-[11px] text-white/60">
          &copy; {new Date().getFullYear()} Scolaris — Tous droits réservés. Plateforme de gestion scolaire sécurisée.
        </div>
      </footer>
    </div>
  );
};
