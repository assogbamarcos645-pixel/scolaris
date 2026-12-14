import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import {
  ArrowRight,
  CheckCircle2,
  GraduationCap,
  CreditCard,
  FileText,
  Users,
  Bot,
  ShieldCheck,
  BarChart3,
  CalendarCheck,
  Sparkles,
  ChevronDown,
  Quote,
} from 'lucide-react';
import { cn } from '../../utils/cn';

const MODULES_APERCUS = [
  {
    titre: 'Pédagogie & Bulletins MESTFP',
    description: 'Calcul automatique des moyennes selon les 14 séries officielles et 57 matières du Bénin, snapshots figés et QR code anti-fraude.',
    icon: <FileText className="w-5 h-5 text-[#355CF5]" />,
  },
  {
    titre: 'Finances & Recouvrement FCFA',
    description: 'Suivi des frais par tranche, remises, impayés par classe, journal de caisse, reçus PDF officiels et relances automatisées.',
    icon: <CreditCard className="w-5 h-5 text-[#FF6624]" />,
  },
  {
    titre: 'Vie scolaire & Discipline',
    description: 'Appel de classe rapide, suivi des absences et retards, alertes parents au franchissement de seuil et chronologie des faits.',
    icon: <CalendarCheck className="w-5 h-5 text-[#EE9B29]" />,
  },
  {
    titre: 'Espace Parents temps réel',
    description: 'Un seul compte multi-enfants pour consulter les bulletins publiés, les absences, le solde de scolarité et les notifications.',
    icon: <Users className="w-5 h-5 text-[#2329A8]" />,
  },
  {
    titre: 'Tableaux de bord décisionnels',
    description: 'KPIs en temps réel pour le directeur, le censeur et le surveillant avec exports PDF A4 et CSV compatibles Excel.',
    icon: <BarChart3 className="w-5 h-5 text-[#355CF5]" />,
  },
  {
    titre: 'ScolaBot — Assistant IA connecté',
    description: 'Posez une question en langage naturel sur vos moyennes, impayés, effectifs ou révisions avec contrôle strict des permissions.',
    icon: <Bot className="w-5 h-5 text-[#FF6624]" />,
  },
];

const AVANTAGES = [
  {
    titre: 'Gain de temps administratif',
    texte: 'Divisez par 5 le temps de préparation des bulletins, des certificats de scolarité et des états financiers de fin de trimestre.',
  },
  {
    titre: 'Transparence financière totale',
    texte: 'Chaque paiement FCFA génère un reçu numéroté avec QR code ; les impayés sont visibles classe par classe en un clic.',
  },
  {
    titre: 'Organisation fidèle aux collèges',
    texte: 'Gère nativement Directeur, Directeur adjoint, Censeur, Surveillant général, Préfet de discipline, Enseignants et Parents.',
  },
  {
    titre: 'Zéro falsification documentaire',
    texte: 'Tous les bulletins, certificats, attestations, cartes scolaires et reçus portent un QR code vérifiable publiquement.',
  },
];

const TEMOIGNAGES = [
  {
    citation: 'Avant Scolaris, la sortie des bulletins de nos 18 classes prenait deux semaines. Aujourd\'hui tout est calculé selon les coefficients officiels 2024 et imprimé en une journée.',
    auteur: 'M. Kossi A.',
    poste: 'Directeur de Collège privé — Cotonou',
  },
  {
    citation: 'La séparation des rôles entre censeur, surveillant et comptabilité nous a permis de sécuriser nos données tout en responsabilisant chaque membre de l\'équipe.',
    auteur: 'Mme Nadège H.',
    poste: 'Censeur — Abomey-Calavi',
  },
  {
    citation: 'Je reçois les bulletins et le suivi des absences de mes deux enfants sur mon téléphone, et je vois exactement ce qu\'il reste à régler en FCFA.',
    auteur: 'M. Serge D.',
    poste: 'Parent d\'élèves — Porto-Novo',
  },
];

