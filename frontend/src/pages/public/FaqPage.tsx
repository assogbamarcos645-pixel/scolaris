import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { ChevronDown, Search, ArrowRight, MessageCircle } from 'lucide-react';
import { cn } from '../../utils/cn';

const FAQ_ITEMS = [
  {
    categorie: 'Fonctionnement',
    q: 'Comment fonctionne la plateforme Scolaris ?',
    r: 'Scolaris est accessible depuis n\'importe quel navigateur (ordinateur, tablette ou smartphone) sans installation ni serveur local. Votre établissement dispose d\'un espace sécurisé et isolé regroupant inscriptions, classes, emplois du temps, évaluations, bulletins PDF, vie scolaire, finances FCFA et RH.',
  },
  {
    categorie: 'Utilisateurs',
    q: 'Qui peut utiliser la plateforme ?',
    r: 'Tous les acteurs de l\'établissement : Directeur, Directeur adjoint, Censeur (+ adjoint), Surveillant général (+ adjoint), Préfet de discipline, Comptable, Enseignants, Parents et Élèves. Chaque profil dispose d\'un espace et de permissions strictement cloisonnés.',
  },
  {
    categorie: 'Pédagogie',
    q: 'Les coefficients officiels MESTFP 2024 et le cycle primaire sont-ils intégrés ?',
    r: 'Oui. Le cycle primaire (CI à CM2 avec compositions), le 1er cycle (6ème à 3ème avec Lecture et Communication écrite séparées) et les 14 séries officielles du lycée (A1 à G3) sont préconfigurés avec leurs coefficients officiels.',
  },
  {
    categorie: 'Parents & Élèves',
    q: 'Les parents et les élèves peuvent-ils suivre la scolarité sur mobile ?',
    r: 'Oui. Les parents disposent d\'un compte multi-enfants (notes, bulletins PDF, absences, devoirs, paiement Mobile Money) et chaque élève accède à son espace dédié installable en application PWA sur Android et iOS.',
  },
  {
    categorie: 'Finances & RH',
    q: 'Comment sont gérés les paiements FCFA, les dépenses et les vacations ?',
    r: 'Tout est géré en FCFA entiers : barèmes par classe, encaissements espèces ou Mobile Money (MTN MoMo, Moov Money, Celtiis), reçus PDF avec QR code, relances d\'impayés, suivi budget vs dépenses et calcul mensuel des vacations enseignants avec état de paie PDF.',
  },
  {
    categorie: 'Sécurité',
    q: 'Les données de l\'établissement sont-elles protégées ?',
    r: 'Oui. Isolation multi-établissement en base de données, chiffrement HTTPS, double authentification (2FA TOTP), contrôle d\'accès côté serveur sur chaque requête et vérification publique par QR code de chaque bulletin et reçu.',
  },
  {
    categorie: 'Assistant IA',
    q: 'ScolaBot peut-il divulguer des informations d\'autres élèves ?',
    r: 'Non. ScolaBot passe systématiquement par le moteur de permissions côté serveur. Un élève ne voit que ses données, un parent uniquement ses propres enfants, et un enseignant uniquement ses classes affectées.',
  },
];

