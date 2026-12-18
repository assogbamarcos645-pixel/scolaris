import React from 'react';
import { Link } from 'react-router-dom';
import { ArrowRight, Check, Minus, MessageCircle } from 'lucide-react';
import { cn } from '../../utils/cn';

const FORMULES = [
  {
    nom: 'Gratuit / Démo',
    description: 'Environnement de test complet pour évaluer Scolaris avec votre équipe de direction.',
    prix: 'Gratuit',
    cadence: 'Session de démonstration',
    highlight: false,
    cta: 'Demander une démo',
    link: '/contact?motif=demo&formule=Gratuit+%2F+D%C3%A9mo',
    points: [
      'Accès test Direction, Enseignant, Parent et Élève',
      'Génération de bulletins PDF avec cachet & QR code',
      'Test de la pré-inscription en ligne et de ScolaBot',
      'Présentation guidée de 20 minutes',
    ],
  },
  {
    nom: 'Standard',
    description: 'Pour les écoles et collèges souhaitant digitaliser la scolarité, les notes et les bulletins.',
    prix: 'Sur devis',
    cadence: 'Forfait annuel en FCFA',
    highlight: false,
    cta: 'Demander un devis',
    link: '/contact?motif=devis&formule=Standard',
    points: [
      'Élèves, pré-inscriptions, import CSV & cartes A4',
      'Primaire CI–CM2 & 14 séries MESTFP 2024',
      'Saisie des notes sur mobile & examens blancs',
      'Bulletins PDF scellés + logo + QR code',
      'Appel numérique, absences & emploi du temps auto',
    ],
  },
  {
    nom: 'Professionnel',
    description: 'La plateforme complète : pédagogie, Mobile Money FCFA, RH vacations, parents & ScolaBot IA.',
    prix: 'Sur devis',
    cadence: 'Formule la plus choisie',
    highlight: true,
    cta: 'Demander un devis',
    link: '/contact?motif=devis&formule=Professionnel',
    points: [
      'Tout le pack Standard inclus',
      'Scolarité FCFA, Mobile Money (MTN, Moov, Celtiis)',
      'Dépenses, budget, RH vacations & état de paie PDF',
      'Portail Parents multi-enfants & Espace Élève PWA',
      'Assistant IA ScolaBot + Mode Conseil de Classe',
      'Double authentification 2FA & support WhatsApp',
    ],
  },
  {
    nom: 'Établissement',
    description: 'Pour les grands lycées et groupes scolaires multi-sites nécessitant un déploiement dédié.',
    prix: 'Sur devis',
    cadence: 'Accompagnement sur mesure',
    highlight: false,
    cta: 'Parler à un conseiller',
    link: '/contact?motif=devis&formule=%C3%89tablissement',
    points: [
      'Tout le pack Professionnel inclus',
      'Multi-établissements centralisé',
      'Import initial complet de vos listes Excel',
      'Formation sur site partout au Bénin',
      'Support prioritaire dédié',
    ],
  },
];

const MATRICE: Array<{ label: string; cols: [boolean, boolean, boolean, boolean] }> = [
  { label: 'Primaire CI–CM2 & 14 séries MESTFP 2024', cols: [true, true, true, true] },
  { label: 'Bulletins PDF scellés + cachet + QR code', cols: [true, true, true, true] },
  { label: 'Emploi du temps automatique & cahier de texte', cols: [true, true, true, true] },
  { label: 'Mobile Money FCFA, reçus PDF, dépenses & budget', cols: [false, false, true, true] },
  { label: 'RH Enseignants, vacations & état de paie PDF', cols: [false, false, true, true] },
  { label: 'Espace Parents multi-enfants & Espace Élève PWA', cols: [true, false, true, true] },
  { label: 'Assistant IA ScolaBot connecté aux données', cols: [true, false, true, true] },
  { label: 'Multi-établissements & formation sur site Bénin', cols: [false, false, false, true] },
];