const FAQ_APERCUS = [
  {
    q: 'Comment fonctionne la plateforme Scolaris ?',
    r: 'Scolaris est accessible depuis n\'importe quel ordinateur ou smartphone connecté à Internet. Chaque membre de l\'établissement (direction, censeur, surveillant, enseignant, parent) dispose d\'un accès sécurisé adapté à son rôle.',
  },
  {
    q: 'Scolaris respecte-t-il les coefficients officiels du Bénin ?',
    r: 'Oui. La plateforme intègre nativement l\'arrêté MESTFP 2024 avec les 14 séries (A1, A2, B, C, D, E, F1 à F4, EA, G1 à G3) et 57 matières, ainsi que la formule officielle (Moy. interros + Devoir 1 + Devoir 2) / 3.',
  },
  {
    q: 'Les données de notre établissement sont-elles sécurisées ?',
    r: 'Oui. Chaque établissement est strictement isolé, les connexions sont chiffrées en HTTPS, l\'authentification à deux facteurs (2FA) est disponible et chaque document PDF est protégé par un QR code vérifiable.',
  },
  {
    q: 'Peut-on tester Scolaris avant de s\'engager ?',
    r: 'Tout à fait. Vous pouvez demander une démonstration guidée gratuite avec votre propre structure de classes via notre page Contact.',
  },
];