export const FaqPage: React.FC = () => {
  const [search, setSearch] = useState('');
  const [openIndex, setOpenIndex] = useState<number | null>(0);

  const filtered = FAQ_ITEMS.filter((item) => {
    const q = search.trim().toLowerCase();
    if (!q) return true;
    return (
      item.q.toLowerCase().includes(q) ||
      item.r.toLowerCase().includes(q) ||
      item.categorie.toLowerCase().includes(q)
    );
  });

  return (
    <div className="bg-white dark:bg-[#0b0e20] text-[#181b2e] dark:text-[#eef1ff]">
      {/* Hero sombre institutionnel */}
      <section className="relative overflow-hidden bg-[#090d2e] text-white">
        <div
          className="absolute inset-0 pointer-events-none"
          style={{
            background:
              'radial-gradient(circle at 80% 25%, rgba(53, 92, 245, 0.34) 0%, transparent 50%), linear-gradient(135deg, #070b26 0%, #101754 50%, #1e2894 100%)',
          }}
        />
        <div
          className="absolute inset-0 pointer-events-none opacity-[0.06]"
          style={{
            backgroundImage:
              'linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px)',
            backgroundSize: '48px 48px',
          }}
        />

        <div className="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
          <div className="lg:col-span-7 space-y-5">
            <div className="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-white/[0.08] border border-white/20 text-xs font-semibold text-[#EE9B29]">
              <span>Centre d&apos;aide Scolaris Bénin</span>
            </div>
            <h1 className="font-display text-3xl sm:text-5xl font-extrabold tracking-[-0.03em] leading-[1.08] text-white">
              Questions{' '}
              <span className="bg-gradient-to-r from-[#7dd3fc] via-[#fde68a] to-[#EE9B29] bg-clip-text text-transparent">
                fréquentes.
              </span>
            </h1>
            <p className="text-[15.5px] text-white/75 leading-relaxed max-w-xl">
              Tout ce qu&apos;il faut savoir sur le déploiement, la conformité MESTFP 2024, le
              Mobile Money FCFA, les vacations RH et la sécurité.
            </p>

            <div className="max-w-md relative pt-1">
              <Search className="w-4 h-4 text-[#5a607a] absolute left-4 top-1/2 -translate-y-1/2 mt-0.5" />
              <input
                type="text"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Filtrer par mot-clé (Mobile Money, 2FA, parents...)"
                className="w-full pl-11 pr-4 py-3 rounded-full bg-white text-sm text-[#181b2e] placeholder:text-[#7c839e] focus:outline-none scolaris-elev-pill"
              />
            </div>
          </div>

          <div className="lg:col-span-5">
            <figure className="rounded-3xl overflow-hidden border border-white/15 bg-white/5 scolaris-elev-mockup">
              <img
                src="/images/benin-lycee-toffa.jpg"
                alt="Lycée au Bénin"
                className="w-full h-56 sm:h-64 object-cover"
              />
            </figure>
          </div>
        </div>
      </section>

      {/* Accordéon FAQ */}
      <section className="py-16 lg:py-24 bg-[#f6f8fc] dark:bg-[#0f142e]">
        <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
          {filtered.length === 0 ? (
            <div className="rounded-2xl bg-white dark:bg-[#141a3a] p-10 text-center text-sm text-[#5a607a] dark:text-[#b4bddf] scolaris-elev-card">
              Aucune question ne correspond à « {search} ».
            </div>
          ) : (
            filtered.map((item, idx) => {
              const isOpen = openIndex === idx;
              return (
                <div
                  key={item.q}
                  className="rounded-2xl bg-white dark:bg-[#141a3a] px-6 py-5 scolaris-elev-card"
                >
                  <button
                    type="button"
                    onClick={() => setOpenIndex(isOpen ? null : idx)}
                    className="w-full flex items-center justify-between gap-4 text-left"
                  >
                    <div>
                      <span className="inline-block px-2.5 py-0.5 rounded-full bg-[#eef2ff] dark:bg-[#1d275c] text-[#2329A8] dark:text-[#93c5fd] text-[10px] font-bold uppercase tracking-wider mb-1.5">
                        {item.categorie}
                      </span>
                      <p className="text-[15.5px] font-bold text-[#181b2e] dark:text-white">
                        {item.q}
                      </p>
                    </div>
                    <ChevronDown
                      className={cn(
                        'w-5 h-5 text-[#2329A8] dark:text-[#93c5fd] flex-shrink-0 transition-transform',
                        isOpen && 'rotate-180'
                      )}
                    />
                  </button>
                  {isOpen && (
                    <p className="mt-3 pt-3 border-t border-[#edf0f7] dark:border-[#232b57] text-[14px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
                      {item.r}
                    </p>
                  )}
                </div>
              );
            })
          )}

          <div className="pt-8 text-center flex flex-wrap items-center justify-center gap-3">
            <a
              href="https://wa.me/2290197000001?text=Bonjour%20Scolaris%20B%C3%A9nin%2C%20j%27ai%20une%20question."
              target="_blank"
              rel="noreferrer"
              className="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-[#25D366] hover:bg-[#1fb857] text-white text-sm font-bold transition-colors scolaris-elev-pill"
            >
              <MessageCircle className="w-4 h-4" />
              Poser une question sur WhatsApp
            </a>
            <Link
              to="/contact?motif=demo"
              className="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-[#2329A8] hover:bg-[#1b2085] text-white text-sm font-bold transition-colors scolaris-elev-pill"
            >
              Contacter l&apos;équipe
              <ArrowRight className="w-4 h-4" />
            </Link>
          </div>
        </div>
      </section>
    </div>
  );
};