export const TarifsPage: React.FC = () => {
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
              <span>Tarification claire en FCFA · Sans frais cachés</span>
            </div>
            <h1 className="font-display text-3xl sm:text-5xl font-extrabold tracking-[-0.03em] leading-[1.08] text-white">
              Des formules pensées pour{' '}
              <span className="bg-gradient-to-r from-[#7dd3fc] via-[#fde68a] to-[#EE9B29] bg-clip-text text-transparent">
                chaque taille d&apos;école.
              </span>
            </h1>
            <p className="text-[15.5px] text-white/75 leading-relaxed max-w-2xl">
              Que vous dirigiez une école primaire, un collège privé ou un grand lycée au Bénin,
              l&apos;accompagnement inclut le paramétrage, l&apos;import de vos listes Excel et la
              formation de votre équipe.
            </p>
          </div>

          <div className="lg:col-span-5">
            <figure className="rounded-3xl overflow-hidden border border-white/15 bg-white/5 scolaris-elev-mockup">
              <img
                src="/images/benin-lycee-coulibaly.jpg"
                alt="Lycée technique au Bénin"
                className="w-full h-60 object-cover"
              />
            </figure>
          </div>
        </div>
      </section>

      {/* Cartes Formules */}
      <section className="py-16 lg:py-24 bg-[#f6f8fc] dark:bg-[#0f142e]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 items-stretch">
            {FORMULES.map((f) => (
              <div
                key={f.nom}
                className={cn(
                  'rounded-3xl p-7 flex flex-col transition-transform hover:-translate-y-1',
                  f.highlight
                    ? 'bg-[#16206b] text-white scolaris-elev-mockup'
                    : 'bg-white dark:bg-[#141a3a] text-[#181b2e] dark:text-white scolaris-elev-card'
                )}
              >
                <div className="flex items-center justify-between gap-2">
                  <h2 className="font-display text-xl font-extrabold">{f.nom}</h2>
                  {f.highlight && (
                    <span className="px-2.5 py-1 rounded-full bg-[#EE9B29] text-[#090d2e] text-[10px] font-extrabold uppercase">
                      Populaire
                    </span>
                  )}
                </div>

                <p
                  className={cn(
                    'mt-2.5 text-[13px] leading-relaxed',
                    f.highlight ? 'text-white/75' : 'text-[#5a607a] dark:text-[#b4bddf]'
                  )}
                >
                  {f.description}
                </p>

                <div className="mt-6 pb-5 border-b border-current/10">
                  <p className="font-display text-3xl font-extrabold">{f.prix}</p>
                  <p
                    className={cn(
                      'mt-1 text-xs font-medium',
                      f.highlight ? 'text-[#93c5fd]' : 'text-[#5a607a] dark:text-[#94a0c6]'
                    )}
                  >
                    {f.cadence}
                  </p>
                </div>

                <ul className="mt-5 space-y-3 flex-1">
                  {f.points.map((pt) => (
                    <li key={pt} className="flex items-start gap-2.5 text-[13px]">
                      <Check
                        className={cn(
                          'w-4 h-4 mt-0.5 flex-shrink-0',
                          f.highlight ? 'text-[#EE9B29]' : 'text-[#2329A8] dark:text-[#93c5fd]'
                        )}
                      />
                      <span className={f.highlight ? 'text-white/90' : ''}>{pt}</span>
                    </li>
                  ))}
                </ul>

                <Link
                  to={f.link}
                  className={cn(
                    'mt-7 w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full text-xs font-bold transition-colors',
                    f.highlight
                      ? 'bg-[#EE9B29] hover:bg-[#e08d1c] text-[#090d2e]'
                      : 'bg-[#2329A8] hover:bg-[#1b2085] text-white'
                  )}
                >
                  {f.cta}
                  <ArrowRight className="w-3.5 h-3.5" />
                </Link>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* Tableau comparatif des formules */}
      <section className="py-16 lg:py-24 bg-white dark:bg-[#0b0e20]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center max-w-2xl mx-auto mb-12">
            <h2 className="font-display text-3xl sm:text-4xl font-extrabold text-[#181b2e] dark:text-white">
              Comparer les <span className="scolaris-highlight">formules.</span>
            </h2>
          </div>

          <div className="overflow-x-auto rounded-3xl bg-white dark:bg-[#141a3a] scolaris-elev-card">
            <table className="w-full text-sm text-left">
              <thead>
                <tr className="border-b border-[#edf0f7] dark:border-[#232b57] text-xs uppercase tracking-wider text-[#5a607a] dark:text-[#93c5fd]">
                  <th className="p-5">Fonctionnalité</th>
                  <th className="p-5 text-center">Démo</th>
                  <th className="p-5 text-center">Standard</th>
                  <th className="p-5 text-center text-[#2329A8] dark:text-[#EE9B29]">Professionnel</th>
                  <th className="p-5 text-center">Établissement</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[#f2f4fa] dark:divide-[#202752]">
                {MATRICE.map((row) => (
                  <tr key={row.label}>
                    <td className="p-5 font-medium text-[#181b2e] dark:text-white">{row.label}</td>
                    {row.cols.map((ok, idx) => (
                      <td key={idx} className="p-5 text-center">
                        {ok ? (
                          <span className="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#eef2ff] dark:bg-[#1d275c] text-[#2329A8] dark:text-[#93c5fd]">
                            <Check className="w-3.5 h-3.5" />
                          </span>
                        ) : (
                          <Minus className="w-4 h-4 text-[#cbd5e1] dark:text-[#3b4470] mx-auto" />
                        )}
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          <div className="mt-10 text-center">
            <a
              href="https://wa.me/2290197000001?text=Bonjour%20Scolaris%20B%C3%A9nin%2C%20je%20souhaite%20recevoir%20un%20devis%20en%20FCFA%20pour%20mon%20%C3%A9tablissement."
              target="_blank"
              rel="noreferrer"
              className="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full bg-[#25D366] hover:bg-[#1fb857] text-white text-sm font-bold transition-colors scolaris-elev-pill"
            >
              <MessageCircle className="w-4 h-4" />
              Recevoir un devis rapide sur WhatsApp (+229)
            </a>
          </div>
        </div>
      </section>
    </div>
  );
};