export const AccueilPage: React.FC = () => {
  const [openFaq, setOpenFaq] = useState<number | null>(0);

  return (
    <div>
      {/* 1. HERO SECTION */}
      <section className="relative overflow-hidden bg-gradient-to-br from-[#2329A8] via-[#2738bd] to-[#355CF5] text-white">
        <div className="absolute inset-0 opacity-15 pointer-events-none bg-[radial-gradient(circle_at_top_right,#FF6624,transparent_45%),radial-gradient(circle_at_bottom_left,#EE9B29,transparent_45%)]" />
        <div className="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
          <div className="lg:col-span-6 space-y-6">
            <div className="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/20 text-xs font-semibold text-[#EE9B29]">
              <Sparkles className="w-3.5 h-3.5" />
              Conforme MESTFP 2024 · Assistant IA ScolaBot intégré
            </div>

            <h1 className="font-display text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.12]">
              Pilotez votre établissement scolaire avec{' '}
              <span className="text-[#EE9B29]">clarté et maîtrise</span>.
            </h1>

            <p className="text-sm sm:text-base text-white/85 leading-relaxed max-w-xl">
              Scolaris centralise les inscriptions, les notes, les bulletins signés par QR code, la discipline, les paiements en FCFA et le suivi parental dans une plateforme unique, rapide et sécurisée.
            </p>

            <div className="flex flex-wrap items-center gap-3 pt-2">
              <Link
                to="/contact?motif=demo"
                className="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-[#FF6624] hover:bg-[#e55517] text-white font-semibold text-sm shadow-lg shadow-black/20 transition-all"
              >
                Demander une démonstration
                <ArrowRight className="w-4 h-4" />
              </Link>
              <Link
                to="/connexion"
                className="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/25 text-white font-semibold text-sm transition-all"
              >
                Se connecter
              </Link>
            </div>

            <div className="flex flex-wrap items-center gap-x-6 gap-y-2 pt-3 text-xs text-white/80">
              <span className="inline-flex items-center gap-1.5">
                <CheckCircle2 className="w-4 h-4 text-[#EE9B29]" />
                Multi-rôles (Collège &amp; Lycée)
              </span>
              <span className="inline-flex items-center gap-1.5">
                <CheckCircle2 className="w-4 h-4 text-[#EE9B29]" />
                Montants en FCFA entiers
              </span>
              <span className="inline-flex items-center gap-1.5">
                <CheckCircle2 className="w-4 h-4 text-[#EE9B29]" />
                Double authentification 2FA
              </span>
            </div>
          </div>

          {/* Aperçu visuel du Tableau de bord Scolaris */}
          <div className="lg:col-span-6">
            <div className="rounded-2xl bg-white text-[#181b2e] p-5 sm:p-6 shadow-2xl border border-white/30 space-y-4">
              <div className="flex items-center justify-between border-b border-[#F2E7E1] pb-3">
                <div className="flex items-center gap-2">
                  <div className="w-8 h-8 rounded-lg bg-[#2329A8] text-[#EE9B29] flex items-center justify-center">
                    <GraduationCap className="w-4 h-4" />
                  </div>
                  <div>
                    <p className="font-display text-xs font-bold text-[#2329A8]">Tableau de bord Direction</p>
                    <p className="text-[10px] text-[#5a607a]">Année scolaire 2025-2026 · Données temps réel</p>
                  </div>
                </div>
                <span className="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">
                  Système actif
                </span>
              </div>

              <div className="grid grid-cols-3 gap-3">
                <div className="p-3 rounded-xl bg-[#faf6f3] border border-[#e5d8d0]">
                  <p className="text-[10px] font-medium text-[#5a607a]">Élèves inscrits</p>
                  <p className="font-display text-lg font-extrabold text-[#2329A8] mt-0.5">842</p>
                  <p className="text-[10px] text-emerald-600 font-semibold">+8,4 % vs N-1</p>
                </div>
                <div className="p-3 rounded-xl bg-[#faf6f3] border border-[#e5d8d0]">
                  <p className="text-[10px] font-medium text-[#5a607a]">Taux réussite</p>
                  <p className="font-display text-lg font-extrabold text-[#355CF5] mt-0.5">86,5 %</p>
                  <p className="text-[10px] text-[#5a607a]">Moy. 13,42/20</p>
                </div>
                <div className="p-3 rounded-xl bg-[#fff5f0] border border-[#ffd4c2]">
                  <p className="text-[10px] font-medium text-[#5a607a]">Recouvrement</p>
                  <p className="font-display text-lg font-extrabold text-[#FF6624] mt-0.5">91,2 %</p>
                  <p className="text-[10px] text-[#5a607a]">FCFA encaissés</p>
                </div>
              </div>

              {/* Mini barres de progression par cycle */}
              <div className="p-3.5 rounded-xl bg-[#faf6f3] border border-[#e5d8d0] space-y-2.5">
                <p className="text-[11px] font-bold text-[#2329A8]">Avancement des bulletins publiés</p>
                {[
                  { label: 'Premier cycle (6ème - 3ème)', pct: 94, color: 'bg-[#355CF5]' },
                  { label: 'Second cycle (2nde - Tle)', pct: 88, color: 'bg-[#FF6624]' },
                ].map((row) => (
                  <div key={row.label} className="space-y-1">
                    <div className="flex justify-between text-[11px]">
                      <span className="text-[#5a607a]">{row.label}</span>
                      <span className="font-bold text-[#2329A8]">{row.pct} %</span>
                    </div>
                    <div className="h-2 rounded-full bg-[#e5d8d0] overflow-hidden">
                      <div className={cn('h-full rounded-full', row.color)} style={{ width: `${row.pct}%` }} />
                    </div>
                  </div>
                ))}
              </div>

              {/* Aperçu ScolaBot intégré */}
              <div className="p-3 rounded-xl bg-gradient-to-r from-[#eef2ff] to-[#faf6f3] border border-[#c7d2fe] flex items-start gap-2.5">
                <div className="w-7 h-7 rounded-lg bg-[#2329A8] text-white flex items-center justify-center flex-shrink-0">
                  <Bot className="w-4 h-4" />
                </div>
                <div className="text-[11px]">
                  <p className="font-bold text-[#2329A8]">ScolaBot · Assistant connecté</p>
                  <p className="text-[#4e546d] mt-0.5">
                    « Il y a 124 élèves actifs en 3ème et 91,2 % des frais de scolarité encaissés sur la période. »
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* 2. STATISTIQUES CLÉS */}
      <section className="bg-white border-b border-[#e5d8d0]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 grid grid-cols-2 lg:grid-cols-4 gap-6 text-center">
          {[
            { valeur: '14 séries', label: 'ESG & Lycées Techniques (MESTFP 2024)' },
            { valeur: '57 matières', label: 'Catalogue officiel béninois intégré' },
            { valeur: '10 rôles', label: 'Du Directeur aux Parents d\'élèves' },
            { valeur: '100 % QR', label: 'Bulletins, certificats & reçus vérifiables' },
          ].map((stat) => (
            <div key={stat.label} className="space-y-1">
              <p className="font-display text-2xl sm:text-3xl font-extrabold text-[#2329A8]">{stat.valeur}</p>
              <p className="text-xs text-[#5a607a]">{stat.label}</p>
            </div>
          ))}
        </div>
      </section>

      {/* 3. FONCTIONNALITÉS PHARES */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 space-y-10">
        <div className="text-center max-w-2xl mx-auto space-y-2">
          <span className="text-xs font-bold uppercase tracking-wider text-[#FF6624]">
            Tout-en-un scolaire
          </span>
          <h2 className="font-display text-2xl sm:text-3xl font-extrabold text-[#2329A8]">
            Tous les outils de votre établissement réunis
          </h2>
          <p className="text-sm text-[#5a607a]">
            De l&apos;inscription de l&apos;élève jusqu&apos;à la délivrance des bulletins officiels et au suivi des paiements.
          </p>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          {MODULES_APERCUS.map((m) => (
            <div
              key={m.titre}
              className="bg-white rounded-2xl border border-[#e5d8d0] p-6 hover:border-[#355CF5] hover:shadow-md transition-all space-y-3"
            >
              <div className="w-11 h-11 rounded-xl bg-[#faf6f3] border border-[#F2E7E1] flex items-center justify-center">
                {m.icon}
              </div>
              <h3 className="font-display text-base font-bold text-[#2329A8]">{m.titre}</h3>
              <p className="text-xs text-[#5a607a] leading-relaxed">{m.description}</p>
            </div>
          ))}
        </div>

        <div className="text-center">
          <Link
            to="/fonctionnalites"
            className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#eef2ff] hover:bg-[#dbe3ff] text-[#2329A8] text-sm font-semibold transition-colors"
          >
            Découvrir les 11 modules en détail
            <ArrowRight className="w-4 h-4" />
          </Link>
        </div>
      </section>

      {/* 4. AVANTAGES POUR LES ÉTABLISSEMENTS */}
      <section className="bg-white border-y border-[#e5d8d0] py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
          <div className="lg:col-span-5 space-y-4">
            <span className="text-xs font-bold uppercase tracking-wider text-[#FF6624]">
              Pourquoi choisir Scolaris
            </span>
            <h2 className="font-display text-2xl sm:text-3xl font-extrabold text-[#2329A8]">
              Conçue pour les réalités des collèges et lycées
            </h2>
            <p className="text-sm text-[#5a607a] leading-relaxed">
              Scolaris ne se contente pas d&apos;adapter un outil générique : chaque règle de calcul, chaque rôle et chaque document suit l&apos;organisation réelle des établissements scolaires au Bénin.
            </p>
            <div className="inline-flex items-center gap-2 text-xs font-semibold text-[#2329A8] bg-[#F2E7E1] px-3.5 py-2 rounded-xl">
              <ShieldCheck className="w-4 h-4 text-[#355CF5]" />
              Logo officiel de votre collège affiché sur chaque PDF
            </div>
          </div>

          <div className="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4">
            {AVANTAGES.map((a) => (
              <div key={a.titre} className="p-5 rounded-2xl bg-[#faf6f3] border border-[#e5d8d0] space-y-2">
                <h3 className="font-display text-sm font-bold text-[#2329A8]">{a.titre}</h3>
                <p className="text-xs text-[#5a607a] leading-relaxed">{a.texte}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* 5. TÉMOIGNAGES */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 space-y-10">
        <div className="text-center max-w-xl mx-auto space-y-2">
          <span className="text-xs font-bold uppercase tracking-wider text-[#FF6624]">Retours terrain</span>
          <h2 className="font-display text-2xl sm:text-3xl font-extrabold text-[#2329A8]">
            Ils font confiance à Scolaris
          </h2>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
          {TEMOIGNAGES.map((t) => (
            <div key={t.auteur} className="bg-white rounded-2xl border border-[#e5d8d0] p-6 flex flex-col justify-between space-y-4">
              <Quote className="w-6 h-6 text-[#EE9B29]" />
              <p className="text-xs text-[#4e546d] leading-relaxed flex-1">« {t.citation} »</p>
              <div className="pt-3 border-t border-[#F2E7E1]">
                <p className="text-xs font-bold text-[#2329A8]">{t.auteur}</p>
                <p className="text-[11px] text-[#5a607a]">{t.poste}</p>
              </div>
            </div>
          ))}
        </div>
      </section>

      {/* 6. APERÇU FAQ */}
      <section className="bg-white border-t border-[#e5d8d0] py-16">
        <div className="max-w-3xl mx-auto px-4 sm:px-6 space-y-8">
          <div className="text-center space-y-2">
            <span className="text-xs font-bold uppercase tracking-wider text-[#FF6624]">Questions fréquentes</span>
            <h2 className="font-display text-2xl font-extrabold text-[#2329A8]">
              Tout savoir avant de démarrer
            </h2>
          </div>

          <div className="space-y-3">
            {FAQ_APERCUS.map((item, idx) => {
              const isOpen = openFaq === idx;
              return (
                <div key={idx} className="rounded-xl border border-[#e5d8d0] bg-[#faf6f3]/60 overflow-hidden">
                  <button
                    type="button"
                    onClick={() => setOpenFaq(isOpen ? null : idx)}
                    className="w-full px-5 py-4 text-left flex items-center justify-between gap-3"
                  >
                    <span className="text-sm font-bold text-[#2329A8]">{item.q}</span>
                    <ChevronDown
                      className={cn(
                        'w-4 h-4 text-[#355CF5] transition-transform flex-shrink-0',
                        isOpen && 'rotate-180'
                      )}
                    />
                  </button>
                  {isOpen && (
                    <div className="px-5 pb-4 text-xs text-[#5a607a] leading-relaxed">{item.r}</div>
                  )}
                </div>
              );
            })}
          </div>

          <div className="text-center">
            <Link to="/faq" className="text-xs font-semibold text-[#355CF5] hover:underline">
              Consulter toutes les questions fréquentes →
            </Link>
          </div>
        </div>
      </section>

      {/* 7. APPEL À L'ACTION FINAL */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div className="rounded-3xl bg-gradient-to-r from-[#2329A8] via-[#2c3cc4] to-[#355CF5] p-8 sm:p-12 text-white text-center space-y-5 shadow-xl">
          <h2 className="font-display text-2xl sm:text-3xl font-extrabold">
            Prêt à digitaliser votre établissement avec Scolaris ?
          </h2>
          <p className="text-sm text-white/85 max-w-2xl mx-auto">
            Demandez une démonstration personnalisée pour découvrir les tableaux de bord, la génération des bulletins MESTFP 2024 et ScolaBot en conditions réelles.
          </p>
          <div className="flex flex-wrap justify-center gap-3 pt-2">
            <Link
              to="/contact?motif=demo"
              className="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#FF6624] hover:bg-[#e55517] text-white font-semibold text-sm transition-colors"
            >
              Demander une démonstration
              <ArrowRight className="w-4 h-4" />
            </Link>
            <Link
              to="/tarifs"
              className="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white font-semibold text-sm transition-colors"
            >
              Voir les formules &amp; devis
            </Link>
          </div>
        </div>
      </section>
    </div>
  );
};
