import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { ChevronDown, Search, ArrowRight } from 'lucide-react';
import { cn } from '../../utils/cn';
import { ScrollReveal, ParallaxBox } from '../../components/ui/ScrollEffects';

const FAQ_ITEMS = [
  {
    categorie: 'Fonctionnement',
    q: 'Comment fonctionne la plateforme Scolaris ?',
    r: 'Scolaris est accessible depuis n\'importe quel navigateur (ordinateur ou smartphone) sans installation. Votre établissement dispose d\'un espace isolé regroupant années scolaires, classes, élèves, évaluations, bulletins PDF, vie scolaire et finances.',
  },
  {
    categorie: 'Utilisateurs',
    q: 'Qui peut utiliser la plateforme ?',
    r: 'L\'ensemble des acteurs d\'un collège ou lycée : Administrateur, Directeur, Directeur adjoint, Censeur (+ adjoint), Surveillant général (+ adjoint), Préfet de discipline, Enseignants et Parents d\'élèves. Chaque rôle possède un périmètre strictement défini.',
  },
  {
    categorie: 'Parents',
    q: 'Les parents peuvent-ils suivre les résultats de leurs enfants ?',
    r: 'Oui. Un compte parent (multi-enfants) donne accès aux bulletins officiels publiés en PDF, au bilan des absences et retards, aux faits de suivi partagés par l\'école et au détail des paiements FCFA.',
  },
  {
    categorie: 'Finances',
    q: 'Comment sont gérés les paiements et la scolarité ?',
    r: 'Les montants sont gérés en FCFA entiers. Vous paramétrez les frais par niveau, enregistrez les paiements partiels ou complets ainsi que les remises, éditez des reçus PDF numérotés avec QR code et suivez les impayés classe par classe.',
  },
  {
    categorie: 'Sécurité',
    q: 'Les données de l\'établissement sont-elles sécurisées ?',
    r: 'Oui. Isolation multi-établissement en base de données, chiffrement HTTPS, double authentification (2FA TOTP), contrôle d\'accès côté serveur sur chaque requête et vérification cryptographique des PDF par QR code.',
  },
  {
    categorie: 'Pédagogie',
    q: 'Les coefficients officiels MESTFP 2024 sont-ils intégrés ?',
    r: 'Oui. Les 14 séries officielles (A1, A2, B, C, D, E, F1 à F4, EA, G1 à G3) et 57 matières du Bénin sont préchargées, avec la formule (Moy. interrogations + Devoir 1 + Devoir 2) / 3 et l\'isolation complète des examens blancs.',
  },
  {
    categorie: 'Assistant IA',
    q: 'ScolaBot peut-il divulguer des informations d\'autres élèves ?',
    r: 'Non. ScolaBot passe systématiquement par le moteur de permissions côté serveur. Un parent ne peut interroger que ses propres enfants, un enseignant uniquement ses classes affectées, et les données financières restent réservées aux comptes autorisés.',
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
    <div>
      <section className="bg-[#faf6f3] border-b border-[#ece3dd] py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
          <div className="lg:col-span-7 space-y-5">
            <div className="space-y-3">
              <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#FF6624]">FAQ</p>
              <h1 className="font-display text-3xl sm:text-5xl font-extrabold text-[#181b2e] tracking-[-0.03em] leading-tight">
                Questions fréquentes.
              </h1>
              <p className="text-base text-[#4e546d]">
                Tout ce qu&apos;il faut savoir sur le déploiement, la conformité MESTFP 2024, les paiements FCFA et la sécurité.
              </p>
            </div>

            <div className="max-w-md relative">
              <Search className="w-4 h-4 text-[#848aa3] absolute left-3.5 top-1/2 -translate-y-1/2" />
              <input
                type="text"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Filtrer par mot-clé (paiements, 2FA, parents...)"
                className="w-full pl-10 pr-4 py-2.5 rounded-lg bg-white border border-[#d6c8bf] text-sm text-[#181b2e] placeholder:text-[#848aa3] focus:outline-none focus:border-[#2329A8]"
              />
            </div>
          </div>

          <ParallaxBox speed={-0.14} className="lg:col-span-5">
            <figure className="scolaris-float group rounded-xl overflow-hidden border border-[#ded2ca] bg-white">
              <div className="overflow-hidden">
                <img
                  src="/images/benin-lycee-toffa.jpg"
                  alt="Lycée de Jeunes Filles Toffa 1er à Porto-Novo"
                  className="w-full h-52 object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                  loading="lazy"
                />
              </div>
              <figcaption className="px-4 py-2 text-[11px] text-[#5a607a] border-t border-[#ece3dd]">
                Lycée Toffa 1er · Porto-Novo, Bénin
              </figcaption>
            </figure>
          </ParallaxBox>
        </div>
      </section>

      <section className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        {filtered.length === 0 ? (
          <p className="text-sm text-[#5a607a] py-8">Aucune question ne correspond à « {search} ».</p>
        ) : (
          <div className="divide-y divide-[#ece3dd] border-t border-b border-[#ece3dd]">
            {filtered.map((item, idx) => {
              const isOpen = openIndex === idx;
              return (
                <ScrollReveal key={item.q} delay={idx * 55}>
                  <div>
                    <button
                      type="button"
                      onClick={() => setOpenIndex(isOpen ? null : idx)}
                      className="w-full py-5 text-left flex items-center justify-between gap-4"
                    >
                      <div>
                        <span className="text-[10px] font-bold uppercase tracking-wider text-[#FF6624]">
                          {item.categorie}
                        </span>
                        <p className="font-display text-base font-bold text-[#181b2e] mt-0.5">{item.q}</p>
                      </div>
                      <ChevronDown
                        className={cn(
                          'w-4 h-4 text-[#5a607a] transition-transform flex-shrink-0',
                          isOpen && 'rotate-180 text-[#2329A8]'
                        )}
                      />
                    </button>
                    {isOpen && (
                      <p className="pb-5 text-sm text-[#5a607a] leading-relaxed">{item.r}</p>
                    )}
                  </div>
                </ScrollReveal>
              );
            })}
          </div>
        )}

        <div className="mt-12 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
          <p className="text-sm text-[#5a607a]">Une question particulière sur votre établissement ?</p>
          <Link
            to="/contact"
            className="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#2329A8] hover:bg-[#1b2085] text-white text-sm font-semibold"
          >
            Contacter notre équipe
            <ArrowRight className="w-4 h-4" />
          </Link>
        </div>
      </section>
    </div>
  );
};
