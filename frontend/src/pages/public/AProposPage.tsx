import React from 'react';
import { Link } from 'react-router-dom';
import { ArrowRight, Check } from 'lucide-react';
import { ScrollReveal, ParallaxBox, ScrollScaleFrame } from '../../components/ui/ScrollEffects';

const ENGAGEMENTS = [
  {
    numero: '01',
    titre: 'Rigueur académique',
    texte: 'Respect strict des grilles officielles (arrêté n°029/MESTFP du 6 mai 2024), formules de moyennes vérifiées et snapshots figés dès la publication.',
  },
  {
    numero: '02',
    titre: 'Clarté financière en FCFA',
    texte: 'Aucun montant flottant : tout est géré en FCFA entiers avec reçus numérotés, suivi des remises et état des impayés classe par classe.',
  },
  {
    numero: '03',
    titre: 'Sécurité et cloisonnement',
    texte: 'Isolation multi-établissement en base de données, contrôle d\'accès fin par rôle, 2FA TOTP et signature par QR code de chaque PDF.',
  },
  {
    numero: '04',
    titre: 'Usage terrain',
    texte: 'Conçue pour fonctionner aussi bien au secrétariat sur ordinateur que sur le smartphone d\'un enseignant ou d\'un parent.',
  },
];

const COMPARATIF = [
  {
    domaine: 'Calcul des bulletins',
    sans: 'Tableurs manuels fragiles, risque d\'erreur sur les coefficients par série, plusieurs jours de saisie.',
    avec: 'Grille MESTFP 2024 préchargée (14 séries, 57 matières), génération en lot et snapshot immuable.',
  },
  {
    domaine: 'Recouvrement des frais',
    sans: 'Carnets papier, difficulté à connaître le reste à payer exact par classe, reçus non vérifiables.',
    avec: 'Échéanciers FCFA, journal de caisse temps réel, relances ciblées et reçus PDF avec QR code.',
  },
  {
    domaine: 'Suivi parental',
    sans: 'Les parents découvrent les absences ou les difficultés scolaires seulement en fin de trimestre.',
    avec: 'Portail parent multi-enfants, alertes au seuil d\'absences et bulletins publiés accessibles immédiatement.',
  },
  {
    domaine: 'Authenticité des pièces',
    sans: 'Certificats et attestations facilement imitables sans moyen simple de contrôle externe.',
    avec: 'Chaque PDF porte le logo du collège et un QR code vérifiable publiquement sans compte.',
  },
];

