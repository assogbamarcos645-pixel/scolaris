import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import {
  ArrowRight,
  Check,
  QrCode,
  ShieldCheck,
  Bot,
  ChevronDown,
  Lock,
  Building2,
  GraduationCap,
  Users,
  UserPlus,
  Calendar,
  CreditCard,
  Briefcase,
  Megaphone,
  FileCheck2,
  Smartphone,
  MessageCircle,
  Search,
  Award,
} from 'lucide-react';
import { cn } from '../../utils/cn';
import { ScrollReveal, ParallaxBox, ScrollScaleFrame } from '../../components/ui/ScrollEffects';

type PreviewTab = 'direction' | 'notes' | 'finances' | 'parent' | 'scolabot';

const PORTAILS_ACCES = [
  {
    titre: 'Espace Administration',
    desc: 'Direction, Censeur, Comptabilité, RH & Conseil de classe.',
    cta: 'Ouvrir le portail',
    to: '/connexion',
    icon: <Building2 className="w-5 h-5" />,
    accent: 'border-t-[#2329A8]',
  },
  {
    titre: 'Espace Enseignant',
    desc: 'Saisie des notes sur mobile, appel numérique & cahier de texte.',
    cta: 'Accès enseignant',
    to: '/connexion',
    icon: <GraduationCap className="w-5 h-5" />,
    accent: 'border-t-[#355CF5]',
  },
  {
    titre: 'Espace Parents & Élèves',
    desc: 'Bulletins PDF, emploi du temps, devoirs & paiement Mobile Money.',
    cta: 'Suivre la scolarité',
    to: '/connexion',
    icon: <Users className="w-5 h-5" />,
    accent: 'border-t-[#EE9B29]',
  },
  {
    titre: 'Pré-inscription en ligne',
    desc: 'Déposez un dossier avec pièces jointes et suivez son traitement.',
    cta: 'Tester le formulaire',
    to: '/pre-inscription/DEMO-LYCEE',
    icon: <UserPlus className="w-5 h-5" />,
    accent: 'border-t-[#FF6624]',
  },
];

const HUIT_PILIERS = [
  {
    icon: <UserPlus className="w-5 h-5 text-[#355CF5]" />,
    titre: 'Élèves, Pré-inscriptions & CSV',
    desc: 'Pré-inscription publique avec pièces jointes, réinscription en masse, import CSV en 30 s et planches de cartes scolaires PDF A4.',
  },
  {
    icon: <Award className="w-5 h-5 text-[#2329A8]" />,
    titre: 'Primaire CI–CM2 & 14 Séries Bénin',
    desc: 'Cycle primaire complet + 6ème à Terminale avec les 14 séries (A1–G3) et les coefficients officiels MESTFP 2024.',
  },
  {
    icon: <FileCheck2 className="w-5 h-5 text-[#FF6624]" />,
    titre: 'Notes, Conseil & Bulletins QR',
    desc: 'Calcul automatique des moyennes et rangs, Mode Conseil de Classe, cachet + signature numérisée et QR code infalsifiable.',
  },
  {
    icon: <Calendar className="w-5 h-5 text-[#EE9B29]" />,
    titre: 'Emploi du temps auto & Devoirs',
    desc: 'Génération automatique sans conflit (classe, prof, salle), grilles hebdomadaires et cahier de texte partagé.',
  },
  {
    icon: <CreditCard className="w-5 h-5 text-[#355CF5]" />,
    titre: 'Scolarité FCFA, MoMo & Budget',
    desc: 'Barèmes par classe, paiement Mobile Money (MTN, Moov, Celtiis via SasPay), reçus PDF, impayés et gestion des dépenses.',
  },
  {
    icon: <Briefcase className="w-5 h-5 text-[#2329A8]" />,
    titre: 'RH, Vacations & États de paie',
    desc: 'Contrats permanents et vacataires, pointage des heures assurées, calcul mensuel FCFA et état de paie PDF prêt à signer.',
  },
  {
    icon: <Megaphone className="w-5 h-5 text-[#FF6624]" />,
    titre: 'Vie scolaire & Circulaires',
    desc: 'Appel numérique, seuils d\'absences, suivi des faits de discipline et diffusion de circulaires ciblées par classe ou école.',
  },
  {
    icon: <Bot className="w-5 h-5 text-[#EE9B29]" />,
    titre: 'ScolaBot IA & App PWA Mobile',
    desc: 'Assistant scolaire connecté aux données autorisées + application installable sur Android/iOS pour parents, élèves et profs.',
  },
];

