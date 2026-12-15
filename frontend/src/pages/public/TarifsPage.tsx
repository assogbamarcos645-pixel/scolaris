import React from 'react';
import { Link } from 'react-router-dom';
import { ArrowRight, Check, Minus } from 'lucide-react';
import { cn } from '../../utils/cn';
import { ScrollReveal, ParallaxBox, ScrollScaleFrame } from '../../components/ui/ScrollEffects';

const FORMULES = [
  {
    nom: 'Gratuit / Démo',
    description: 'Environnement de test complet pour évaluer la plateforme avec votre direction.',
    prix: 'Gratuit',
    cadence: 'Session de démonstration',
    highlight: false,
    cta: 'Demander une démo',
    link: '/contact?motif=demo&formule=Gratuit+%2F+D%C3%A9mo',
    points: [
      'Accès test Direction, Enseignant et Parent',
      'Génération de bulletins PDF avec QR code',
      'Test de ScolaBot en conditions réelles',
      'Présentation guidée de 30 minutes',
    ],
  },
  {
    nom: 'Standard',
    description: 'Pour les collèges souhaitant structurer la scolarité, les notes et les bulletins.',
    prix: 'Sur devis',
    cadence: 'Facturation annuelle en FCFA',
    highlight: false,
    cta: 'Demander un devis',
    link: '/contact?motif=devis&formule=Standard',
    points: [
      'Élèves, classes, inscriptions et réinscriptions',
      'Grille MESTFP 2024 (14 séries, 57 matières)',
      'Saisie des notes et examens blancs isolés',
      'Bulletins PDF scellés + logo + QR code',
      'Appel de classe, absences et certificats PDF',
    ],
  },
  {
    nom: 'Professionnel',
    description: 'La plateforme complète : pédagogie, comptabilité FCFA, espace parents et ScolaBot.',
    prix: 'Sur devis',
    cadence: 'Formule la plus choisie',
    highlight: true,
    cta: 'Demander un devis',
    link: '/contact?motif=devis&formule=Professionnel',
    points: [
      'Tout le pack Standard inclus',
      'Finances FCFA, échéanciers, reçus PDF et relances',
      'Portail Parents multi-enfants temps réel',
      'Tous les rôles : Censeur, Surveillant, Préfet',
      'Assistant IA ScolaBot + exports PDF & CSV',
      'Double authentification 2FA incluse',
    ],
  },
  {
    nom: 'Établissement',
    description: 'Pour les grands lycées et groupes scolaires nécessitant un déploiement dédié.',
    prix: 'Sur devis',
    cadence: 'Accompagnement sur mesure',
    highlight: false,
    cta: 'Parler à un conseiller',
    link: '/contact?motif=devis&formule=%C3%89tablissement',
    points: [
      'Tout le pack Professionnel inclus',
      'Multi-établissements centralisé',
      'Import initial de vos listes d\'élèves',
      'Formation sur site de vos équipes',
      'Hébergement dédié et support prioritaire',
    ],
  },
];

const MATRICE: Array<{ label: string; cols: [boolean, boolean, boolean, boolean] }> = [
  { label: 'Grille MESTFP 2024 (14 séries, 57 matières)', cols: [true, true, true, true] },
  { label: 'Bulletins PDF scellés avec logo & QR code', cols: [true, true, true, true] },
  { label: 'Vie scolaire, absences et faits de conduite', cols: [true, true, true, true] },
  { label: 'Finances FCFA, impayés, reçus PDF & relances', cols: [false, false, true, true] },
  { label: 'Espace Parents multi-enfants', cols: [false, false, true, true] },
  { label: 'Assistant IA ScolaBot connecté aux données', cols: [true, false, true, true] },
  { label: 'Multi-établissements & formation sur site', cols: [false, false, false, true] },
];

