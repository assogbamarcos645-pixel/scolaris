import React from 'react';
import { Link } from 'react-router-dom';
import { ArrowRight, Check, MessageCircle } from 'lucide-react';

const ENGAGEMENTS = [
  {
    numero: '01',
    titre: 'Rigueur académique Bénin',
    texte:
      'Respect strict des grilles officielles (Primaire CI–CM2, arrêté n°029/MESTFP du 6 mai 2024), formules de moyennes vérifiées et snapshots figés dès la publication.',
  },
  {
    numero: '02',
    titre: 'Clarté financière en FCFA',
    texte:
      'Tout est géré en FCFA entiers avec Mobile Money (MTN, Moov, Celtiis), reçus PDF numérotés, suivi des dépenses, budget et états de paie des vacations.',
  },
  {
    numero: '03',
    titre: 'Sécurité et cloisonnement',
    texte:
      'Isolation multi-établissement en base de données, contrôle d\'accès fin par rôle, 2FA TOTP et signature par QR code vérifiable de chaque document PDF.',
  },
  {
    numero: '04',
    titre: 'Pensé pour le terrain',
    texte:
      'Conçu pour tourner avec fluidité au secrétariat sur ordinateur comme sur le téléphone d\'un enseignant, d\'un parent ou d\'un élève, même sur réseau mobile.',
  },
];

const COMPARATIF = [
  {
    domaine: 'Calcul des bulletins',
    sans: 'Tableurs manuels fragiles, risque d\'erreur sur les coefficients par série, plusieurs jours de saisie.',
    avec: 'Grille MESTFP 2024 préchargée (14 séries + Primaire), Conseil de Classe et bulletins PDF scellés.',
  },
  {
    domaine: 'Recouvrement & Budget FCFA',
    sans: 'Carnets papier, difficulté à suivre les impayés par classe, dépenses et vacations non centralisées.',
    avec: 'Échéanciers FCFA, Mobile Money, journal de caisse, suivi budget vs dépenses et paie des vacations.',
  },
  {
    domaine: 'Suivi parental & élève',
    sans: 'Les parents découvrent les absences ou les difficultés scolaires seulement en fin de trimestre.',
    avec: 'Portail parent multi-enfants, espace élève PWA, cahier de texte, alertes et bulletins en direct.',
  },
  {
    domaine: 'Authenticité des pièces',
    sans: 'Certificats et attestations facilement imitables sans moyen simple de contrôle externe.',
    avec: 'Chaque PDF porte le logo de votre école, son cachet numérique et un QR code vérifiable en ligne.',
  },
];