export const AProposPage: React.FC = () => {
  return (
    <div>
      {/* En-tête éditorial clair + visuels terrain */}
      <section className="bg-[#faf6f3] border-b border-[#ece3dd] py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
          <div className="max-w-3xl space-y-4">
            <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#FF6624]">À propos</p>
            <h1 className="font-display text-3xl sm:text-5xl font-extrabold text-[#181b2e] tracking-[-0.03em] leading-tight">
              Construire un outil sérieux pour les établissements scolaires du Bénin.
            </h1>
            <p className="text-base text-[#4e546d] leading-relaxed">
              Scolaris est née d&apos;un constat simple sur le terrain : la plupart des collèges et lycées jonglent encore entre cahiers papier, fichiers Excel isolés et outils étrangers inadaptés aux règles officielles locales.
            </p>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-12 gap-5">
            <ParallaxBox speed={-0.12} className="md:col-span-7">
              <figure className="group rounded-2xl overflow-hidden border border-[#ded2ca] bg-white transition-transform duration-300 hover:-translate-y-1">
                <div className="overflow-hidden">
                  <img
                    src="/images/benin-eleves-uniforme-1.jpg"
                    alt="Élèves béninois en uniforme kaki traversant le lac Nokoué vers leur école"
                    className="w-full h-64 sm:h-72 object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                    loading="lazy"
                  />
                </div>
                <figcaption className="px-4 py-2 text-[11px] text-[#5a607a] border-t border-[#ece3dd]">
                  Élèves en uniforme · Lac Nokoué / Ganvié, Bénin
                </figcaption>
              </figure>
            </ParallaxBox>
            <ParallaxBox speed={0.14} className="md:col-span-5">
              <figure className="group rounded-2xl overflow-hidden border border-[#ded2ca] bg-white transition-transform duration-300 hover:-translate-y-1">
                <div className="overflow-hidden">
                  <img
                    src="/images/benin-notre-dame-cotonou.jpg"
                    alt="Collège privé Cours Secondaire Notre-Dame des Apôtres à Gbégamey, Cotonou"
                    className="w-full h-64 sm:h-72 object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                    loading="lazy"
                  />
                </div>
                <figcaption className="px-4 py-2 text-[11px] text-[#5a607a] border-t border-[#ece3dd]">
                  Collège privé Notre-Dame des Apôtres · Gbégamey, Cotonou
                </figcaption>
              </figure>
            </ParallaxBox>
          </div>
        </div>
      </section>

      {/* Mission & Vision en 2 colonnes à filets */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 border-b border-[#ece3dd]">
        <div className="grid grid-cols-1 md:grid-cols-2 gap-12">
          <ScrollReveal direction="left" className="space-y-3">
            <p className="text-xs font-bold uppercase tracking-[0.12em] text-[#2329A8]">Notre mission</p>
            <h2 className="font-display text-2xl font-extrabold text-[#181b2e]">
              Rendre le pilotage quotidien simple, fiable et traçable.
            </h2>
            <p className="text-sm text-[#5a607a] leading-relaxed">
              Permettre au directeur, au censeur, au surveillant et aux enseignants de consacrer leur énergie à la réussite des élèves plutôt qu&apos;aux recalculs manuels, aux recherches de dossiers et aux relances dispersées.
            </p>
          </ScrollReveal>

          <ScrollReveal direction="right" delay={120} className="space-y-3">
            <p className="text-xs font-bold uppercase tracking-[0.12em] text-[#2329A8]">Notre vision</p>
            <h2 className="font-display text-2xl font-extrabold text-[#181b2e]">
              Des établissements connectés, transparents et souverains sur leurs données.
            </h2>
            <p className="text-sm text-[#5a607a] leading-relaxed">
              Généraliser les bulletins et certificats vérifiables par QR code, la transparence financière en FCFA et l&apos;aide à la décision assistée par IA (ScolaBot) dans le respect strict de la vie privée de chaque élève.
            </p>
          </ScrollReveal>
        </div>
      </section>

      {/* Problèmes résolus — Tableau sobre Avant / Avec Scolaris */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 border-b border-[#ece3dd] space-y-8">
        <div className="max-w-2xl space-y-2">
          <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#FF6624]">Problèmes résolus</p>
          <h2 className="font-display text-2xl sm:text-3xl font-extrabold text-[#181b2e] tracking-[-0.02em]">
            Ce que Scolaris remplace concrètement dans un collège.
          </h2>
        </div>

        <ScrollScaleFrame>
          <div className="border border-[#ece3dd] rounded-xl overflow-hidden">
            <div className="hidden md:grid md:grid-cols-12 bg-[#faf6f3] border-b border-[#ece3dd] text-[11px] font-bold uppercase tracking-wider text-[#5a607a] px-6 py-3">
              <div className="col-span-3">Domaine</div>
              <div className="col-span-4">Gestion classique</div>
              <div className="col-span-5">Avec Scolaris</div>
            </div>
            <div className="divide-y divide-[#ece3dd]">
              {COMPARATIF.map((row) => (
                <div key={row.domaine} className="grid grid-cols-1 md:grid-cols-12 gap-4 px-6 py-5 text-sm">
                  <div className="md:col-span-3 font-display font-bold text-[#181b2e]">{row.domaine}</div>
                  <div className="md:col-span-4 text-xs text-[#7c746e] leading-relaxed">{row.sans}</div>
                  <div className="md:col-span-5 text-xs text-[#181b2e] font-medium leading-relaxed flex items-start gap-2">
                    <Check className="w-4 h-4 text-[#2329A8] flex-shrink-0 mt-0.5" />
                    <span>{row.avec}</span>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </ScrollScaleFrame>
      </section>

      {/* Valeurs */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 space-y-8">
        <div className="max-w-2xl space-y-2">
          <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#FF6624]">Nos valeurs</p>
          <h2 className="font-display text-2xl sm:text-3xl font-extrabold text-[#181b2e] tracking-[-0.02em]">
            Quatre principes qui guident chaque fonctionnalité.
          </h2>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
          {ENGAGEMENTS.map((e, idx) => (
            <ScrollReveal key={e.numero} delay={idx * 70}>
              <div className="border-t-2 border-[#2329A8] pt-4 space-y-2">
                <span className="font-mono text-xs font-bold text-[#FF6624]">{e.numero}</span>
                <h3 className="font-display text-base font-bold text-[#181b2e]">{e.titre}</h3>
                <p className="text-xs text-[#5a607a] leading-relaxed">{e.texte}</p>
              </div>
            </ScrollReveal>
          ))}
        </div>

        <div className="pt-8 flex flex-wrap gap-3">
          <Link
            to="/contact?motif=demo"
            className="inline-flex items-center gap-2 px-6 py-3 rounded-lg bg-[#2329A8] hover:bg-[#1b2085] text-white text-sm font-semibold transition-colors"
          >
            Planifier une démonstration
            <ArrowRight className="w-4 h-4" />
          </Link>
          <Link
            to="/fonctionnalites"
            className="px-6 py-3 rounded-lg border border-[#d6c8bf] hover:bg-[#faf6f3] text-[#181b2e] text-sm font-semibold transition-colors"
          >
            Explorer les fonctionnalités
          </Link>
        </div>
      </section>
    </div>
  );
};