export const TarifsPage: React.FC = () => {
  return (
    <div>
      <section className="bg-[#faf6f3] border-b border-[#ece3dd] py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
          <div className="lg:col-span-7 space-y-3">
            <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#FF6624]">Tarifs &amp; Devis</p>
            <h1 className="font-display text-3xl sm:text-5xl font-extrabold text-[#181b2e] tracking-[-0.03em] leading-tight">
              Une tarification claire en FCFA, adaptée à votre effectif.
            </h1>
            <p className="text-base text-[#4e546d] leading-relaxed">
              Évaluez la plateforme gratuitement sur un établissement de démonstration, puis recevez un devis transparent calibré sur votre nombre d&apos;élèves et les modules retenus.
            </p>
          </div>
          <ParallaxBox speed={-0.14} className="lg:col-span-5">
            <figure className="scolaris-float group rounded-xl overflow-hidden border border-[#ded2ca] bg-white">
              <div className="overflow-hidden">
                <img
                  src="/images/benin-lycee-houffon-1.jpg"
                  alt="Lycée Houffon Foyer des Jeunes Filles d'Abomey, Bénin"
                  className="w-full h-56 object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                  loading="lazy"
                />
              </div>
              <figcaption className="px-4 py-2 text-[11px] text-[#5a607a] border-t border-[#ece3dd]">
                Lycée Houffon · Abomey, Zou, Bénin
              </figcaption>
            </figure>
          </ParallaxBox>
        </div>
      </section>

      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-16">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 items-stretch">
          {FORMULES.map((f, idx) => (
            <ScrollReveal key={f.nom} delay={idx * 70} className="flex">
              <div
                className={cn(
                  'w-full rounded-xl p-6 flex flex-col justify-between border',
                  f.highlight
                    ? 'border-[#2329A8] bg-[#faf6f3] ring-1 ring-[#2329A8]'
                    : 'border-[#ece3dd] bg-white'
                )}
              >
              <div className="space-y-4">
                <div className="flex items-center justify-between gap-2">
                  <h2 className="font-display text-lg font-extrabold text-[#181b2e]">{f.nom}</h2>
                  {f.highlight && (
                    <span className="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide bg-[#FF6624] text-white">
                      Recommandé
                    </span>
                  )}
                </div>
                <p className="text-xs text-[#5a607a] leading-relaxed">{f.description}</p>
                <div className="py-3 border-y border-[#ece3dd]">
                  <p className="font-display text-2xl font-extrabold text-[#2329A8]">{f.prix}</p>
                  <p className="text-[11px] text-[#7c746e]">{f.cadence}</p>
                </div>
                <ul className="space-y-2">
                  {f.points.map((pt) => (
                    <li key={pt} className="flex items-start gap-2 text-xs text-[#181b2e]">
                      <Check className="w-3.5 h-3.5 text-[#2329A8] flex-shrink-0 mt-0.5" />
                      <span>{pt}</span>
                    </li>
                  ))}
                </ul>
              </div>

              <div className="pt-6">
                <Link
                  to={f.link}
                  className={cn(
                    'w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-lg text-xs font-semibold transition-colors',
                    f.highlight
                      ? 'bg-[#2329A8] hover:bg-[#1b2085] text-white'
                      : 'border border-[#d6c8bf] bg-white hover:bg-[#faf6f3] text-[#181b2e]'
                  )}
                >
                  {f.cta}
                  <ArrowRight className="w-3.5 h-3.5" />
                </Link>
              </div>
              </div>
            </ScrollReveal>
          ))}
        </div>

        {/* Matrice comparative B2B */}
        <ScrollScaleFrame className="space-y-4">
          <h2 className="font-display text-xl font-extrabold text-[#181b2e]">
            Comparatif détaillé des formules
          </h2>
          <div className="overflow-x-auto border border-[#ece3dd] rounded-xl">
            <table className="w-full text-left text-xs">
              <thead className="bg-[#faf6f3] border-b border-[#ece3dd] text-[#5a607a]">
                <tr>
                  <th className="py-3.5 px-5 font-semibold">Module / Capacité</th>
                  <th className="py-3.5 px-4 font-semibold text-center">Démo</th>
                  <th className="py-3.5 px-4 font-semibold text-center">Standard</th>
                  <th className="py-3.5 px-4 font-semibold text-center text-[#2329A8]">Professionnel</th>
                  <th className="py-3.5 px-4 font-semibold text-center">Établissement</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[#ece3dd]">
                {MATRICE.map((row) => (
                  <tr key={row.label} className="bg-white">
                    <td className="py-3.5 px-5 font-medium text-[#181b2e]">{row.label}</td>
                    {row.cols.map((included, i) => (
                      <td key={i} className="py-3.5 px-4 text-center">
                        {included ? (
                          <Check className="w-4 h-4 text-[#2329A8] mx-auto" />
                        ) : (
                          <Minus className="w-4 h-4 text-[#d6c8bf] mx-auto" />
                        )}
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </ScrollScaleFrame>
      </section>
    </div>
  );
};