const ROLES_METIERS = [
  {
    numero: '01',
    role: 'Direction, Comptabilité & RH',
    titre: 'Pilotez effectifs, recouvrement FCFA, dépenses et vacations sur un seul écran',
    description:
      'Inscriptions, pré-inscriptions en ligne, journal de caisse, suivi budget vs dépenses (SBEE, SONEB, salaires), vacations enseignants et exports PDF A4 / CSV Excel FR.',
    points: ['Solde de trésorerie net en temps réel', 'Cachet & signature numérisée sur PDF', 'Rôles Directeur, Adjoint, Censeur, Surveillant'],
  },
  {
    numero: '02',
    role: 'Censeur & Enseignants (Mobile-first)',
    titre: 'Saisissez les notes au téléphone, le Conseil de Classe et les bulletins suivent',
    description:
      'Grille de saisie clavier/smartphone, cahier de texte, appel numérique, examens blancs isolés des moyennes officielles et propositions automatiques de mentions.',
    points: ['Arrêté MESTFP 2024 préconfiguré', 'Emploi du temps généré sans conflits', 'Mode Conseil de Classe & publication en 1 clic'],
  },
  {
    numero: '03',
    role: 'Parents d\'élèves & Élèves',
    titre: 'Un suivi transparent sur smartphone, du bulletin au paiement Mobile Money',
    description:
      'Un compte multi-enfants pour les parents et un espace dédié pour chaque élève : bulletins PDF publiés, emploi du temps, devoirs, absences, circulaires et règlement MTN/Moov.',
    points: ['Paiement Mobile Money + reçu PDF immédiat', 'ScolaBot IA pour réviser et suivre sa moyenne', 'Installation directe en App PWA mobile'],
  },
];

const FAQ_HOME = [
  {
    q: 'Scolaris couvre-t-il aussi bien le Primaire que les Collèges et Lycées au Bénin ?',
    r: 'Oui. Vous pouvez activer en un clic le cycle Primaire (CI, CP, CE1, CE2, CM1, CM2 avec compositions) ainsi que le Secondaire (6ème à Terminale, 14 séries ESG & Lycées Techniques avec les coefficients officiels MESTFP 2024).',
  },
  {
    q: 'Comment fonctionne le paiement de la scolarité par Mobile Money ?',
    r: 'Les parents règlent leurs tranches directement depuis leur espace en choisissant MTN MoMo, Moov Money ou Celtiis Cash (via SasPay). Dès confirmation, le solde FCFA est mis à jour et le reçu PDF scellé par QR code est généré automatiquement.',
  },
  {
    q: 'Les données de chaque établissement sont-elles isolées et sécurisées ?',
    r: 'Oui. Chaque école dispose d\'un cloisonnement strict multi-tenant, de permissions fines par rôle (Directeur, Censeur, Surveillant, Enseignant, Parent, Élève), de la double authentification (2FA TOTP) et d\'un QR code vérifiable sur chaque document.',
  },
  {
    q: 'Faut-il installer un logiciel lourd sur les ordinateurs de l\'école ?',
    r: 'Non. Scolaris fonctionne en cloud depuis n\'importe quel navigateur (PC, tablette, smartphone) et peut s\'installer en 1 clic comme application mobile (PWA) sur Android et iOS.',
  },
];