export const AProposPage: React.FC = () => {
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

        <div className="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24 space-y-10">
          <div className="max-w-3xl space-y-5">
            <div className="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-white/[0.08] border border-white/20 text-xs font-semibold text-[#EE9B29]">
              <span>À propos de Scolaris Bénin</span>
            </div>
            <h1 className="font-display text-3xl sm:text-5xl font-extrabold tracking-[-0.03em] leading-[1.08] text-white">
              Construire un outil sérieux pour{' '}
              <span className="bg-gradient-to-r from-[#7dd3fc] via-[#fde68a] to-[#EE9B29] bg-clip-text text-transparent">
                les écoles du Bénin.
              </span>
            </h1>
            <p className="text-[15.5px] text-white/75 leading-relaxed">
              Scolaris est né d&apos;un constat simple sur le terrain : la plupart des écoles
              primaires, collèges et lycées jonglent encore entre cahiers papier, fichiers Excel
              isolés et logiciels étrangers inadaptés aux règles officielles béninoises.
            </p>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-12 gap-5">
            <figure className="md:col-span-7 rounded-3xl overflow-hidden border border-white/15 bg-white/5 scolaris-elev-mockup">
              <img
                src="/images/benin-eleves-uniforme-1.jpg"
                alt="Élèves béninois en uniforme kaki"
                className="w-full h-64 sm:h-72 object-cover"
                loading="lazy"
              />
              <figcaption className="px-5 py-2.5 text-xs text-white/70 bg-black/25">
                Élèves en uniforme · République du Bénin
              </figcaption>
            </figure>
            <figure className="md:col-span-5 rounded-3xl overflow-hidden border border-white/15 bg-white/5 scolaris-elev-mockup">
              <img
                src="/images/benin-notre-dame-cotonou.jpg"
                alt="Établissement scolaire à Cotonou, Bénin"
                className="w-full h-64 sm:h-72 object-cover"
                loading="lazy"
              />
              <figcaption className="px-5 py-2.5 text-xs text-white/70 bg-black/25">
                Établissement secondaire · Cotonou, Bénin
              </figcaption>
            </figure>
          </div>
        </div>
      </section>

      {/* Nos 4 engagements */}
      <section className="py-16 lg:py-24 bg-[#f6f8fc] dark:bg-[#0f142e]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="max-w-2xl mb-12">
            <p className="text-[11.5px] font-bold uppercase tracking-[0.14em] text-[#2329A8] dark:text-[#93c5fd]">
              Nos engagements
            </p>
            <h2 className="mt-2 font-display text-3xl sm:text-4xl font-extrabold text-[#181b2e] dark:text-white">
              Une ingénierie pensée pour <span className="scolaris-highlight">durer.</span>
            </h2>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            {ENGAGEMENTS.map((e) => (
              <div
                key={e.numero}
                className="rounded-2xl bg-white dark:bg-[#141a3a] p-7 scolaris-elev-card"
              >
                <span className="font-display text-3xl font-extrabold text-[#2329A8] dark:text-[#93c5fd]">
                  {e.numero}
                </span>
                <h3 className="mt-3 font-display text-lg font-bold text-[#181b2e] dark:text-white">
                  {e.titre}
                </h3>
                <p className="mt-2 text-[13.5px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
                  {e.texte}
                </p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* Avant / Après Scolaris */}
      <section className="py-16 lg:py-24 bg-white dark:bg-[#0b0e20]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="max-w-2xl mb-12">
            <p className="text-[11.5px] font-bold uppercase tracking-[0.14em] text-[#2329A8] dark:text-[#93c5fd]">
              Ce que nous changeons
            </p>
            <h2 className="mt-2 font-display text-3xl sm:text-4xl font-extrabold text-[#181b2e] dark:text-white">
              Remplacer le papier et Excel par <span className="scolaris-highlight">un seul outil.</span>
            </h2>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            {COMPARATIF.map((row) => (
              <div
                key={row.domaine}
                className="rounded-3xl bg-[#f6f8fc] dark:bg-[#141a3a] p-7 space-y-4 scolaris-elev-card"
              >
                <h3 className="font-display text-lg font-extrabold text-[#181b2e] dark:text-white">
                  {row.domaine}
                </h3>
                <div className="p-4 rounded-2xl bg-white dark:bg-[#1b2042] text-[13.5px] text-[#5a607a] dark:text-[#b4bddf]">
                  <p className="text-[10.5px] font-bold uppercase tracking-wider text-[#c2410c] dark:text-[#fb923c] mb-1">
                    Avant
                  </p>
                  {row.sans}
                </div>
                <div className="p-4 rounded-2xl bg-[#16206b] text-white text-[13.5px]">
                  <p className="inline-flex items-center gap-1.5 text-[10.5px] font-bold uppercase tracking-wider text-[#EE9B29] mb-1">
                    <Check className="w-3.5 h-3.5" />
                    Avec Scolaris
                  </p>
                  <p className="text-white/90">{row.avec}</p>
                </div>
              </div>
            ))}
          </div>

          <div className="mt-14 flex flex-wrap items-center justify-center gap-4">
            <a
              href="https://wa.me/2290197000001?text=Bonjour%20Scolaris%20B%C3%A9nin%2C%20je%20souhaite%20discuter%20avec%20votre%20%C3%A9quipe."
              target="_blank"
              rel="noreferrer"
              className="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-[#25D366] hover:bg-[#1fb857] text-white text-sm font-bold transition-colors scolaris-elev-pill"
            >
              <MessageCircle className="w-4 h-4" />
              Parler à l&apos;équipe sur WhatsApp
            </a>
            <Link
              to="/contact?motif=demo"
              className="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-[#2329A8] hover:bg-[#1b2085] text-white text-sm font-bold transition-colors scolaris-elev-pill"
            >
              Planifier une démonstration
              <ArrowRight className="w-4 h-4" />
            </Link>
          </div>
        </div>
      </section>
    </div>
  );
};