export const AccueilPage: React.FC = () => {
  const [tab, setTab] = useState<PreviewTab>('direction');
  const [openFaq, setOpenFaq] = useState<number | null>(0);
  const [qrToken, setQrToken] = useState('');
  const navigate = useNavigate();

  const handleVerifySubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const cleaned = qrToken.trim();
    if (!cleaned) return;
    navigate(`/verifier/${encodeURIComponent(cleaned)}`);
  };

  return (
    <div>
      {/* 1. HERO HYBRIDE : CLARTÉ SAAS SCOLARIA + ACCÈS DIRECTS GECO */}
      <section className="bg-[#faf6f3] dark:bg-[#0b0e20] border-b border-[#ece3dd] dark:border-[#252d5c]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-16 lg:pt-16 lg:pb-20">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
            <div className="lg:col-span-6 space-y-6">
              <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white dark:bg-[#121733] border border-[#e5d4cb] dark:border-[#252d5c] text-[11px] font-bold uppercase tracking-[0.12em] text-[#FF6624]">
                <span className="w-1.5 h-1.5 rounded-full bg-[#355CF5]" />
                Primaire · Collèges &amp; Lycées · Bénin &amp; Afrique de l&apos;Ouest
              </div>

              <h1 className="font-display text-4xl sm:text-5xl font-extrabold text-[#181b2e] dark:text-white tracking-[-0.03em] leading-[1.08]">
                Le logiciel de gestion scolaire bâti pour les collèges et lycées.
              </h1>

              <p className="text-base text-[#4e546d] dark:text-[#a4add1] leading-relaxed max-w-xl">
                De la pré-inscription en ligne jusqu&apos;aux bulletins PDF certifiés par QR code, réunissez notes MESTFP 2024, emplois du temps automatiques, scolarité FCFA (Mobile Money), RH/vacations et espaces Parents &amp; Élèves dans une seule plateforme cloud.
              </p>

              <div className="flex flex-wrap items-center gap-3 pt-1">
                <Link
                  to="/contact?motif=demo"
                  className="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-[#2329A8] hover:bg-[#1b2085] text-white text-sm font-semibold transition-colors"
                >
                  Demander une démonstration
                  <ArrowRight className="w-4 h-4" />
                </Link>
                <Link
                  to="/connexion"
                  className="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-white dark:bg-[#121733] hover:bg-[#F2E7E1]/60 dark:hover:bg-[#1a2147] border border-[#d6c8bf] dark:border-[#252d5c] text-[#181b2e] dark:text-white text-sm font-semibold transition-colors"
                >
                  Se connecter à mon espace
                </Link>
              </div>

              {/* Bandeau d'assurance rapide */}
              <div className="flex flex-wrap items-center gap-x-5 gap-y-2 pt-2 text-xs text-[#5a607a] dark:text-[#9aa3c7]">
                <span className="inline-flex items-center gap-1.5 font-medium">
                  <Check className="w-4 h-4 text-[#355CF5]" />
                  Arrêté MESTFP 2024 intégré
                </span>
                <span className="inline-flex items-center gap-1.5 font-medium">
                  <Check className="w-4 h-4 text-[#FF6624]" />
                  Mobile Money (MTN / Moov)
                </span>
                <span className="inline-flex items-center gap-1.5 font-medium">
                  <Check className="w-4 h-4 text-[#EE9B29]" />
                  App mobile installable (PWA)
                </span>
              </div>
            </div>

            {/* Colonne visuelle droite : photo HD réelle de collège béninois + vignette flottante */}
            <div className="lg:col-span-6 relative pb-10 sm:pb-12">
              <ParallaxBox speed={-0.14}>
                <figure className="scolaris-float group rounded-2xl overflow-hidden border border-[#ded2ca] dark:border-[#252d5c] bg-white dark:bg-[#121733]">
                  <div className="overflow-hidden">
                    <img
                      src="/images/benin-montaigne-cotonou.jpg"
                      alt="Façade moderne d'un établissement scolaire privé à Cotonou, Bénin"
                      className="w-full aspect-[16/10] object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                      loading="eager"
                    />
                  </div>
                  <figcaption className="px-4 py-3 bg-white dark:bg-[#121733] border-t border-[#ece3dd] dark:border-[#252d5c] flex items-center justify-between text-xs text-[#5a607a] dark:text-[#9aa3c7]">
                    <span className="font-semibold text-[#181b2e] dark:text-white">
                      Cotonou · Abomey-Calavi · Porto-Novo · Parakou
                    </span>
                    <span className="text-[#355CF5] dark:text-[#8aa4ff] font-semibold">Cloud &amp; Mobile</span>
                  </figcaption>
                </figure>
              </ParallaxBox>

              {/* Vignette flottante d'un second établissement béninois */}
              <ParallaxBox speed={0.1} className="hidden sm:block absolute -bottom-2 -left-4 w-56 z-10">
                <figure className="scolaris-float-delayed rounded-xl overflow-hidden border-2 border-white dark:border-[#252d5c] bg-white dark:bg-[#121733]">
                  <img
                    src="/images/benin-ecole-229.jpg"
                    alt="Élèves dans la cour d'un établissement scolaire au Bénin"
                    className="w-full h-28 object-cover"
                    loading="eager"
                  />
                  <figcaption className="px-3 py-2 text-[11px] font-semibold text-[#2329A8] dark:text-[#8aa4ff] flex items-center justify-between">
                    <span>Bulletins &amp; Reçus QR</span>
                    <QrCode className="w-3.5 h-3.5 text-[#FF6624]" />
                  </figcaption>
                </figure>
              </ParallaxBox>
            </div>
          </div>

          {/* 2. BARRE D'ACCÈS RAPIDE AUX PORTAILS (INSPIRÉE DE GECO) */}
          <ScrollReveal className="mt-14 pt-10 border-t border-[#e5d8d0] dark:border-[#252d5c]">
            <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-5">
              <div>
                <p className="text-[11px] font-bold uppercase tracking-[0.14em] text-[#355CF5] dark:text-[#8aa4ff]">
                  Accès direct aux espaces
                </p>
                <h2 className="font-display text-xl font-extrabold text-[#181b2e] dark:text-white mt-0.5">
                  Un portail dédié à chaque acteur de l&apos;école
                </h2>
              </div>
              <Link
                to="/fonctionnalites"
                className="text-xs font-semibold text-[#2329A8] dark:text-[#8aa4ff] hover:underline inline-flex items-center gap-1"
              >
                Voir tous les modules <ArrowRight className="w-3.5 h-3.5" />
              </Link>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
              {PORTAILS_ACCES.map((p) => (
                <Link
                  key={p.titre}
                  to={p.to}
                  className={cn(
                    'group rounded-2xl p-5 bg-white dark:bg-[#121733] border border-[#e5d8d0] dark:border-[#252d5c] border-t-[3px] hover:border-[#355CF5] transition-colors flex flex-col justify-between gap-4',
                    p.accent
                  )}
                >
                  <div className="space-y-2.5">
                    <div className="w-10 h-10 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] border border-[#e5d8d0] dark:border-[#252d5c] flex items-center justify-center text-[#2329A8] dark:text-[#8aa4ff]">
                      {p.icon}
                    </div>
                    <h3 className="font-display text-sm font-bold text-[#181b2e] dark:text-white">
                      {p.titre}
                    </h3>
                    <p className="text-xs text-[#5a607a] dark:text-[#9aa3c7] leading-relaxed">
                      {p.desc}
                    </p>
                  </div>
                  <span className="inline-flex items-center gap-1 text-xs font-semibold text-[#355CF5] dark:text-[#8aa4ff] group-hover:translate-x-0.5 transition-transform">
                    {p.cta} <ArrowRight className="w-3.5 h-3.5" />
                  </span>
                </Link>
              ))}
            </div>
          </ScrollReveal>
        </div>
      </section>

      {/* 3. LES 8 PILIERS COMPLETS DU SYSTÈME ÉDUCATIF BÉNINOIS (INSPIRÉ SCOLARIA + GECO) */}
      <section className="bg-white dark:bg-[#121733] border-b border-[#ece3dd] dark:border-[#252d5c] py-16 lg:py-24">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <ScrollReveal className="max-w-2xl mb-12">
            <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#FF6624]">
              Tout-en-un · Zéro ressaisie
            </p>
            <h2 className="font-display text-3xl sm:text-4xl font-extrabold text-[#181b2e] dark:text-white tracking-tight mt-2">
              Tous les modules attendus par les écoles béninoises, déjà intégrés.
            </h2>
            <p className="text-sm sm:text-base text-[#5a607a] dark:text-[#9aa3c7] mt-3">
              Conçu pour les réalités quotidiennes de la rentrée jusqu&apos;aux délibérations de fin d&apos;année, sur ordinateur comme sur smartphone.
            </p>
          </ScrollReveal>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {HUIT_PILIERS.map((pilier, idx) => (
              <ScrollReveal key={pilier.titre} delay={idx * 40}>
                <div className="h-full p-5 rounded-2xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] hover:border-[#355CF5]/60 transition-colors space-y-3">
                  <div className="w-10 h-10 rounded-xl bg-white dark:bg-[#121733] border border-[#e5d8d0] dark:border-[#252d5c] flex items-center justify-center">
                    {pilier.icon}
                  </div>
                  <h3 className="font-display text-sm font-bold text-[#181b2e] dark:text-white">
                    {pilier.titre}
                  </h3>
                  <p className="text-xs text-[#5a607a] dark:text-[#9aa3c7] leading-relaxed">
                    {pilier.desc}
                  </p>
                </div>
              </ScrollReveal>
            ))}
          </div>
        </div>
      </section>

      {/* 4. APERÇU INTERACTIF MULTI-APPAREILS (PC + SMARTPHONE) */}
      <section className="bg-[#faf6f3] dark:bg-[#0b0e20] border-b border-[#ece3dd] dark:border-[#252d5c] py-16 lg:py-24">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <ScrollReveal className="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10">
            <div className="max-w-2xl">
              <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#355CF5] dark:text-[#8aa4ff]">
                Aperçu de la plateforme
              </p>
              <h2 className="font-display text-3xl sm:text-4xl font-extrabold text-[#181b2e] dark:text-white tracking-tight mt-2">
                Conçu pour le bureau du Directeur et le téléphone des professeurs et parents.
              </h2>
            </div>

            <div className="flex flex-wrap gap-1.5" role="tablist">
              {(
                [
                  { id: 'direction', label: 'Direction' },
                  { id: 'notes', label: 'Notes & Conseil' },
                  { id: 'finances', label: 'Finances & MoMo' },
                  { id: 'parent', label: 'Parents & Élèves' },
                  { id: 'scolabot', label: 'ScolaBot IA' },
                ] as const
              ).map((t) => (
                <button
                  key={t.id}
                  type="button"
                  role="tab"
                  aria-selected={tab === t.id}
                  onClick={() => setTab(t.id)}
                  className={cn(
                    'px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors',
                    tab === t.id
                      ? 'bg-[#2329A8] text-white'
                      : 'bg-white dark:bg-[#121733] text-[#4e546d] dark:text-[#c7d0f0] border border-[#e5d8d0] dark:border-[#252d5c] hover:border-[#355CF5]'
                  )}
                >
                  {t.label}
                </button>
              ))}
            </div>
          </ScrollReveal>

          <ScrollScaleFrame>
            <div className="rounded-2xl bg-white dark:bg-[#121733] border border-[#e5d8d0] dark:border-[#252d5c] overflow-hidden">
              <div className="h-10 px-4 bg-[#0f1435] text-white/80 flex items-center justify-between text-xs">
                <div className="flex items-center gap-2">
                  <span className="w-2.5 h-2.5 rounded-full bg-[#FF6624]" />
                  <span className="w-2.5 h-2.5 rounded-full bg-[#EE9B29]" />
                  <span className="w-2.5 h-2.5 rounded-full bg-emerald-400" />
                  <span className="ml-2 font-mono text-[11px] text-white/70">
                    scolaris-benin.vercel.app/{tab === 'direction' ? 'directeur' : tab === 'notes' ? 'directeur/conseil-classe' : tab === 'finances' ? 'directeur/depenses' : tab === 'parent' ? 'parent' : 'eleve/scolabot'}
                  </span>
                </div>
                <span className="inline-flex items-center gap-1.5 text-[11px] text-[#EE9B29]">
                  <Smartphone className="w-3.5 h-3.5" />
                  Responsive PC &amp; Mobile
                </span>
              </div>

              <div className="p-6 sm:p-8">
                {tab === 'direction' && (
                  <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div className="p-4 rounded-xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] border-l-[3px] border-l-[#355CF5]">
                      <p className="text-[11px] font-semibold uppercase text-[#5a607a]">Inscrits actifs</p>
                      <p className="font-display text-2xl font-extrabold text-[#181b2e] dark:text-white mt-1">842</p>
                      <p className="text-[11px] text-[#355CF5] mt-1">24 classes · CI à Terminale</p>
                    </div>
                    <div className="p-4 rounded-xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] border-l-[3px] border-l-[#2329A8]">
                      <p className="text-[11px] font-semibold uppercase text-[#5a607a]">Moyenne générale</p>
                      <p className="font-display text-2xl font-extrabold text-[#181b2e] dark:text-white mt-1">13,42 / 20</p>
                      <p className="text-[11px] text-emerald-600 mt-1">86,4 % de réussite</p>
                    </div>
                    <div className="p-4 rounded-xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] border-l-[3px] border-l-[#EE9B29]">
                      <p className="text-[11px] font-semibold uppercase text-[#5a607a]">Recouvrement FCFA</p>
                      <p className="font-display text-2xl font-extrabold text-[#181b2e] dark:text-white mt-1">78,5 %</p>
                      <p className="text-[11px] text-[#5a607a] mt-1">42 850 000 FCFA encaissés</p>
                    </div>
                    <div className="p-4 rounded-xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] border-l-[3px] border-l-[#FF6624]">
                      <p className="text-[11px] font-semibold uppercase text-[#5a607a]">Masse salariale mois</p>
                      <p className="font-display text-2xl font-extrabold text-[#181b2e] dark:text-white mt-1">6 420 000 F</p>
                      <p className="text-[11px] text-[#FF6624] mt-1">Permanents &amp; vacataires PDF</p>
                    </div>
                  </div>
                )}

                {tab === 'notes' && (
                  <div className="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                    <div className="p-4 rounded-xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] space-y-2">
                      <p className="font-bold text-[#2329A8] dark:text-[#8aa4ff]">Grille MESTFP 2024</p>
                      <p className="text-[#5a607a] dark:text-[#9aa3c7]">Lecture (coef 2), Comm. écrite (2), Maths (3 en 3ème, 6 en Tle C), PCT, SVT, Philosophie, Économie…</p>
                    </div>
                    <div className="p-4 rounded-xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] space-y-2">
                      <p className="font-bold text-[#FF6624]">Mode Conseil de Classe</p>
                      <p className="text-[#5a607a] dark:text-[#9aa3c7]">Suggestions automatiques : Félicitations (≥16), Tableau d&apos;honneur (≥14), Encouragements (≥12) et publication en lot.</p>
                    </div>
                    <div className="p-4 rounded-xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] space-y-2">
                      <p className="font-bold text-emerald-700 dark:text-emerald-400">Bulletins scellés PDF</p>
                      <p className="text-[#5a607a] dark:text-[#9aa3c7]">Snapshot immuable + logo du collège + cachet officiel + signature du proviseur + QR code anti-fraude.</p>
                    </div>
                  </div>
                )}

                {tab === 'finances' && (
                  <div className="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                    <div className="p-4 rounded-xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] space-y-2">
                      <p className="font-bold text-[#2329A8] dark:text-[#8aa4ff]">Mobile Money Bénin (SasPay)</p>
                      <p className="text-[#5a607a] dark:text-[#9aa3c7]">MTN MoMo, Moov Money &amp; Celtiis Cash intégrés : paiement depuis l&apos;espace parent et reçu PDF instantané.</p>
                    </div>
                    <div className="p-4 rounded-xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] space-y-2">
                      <p className="font-bold text-[#FF6624]">Dépenses &amp; Trésorerie nette</p>
                      <p className="text-[#5a607a] dark:text-[#9aa3c7]">Enregistrement des charges (Salaires, SBEE/SONEB, fournitures, loyer) et calcul automatique Recettes − Dépenses.</p>
                    </div>
                    <div className="p-4 rounded-xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] space-y-2">
                      <p className="font-bold text-[#EE9B29]">Vacations &amp; Paie Enseignants</p>
                      <p className="text-[#5a607a] dark:text-[#9aa3c7]">Pointage des heures assurées par mois et export PDF de l&apos;état de paie complet en FCFA.</p>
                    </div>
                  </div>
                )}

                {tab === 'parent' && (
                  <div className="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                    <div className="p-4 rounded-xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] space-y-2">
                      <p className="font-bold text-[#2329A8] dark:text-[#8aa4ff]">Espace Parent Multi-enfants</p>
                      <p className="text-[#5a607a] dark:text-[#9aa3c7]">Basculez entre vos enfants en un clic : bulletins PDF, absences, circulaires officielles, solde FCFA et reçus.</p>
                    </div>
                    <div className="p-4 rounded-xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] space-y-2">
                      <p className="font-bold text-[#355CF5] dark:text-[#8aa4ff]">Espace Élève dédié</p>
                      <p className="text-[#5a607a] dark:text-[#9aa3c7]">Notes publiées, courbe d&apos;évolution des moyennes, emploi du temps, devoirs du cahier de texte et révisions.</p>
                    </div>
                    <div className="p-4 rounded-xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] space-y-2">
                      <p className="font-bold text-[#FF6624]">Pré-inscription en ligne</p>
                      <p className="text-[#5a607a] dark:text-[#9aa3c7]">Chaque école dispose de son lien public avec dépôt d&apos;acte de naissance ou dernier bulletin et numéro de dossier.</p>
                    </div>
                  </div>
                )}

                {tab === 'scolabot' && (
                  <div className="p-5 rounded-xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] space-y-3 text-xs">
                    <div className="flex items-center gap-2 font-bold text-[#2329A8] dark:text-[#8aa4ff]">
                      <Bot className="w-4 h-4 text-[#FF6624]" />
                      ScolaBot — Connecté aux vraies données autorisées de chaque rôle
                    </div>
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                      <div className="p-3 rounded-lg bg-white dark:bg-[#121733] border border-[#e5d8d0] dark:border-[#252d5c]">
                        <p className="font-semibold text-[#181b2e] dark:text-white">Élève : « Quels sont mes devoirs cette semaine ? »</p>
                        <p className="text-[#5a607a] dark:text-[#9aa3c7] mt-1">→ Récupère instantanément les devoirs publiés du cahier de texte et simule la note nécessaire pour atteindre 14/20.</p>
                      </div>
                      <div className="p-3 rounded-lg bg-white dark:bg-[#121733] border border-[#e5d8d0] dark:border-[#252d5c]">
                        <p className="font-semibold text-[#181b2e] dark:text-white">Directeur : « Quels élèves sont en impayé ? »</p>
                        <p className="text-[#5a607a] dark:text-[#9aa3c7] mt-1">→ Affiche la liste chiffrée en FCFA en respectant strictement les permissions RBAC de chaque utilisateur.</p>
                      </div>
                    </div>
                  </div>
                )}
              </div>
            </div>
          </ScrollScaleFrame>
        </div>
      </section>

      {/* 5. PARCOURS PAR RÔLE + GALERIE RÉELLE DES ÉCOLES DU BÉNIN (4 PHOTOS HD UNIQUES) */}
      <section className="bg-white dark:bg-[#121733] border-b border-[#ece3dd] dark:border-[#252d5c] py-16 lg:py-24">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-16">
          <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {ROLES_METIERS.map((item, idx) => (
              <ScrollReveal key={item.numero} delay={idx * 80}>
                <div className="h-full p-6 rounded-2xl bg-[#faf6f3] dark:bg-[#0b0e20] border border-[#e5d8d0] dark:border-[#252d5c] flex flex-col justify-between space-y-5">
                  <div className="space-y-3">
                    <div className="flex items-center justify-between">
                      <span className="text-xs font-bold uppercase tracking-wider text-[#FF6624]">
                        {item.role}
                      </span>
                      <span className="font-display text-sm font-extrabold text-[#2329A8] dark:text-[#8aa4ff]">
                        {item.numero}
                      </span>
                    </div>
                    <h3 className="font-display text-lg font-extrabold text-[#181b2e] dark:text-white leading-snug">
                      {item.titre}
                    </h3>
                    <p className="text-xs text-[#5a607a] dark:text-[#9aa3c7] leading-relaxed">
                      {item.description}
                    </p>
                  </div>
                  <ul className="space-y-2 pt-3 border-t border-[#e5d8d0] dark:border-[#252d5c]">
                    {item.points.map((pt) => (
                      <li key={pt} className="flex items-center gap-2 text-xs font-medium text-[#181b2e] dark:text-[#eef1fb]">
                        <Check className="w-3.5 h-3.5 text-[#355CF5] shrink-0" />
                        <span>{pt}</span>
                      </li>
                    ))}
                  </ul>
                </div>
              </ScrollReveal>
            ))}
          </div>

          {/* Mosaïque photographique réelle d'établissements béninois */}
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <ScrollReveal delay={0}>
              <figure className="group rounded-2xl overflow-hidden border border-[#e5d8d0] dark:border-[#252d5c] bg-[#faf6f3] dark:bg-[#0b0e20]">
                <img
                  src="/images/benin-eleves-uniforme-2.jpg"
                  alt="Élèves béninois en uniforme scolaire"
                  className="w-full h-48 object-cover transition-transform duration-700 group-hover:scale-105"
                  loading="lazy"
                />
              </figure>
            </ScrollReveal>
            <ScrollReveal delay={80}>
              <figure className="group rounded-2xl overflow-hidden border border-[#e5d8d0] dark:border-[#252d5c] bg-[#faf6f3] dark:bg-[#0b0e20]">
                <img
                  src="/images/benin-notre-dame-cour.jpg"
                  alt="Cour d'un établissement secondaire au Bénin"
                  className="w-full h-48 object-cover transition-transform duration-700 group-hover:scale-105"
                  loading="lazy"
                />
              </figure>
            </ScrollReveal>
            <ScrollReveal delay={160}>
              <figure className="group rounded-2xl overflow-hidden border border-[#e5d8d0] dark:border-[#252d5c] bg-[#faf6f3] dark:bg-[#0b0e20]">
                <img
                  src="/images/benin-lycee-behanzin-1.jpg"
                  alt="Lycée Béhanzin de Porto-Novo, Bénin"
                  className="w-full h-48 object-cover transition-transform duration-700 group-hover:scale-105"
                  loading="lazy"
                />
              </figure>
            </ScrollReveal>
            <ScrollReveal delay={240}>
              <figure className="group rounded-2xl overflow-hidden border border-[#e5d8d0] dark:border-[#252d5c] bg-[#faf6f3] dark:bg-[#0b0e20]">
                <img
                  src="/images/benin-pehunco-lycee.jpg"
                  alt="Établissement scolaire secondaire au Bénin"
                  className="w-full h-48 object-cover transition-transform duration-700 group-hover:scale-105"
                  loading="lazy"
                />
              </figure>
            </ScrollReveal>
          </div>
        </div>
      </section>

      {/* 6. VÉRIFICATION QR & SÉCURITÉ SOUVERAINE (GECO + SCOLARIA) */}
      <section className="bg-[#0f1435] text-white py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div className="lg:col-span-7 space-y-4">
              <div className="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.14em] text-[#EE9B29]">
                <ShieldCheck className="w-4 h-4" />
                Sécurité &amp; Authenticité des Documents
              </div>
              <h2 className="font-display text-2xl sm:text-3xl font-extrabold leading-tight">
                Vérifiez l&apos;authenticité d&apos;un bulletin, certificat ou reçu Scolaris en 3 secondes.
              </h2>
              <p className="text-sm text-white/75 max-w-xl leading-relaxed">
                Chaque école dispose d&apos;une isolation stricte de ses données, de la double authentification (2FA TOTP) et d&apos;un QR code infalsifiable imprimé sur tous les documents officiels.
              </p>
              <div className="flex flex-wrap gap-4 pt-1 text-xs text-white/85">
                <span className="inline-flex items-center gap-1.5">
                  <Lock className="w-3.5 h-3.5 text-[#EE9B29]" />
                  Cloisonnement multi-établissement
                </span>
                <span className="inline-flex items-center gap-1.5">
                  <QrCode className="w-3.5 h-3.5 text-[#FF6624]" />
                  QR Code vérifiable sans compte
                </span>
              </div>
            </div>

            <div className="lg:col-span-5">
              <form
                onSubmit={handleVerifySubmit}
                className="p-5 rounded-2xl bg-white/[0.07] border border-white/15 space-y-3"
              >
                <label htmlFor="home-qr-token" className="block text-xs font-semibold text-white">
                  Vérifier un jeton de document officiel
                </label>
                <div className="flex gap-2">
                  <input
                    id="home-qr-token"
                    type="text"
                    value={qrToken}
                    onChange={(e) => setQrToken(e.target.value)}
                    placeholder="Collez le jeton QR du document..."
                    className="flex-1 h-10 px-3 rounded-lg text-xs bg-[#0b0e20] border border-white/20 text-white placeholder:text-white/50 focus:outline-none focus:border-[#EE9B29]"
                  />
                  <button
                    type="submit"
                    className="inline-flex items-center gap-1.5 px-4 h-10 rounded-lg bg-[#FF6624] hover:bg-[#d94e12] text-white text-xs font-semibold transition-colors shrink-0"
                  >
                    <Search className="w-3.5 h-3.5" />
                    Vérifier
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </section>

      {/* 7. FAQ + CONTACT WHATSAPP BÉNIN (SCOLARIA) */}
      <section className="bg-[#faf6f3] dark:bg-[#0b0e20] py-16 lg:py-24">
        <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
          <div className="text-center space-y-2">
            <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#FF6624]">
              Questions fréquentes
            </p>
            <h2 className="font-display text-3xl font-extrabold text-[#181b2e] dark:text-white">
              Tout savoir avant de déployer Scolaris dans votre école
            </h2>
          </div>

          <div className="space-y-3">
            {FAQ_HOME.map((item, idx) => {
              const isOpen = openFaq === idx;
              return (
                <div
                  key={item.q}
                  className="rounded-2xl bg-white dark:bg-[#121733] border border-[#e5d8d0] dark:border-[#252d5c] overflow-hidden"
                >
                  <button
                    type="button"
                    onClick={() => setOpenFaq(isOpen ? null : idx)}
                    className="w-full px-5 py-4 text-left flex items-center justify-between gap-4"
                  >
                    <span className="font-display text-sm font-bold text-[#181b2e] dark:text-white">
                      {item.q}
                    </span>
                    <ChevronDown
                      className={cn(
                        'w-4 h-4 text-[#5a607a] shrink-0 transition-transform duration-200',
                        isOpen && 'rotate-180 text-[#355CF5]'
                      )}
                    />
                  </button>
                  {isOpen && (
                    <div className="px-5 pb-4 text-xs sm:text-sm text-[#4e546d] dark:text-[#a4add1] leading-relaxed border-t border-[#f2e7e1] dark:border-[#1e254d] pt-3">
                      {item.r}
                    </div>
                  )}
                </div>
              );
            })}
          </div>

          {/* CTA Final avec accompagnement WhatsApp Bénin */}
          <div className="rounded-2xl p-8 sm:p-10 bg-white dark:bg-[#121733] border border-[#e5d8d0] dark:border-[#252d5c] text-center space-y-5">
            <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#355CF5] dark:text-[#8aa4ff]">
              Accompagnement local au Bénin
            </p>
            <h2 className="font-display text-2xl sm:text-3xl font-extrabold text-[#181b2e] dark:text-white">
              Prêt à moderniser votre établissement dès cette rentrée ?
            </h2>
            <p className="text-sm text-[#5a607a] dark:text-[#9aa3c7] max-w-xl mx-auto">
              Notre équipe vous accompagne à Cotonou, Abomey-Calavi, Porto-Novo et Parakou : importation de vos élèves, paramétrage des classes et formation des enseignants.
            </p>
            <div className="flex flex-wrap items-center justify-center gap-3 pt-2">
              <Link
                to="/contact?motif=demo"
                className="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-[#2329A8] hover:bg-[#1b2085] text-white text-sm font-semibold transition-colors"
              >
                Planifier une démonstration
                <ArrowRight className="w-4 h-4" />
              </Link>
              <a
                href="https://wa.me/2290197000001?text=Bonjour%20Scolaris%2C%20je%20souhaite%20une%20d%C3%A9monstration%20pour%20mon%20%C3%A9tablissement%20au%20B%C3%A9nin."
                target="_blank"
                rel="noopener noreferrer"
                className="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-[#FF6624] hover:bg-[#d94e12] text-white text-sm font-semibold transition-colors"
              >
                <MessageCircle className="w-4 h-4" />
                Discuter sur WhatsApp Bénin
              </a>
            </div>
          </div>
        </div>
      </section>
    </div>
  );
};
