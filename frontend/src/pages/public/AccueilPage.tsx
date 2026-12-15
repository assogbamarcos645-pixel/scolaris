import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import {
  ArrowRight,
  ArrowLeft,
  Check,
  QrCode,
  ShieldCheck,
  Bot,
  ChevronDown,
  Users,
  UserPlus,
  Calendar,
  CreditCard,
  Briefcase,
  FileCheck2,
  Smartphone,
  MessageCircle,
  Search,
  Award,
  Clock,
  MapPin,
  Phone,
  ClipboardCheck,
  FileSpreadsheet,
  GraduationCap,
  Building2,
  Lock,
  Menu,
  UserCheck,
} from 'lucide-react';
import { cn } from '../../utils/cn';
import { ScrollReveal } from '../../components/ui/ScrollEffects';
import { WestAfricaBeninMap } from '../../components/ui/WestAfricaBeninMap';

type ModuleTab =
  | 'eleves'
  | 'notes'
  | 'bulletins'
  | 'edt'
  | 'finances'
  | 'examens';

const BeninFlag: React.FC<{ className?: string }> = ({ className = 'w-5 h-3.5' }) => (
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

const MARQUEE_ITEMS = [
  { label: 'Droits par profil', icon: Lock },
  { label: 'Exports Excel & PDF', icon: FileSpreadsheet },
  { label: 'Inscriptions', icon: GraduationCap },
  { label: 'Notes & moyennes', icon: ClipboardCheck },
  { label: 'Bulletins', icon: FileCheck2 },
  { label: 'Emplois du temps', icon: Calendar },
  { label: 'Absences', icon: ShieldCheck },
  { label: 'Mobile Money FCFA', icon: CreditCard },
  { label: 'RH & Vacations', icon: Briefcase },
  { label: 'Pré-inscriptions en ligne', icon: UserPlus },
  { label: '14 Séries MESTFP 2024', icon: Award },
  { label: 'ScolaBot IA', icon: Bot },
];

const KPIS = [
  {
    valeur: '4',
    legende: 'espaces : administration, enseignants, parents et élèves',
  },
  {
    valeur: '8',
    legende: 'modules reliés entre eux, sans double saisie',
  },
  {
    valeur: '20',
    legende: 'éditions imprimables : bulletins, relevés, cartes, bilans…',
  },
  {
    valeur: '12',
    legende: 'départements couverts partout au Bénin',
  },
];

const SANS_SCOLARIS = [
  'Des heures à calculer les moyennes et coefficients MESTFP à la main.',
  'Des bulletins recopiés ou saisis dans des fichiers Excel dispersés.',
  'Des cahiers d\'appel et fiches de notes perdus en fin de trimestre.',
  'Des tableurs dispersés entre le secrétariat, le censeur et la caisse.',
  'Des reçus manuscrits difficiles à rapprocher avec la scolarité FCFA.',
  'Des parents informés des absences ou résultats bien trop tard.',
];

const AVEC_SCOLARIS = [
  'Coefficients officiels (arrêté MESTFP 2024) et rangs calculés automatiquement.',
  'Impression des bulletins en un clic avec logo, cachet numérique et QR code.',
  'Saisie des notes et appel numérique directement sur le téléphone des enseignants.',
  'Exports PDF et Excel prêts à chaque étape de l\'année scolaire.',
  'Paiements FCFA / Mobile Money (MTN, Moov, Celtiis) et reçus instantanés.',
  'Suivi en ligne pour les parents et élèves : notes, devoirs, absences et solde.',
];

const QUATRE_ESPACES = [
  {
    id: 'direction' as const,
    surtitre: 'DIRECTION & ADMINISTRATION',
    badgeClass: 'bg-[#e6f0ff] text-[#1e3a8a] dark:bg-[#1e2d66] dark:text-[#93c5fd]',
    topBg: 'bg-gradient-to-b from-[#e8f2ff] to-[#f4f8ff] dark:from-[#16204d] dark:to-[#13193b]',
    titre: 'Piloter l\'établissement',
    desc: 'Effectifs, classes, enseignants, élèves, droits d\'accès, caisse FCFA, vacations RH et éditions officielles.',
    cta: 'Espace administration',
    to: '/connexion',
  },
  {
    id: 'enseignant' as const,
    surtitre: 'ENSEIGNANTS',
    badgeClass: 'bg-[#f1eaff] text-[#5b21b6] dark:bg-[#2a1f52] dark:text-[#c4b5fd]',
    topBg: 'bg-gradient-to-b from-[#f4effb] to-[#faf8fe] dark:from-[#201944] dark:to-[#171536]',
    titre: 'Travailler depuis son téléphone',
    desc: 'Saisie des notes avec virgule, appel en classe, cahier de texte, emploi du temps et heures de vacation.',
    cta: 'Espace enseignants',
    to: '/connexion',
  },
  {
    id: 'parent' as const,
    surtitre: 'PARENTS',
    badgeClass: 'bg-[#fef3c7] text-[#92400e] dark:bg-[#3b2912] dark:text-[#fcd34d]',
    topBg: 'bg-gradient-to-b from-[#fff5dc] to-[#fffaf0] dark:from-[#2c2214] dark:to-[#1c1a2e]',
    titre: 'Suivre la scolarité de son enfant',
    desc: 'Résultats en direct, alertes d\'absence, bulletins PDF et paiement Mobile Money (MTN, Moov, Celtiis).',
    cta: 'Espace parents',
    to: '/connexion',
  },
  {
    id: 'eleve' as const,
    surtitre: 'ÉLÈVES',
    badgeClass: 'bg-[#dcfce7] text-[#166534] dark:bg-[#123326] dark:text-[#86efac]',
    topBg: 'bg-gradient-to-b from-[#e7f9ef] to-[#f4fcf8] dark:from-[#132b24] dark:to-[#121933]',
    titre: 'Consulter ses notes et réviser',
    desc: 'Moyennes par matière, emploi du temps, devoirs à rendre, bulletins et assistant ScolaBot IA.',
    cta: 'Espace élève',
    to: '/connexion',
  },
];

const MODULE_TABS: {
  id: ModuleTab;
  label: string;
  subtitle: string;
  icon: React.ComponentType<{ className?: string }>;
  badges: string[];
}[] = [
  {
    id: 'eleves',
    label: 'Élèves & inscriptions',
    subtitle: 'Inscription unique, pré-inscription ou classe entière par fichier Excel.',
    icon: GraduationCap,
    badges: [
      'Import Excel / CSV d\'une classe',
      'Pré-inscription en ligne + pièces',
      'Statut passant ou redoublant',
      'Recherche par matricule & cartes A4',
    ],
  },
  {
    id: 'notes',
    label: 'Notes & moyennes',
    subtitle: 'Saisies par les enseignants, calculées automatiquement.',
    icon: ClipboardCheck,
    badges: [
      'Coefficients officiels MESTFP 2024',
      'Primaire CI–CM2 + 14 Séries A1–G3',
      'Mode Conseil de Classe interactif',
      'Rangs et mentions automatiques',
    ],
  },
  {
    id: 'bulletins',
    label: 'Bulletins & éditions',
    subtitle: 'Bulletins, relevés, classements, certificats.',
    icon: FileCheck2,
    badges: [
      'En-tête officiel + logo de l\'école',
      'Cachet & signature numérisée',
      'QR code infalsifiable en ligne',
      'Impression par classe en 1 clic',
    ],
  },
  {
    id: 'edt',
    label: 'Emplois du temps',
    subtitle: 'Génération automatique sans conflit et cahier de texte.',
    icon: Calendar,
    badges: [
      'Générateur automatique sans conflit',
      'Vues par classe, prof et salle',
      'Cahier de texte partagé',
      'Circulaires officielles ciblées',
    ],
  },
  {
    id: 'finances',
    label: 'Paiements scolaires',
    subtitle: 'Scolarité FCFA, Mobile Money, dépenses et vacations RH.',
    icon: CreditCard,
    badges: [
      'MTN MoMo, Moov Money & Celtiis',
      'Reçus PDF numérotés & relances',
      'Suivi budget vs dépenses FCFA',
      'Vacations & état de paie PDF',
    ],
  },
  {
    id: 'examens',
    label: 'Examens blancs & IA',
    subtitle: 'CEP, BEPC, BAC blancs et assistant ScolaBot IA.',
    icon: Bot,
    badges: [
      'Organisation CEP, BEPC & BAC blancs',
      'ScolaBot connecté aux données',
      'Statistiques par série béninoise',
      'App PWA installable sur mobile',
    ],
  },
];

const ETAPES_ANNEE = [
  {
    periode: 'JUILLET — AOÛT',
    titre: 'Rentrée préparée',
    desc: 'Paramétrage des classes, séries MESTFP 2024, barèmes FCFA et ouverture des pré-inscriptions en ligne.',
  },
  {
    periode: 'SEPTEMBRE',
    titre: 'Inscriptions',
    desc: 'Validation des dossiers, réinscription en masse des anciens élèves, import Excel/CSV et cartes scolaires.',
  },
  {
    periode: 'OCTOBRE',
    titre: 'Emplois du temps',
    desc: 'Génération automatique des plannings sans conflit de salle ni d\'enseignant, visible sur téléphone.',
  },
  {
    periode: 'TOUTE L\'ANNÉE',
    titre: 'Évaluations',
    desc: 'Notes saisies au téléphone, appel numérique, encaissements Mobile Money et pointage des vacations.',
  },
  {
    periode: 'FIN DE TRIMESTRE',
    titre: 'Bulletins',
    desc: 'Appréciations en Conseil de classe, bulletins PDF avec cachet + QR code et accès parents en direct.',
  },
  {
    periode: 'JUIN — JUILLET',
    titre: 'Bilans & examens',
    desc: 'Examens blancs CEP, BEPC et BAC, moyennes annuelles, décisions de passage et clôture comptable.',
  },
];

const ARGUMENTS_BENIN = [
  {
    icon: Award,
    titre: 'Le système éducatif béninois',
    desc: 'Cycle primaire (CI à CM2), 1er et 2nd cycle, 14 séries officielles (A1 à G3), coefficients MESTFP 2024, CEP, BEPC et BAC.',
  },
  {
    icon: Users,
    titre: 'La réalité des classes',
    desc: 'Grands effectifs, conduite, inaptes EPS, redoublants, lecture/communication écrite et enseignants vacataires.',
  },
  {
    icon: Smartphone,
    titre: 'Le téléphone d\'abord',
    desc: 'Léger et rapide même sur une connexion 3G/4G modeste, installable sur Android et iOS en PWA.',
  },
  {
    icon: FileCheck2,
    titre: 'Les documents officiels',
    desc: 'En-tête République du Bénin, logo de votre établissement, cachet numérique, certificats et cartes scolaires.',
  },
  {
    icon: CreditCard,
    titre: 'Les paiements en FCFA',
    desc: 'Tranches par niveau, paiement Mobile Money (MTN, Moov, Celtiis), reçus PDF, impayés et comptabilité dépenses.',
  },
  {
    icon: MessageCircle,
    titre: 'Une équipe sur place au Bénin',
    desc: 'Installation, reprise de vos listes Excel, formation de la direction et des enseignants, assistance WhatsApp +229.',
  },
];

const POLES_BENIN = [
  { zone: 'Littoral & Atlantique', villes: 'Cotonou, Abomey-Calavi, Ouidah, Allada' },
  { zone: 'Ouémé & Plateau', villes: 'Porto-Novo, Sèmè-Podji, Pobè, Kétou' },
  { zone: 'Zou & Collines', villes: 'Abomey, Bohicon, Covè, Dassa-Zoumé, Savalou' },
  { zone: 'Borgou & Alibori', villes: 'Parakou, Nikki, Kandi, Malanville' },
  { zone: 'Atacora & Donga', villes: 'Natitingou, Djougou, Tanguiéta, Bassila' },
  { zone: 'Mono & Couffo', villes: 'Lokossa, Comè, Grand-Popo, Aplahoué' },
];

const FAQS = [
  {
    q: 'Faut-il installer un logiciel ou acheter un serveur dans l\'établissement ?',
    a: 'Non. Scolaris fonctionne directement depuis un navigateur web sur ordinateur, tablette ou smartphone. Votre établissement dispose de son espace sécurisé et isolé, accessible immédiatement sans serveur local.',
  },
  {
    q: 'Pouvez-vous reprendre nos listes d\'élèves existantes sous Excel ?',
    a: 'Oui. L\'outil d\'import CSV intégré permet d\'importer toute une classe ou tout un établissement en quelques secondes, et notre équipe vous accompagne lors de la mise en route.',
  },
  {
    q: 'Comment se passe la formation de la direction et des enseignants ?',
    a: 'Nous assurons une prise en main rapide sur place au Bénin ou en visioconférence pour la direction, le censeur, le comptable, les surveillants et les enseignants.',
  },
  {
    q: 'Scolaris gère-t-il les trimestres comme les semestres et l\'arrêté MESTFP 2024 ?',
    a: 'Oui. Chaque établissement choisit son découpage (trimestres ou semestres) et bénéficie des coefficients officiels du Bénin (Primaire CI–CM2, 6ème–3ème et 14 séries A1–G3).',
  },
];

export const AccueilPage: React.FC = () => {
  const navigate = useNavigate();
  const [activeTab, setActiveTab] = useState<ModuleTab>('eleves');
  const [openFaq, setOpenFaq] = useState<number | null>(0);
  const [qrToken, setQrToken] = useState('');

  const activeModule = MODULE_TABS.find((t) => t.id === activeTab) ?? MODULE_TABS[0];

  const handleVerifySubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const cleaned = qrToken.trim();
    if (!cleaned) return;
    navigate(`/verifier/${encodeURIComponent(cleaned)}`);
  };

  return (
    <div className="bg-white dark:bg-[#0b0e20] text-[#181b2e] dark:text-[#eef1ff]">
      {/* ================================================================
          1. HERO PLEINE LARGEUR SOMBRE (HEADER TRANSPARENT AU-DESSUS)
         ================================================================ */}
      <section className="relative overflow-hidden bg-[#090d2e] text-white">
        {/* Dégradé bleu nuit institutionnel Scolaris + quadrillage subtil */}
        <div
          className="absolute inset-0 pointer-events-none"
          style={{
            background:
              'radial-gradient(circle at 82% 24%, rgba(53, 92, 245, 0.34) 0%, transparent 48%), linear-gradient(135deg, #070b26 0%, #101754 48%, #1e2894 100%)',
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

        <div className="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-28 pb-20 lg:pt-36 lg:pb-28">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-8 items-center">
            {/* Colonne gauche : Badge Bénin + H1 massif + Sous-titre + 2 CTA + 3 puces */}
            <div className="lg:col-span-6 space-y-7">
              <div className="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-white/[0.08] border border-white/20 text-[12.5px] font-medium text-white/95">
                <BeninFlag />
                <span>Conçu spécialement pour le Bénin</span>
              </div>

              <h1 className="font-display text-[40px] sm:text-[54px] lg:text-[62px] font-extrabold tracking-[-0.035em] leading-[1.04] text-white">
                Toute la vie de votre établissement,{' '}
                <span className="bg-gradient-to-r from-[#7dd3fc] via-[#fde68a] to-[#EE9B29] bg-clip-text text-transparent">
                  dans une seule plateforme.
                </span>
              </h1>

              <p className="text-[15.5px] sm:text-[17px] text-white/75 leading-relaxed max-w-xl">
                Inscriptions, notes, bulletins officiels MESTFP, emplois du temps, paiements FCFA
                &amp; Mobile Money, examens blancs : Scolaris simplifie le travail de la direction,
                donne aux enseignants un espace sur leur téléphone et ouvre aux parents et élèves le
                suivi en direct.
              </p>

              <div className="flex flex-wrap items-center gap-3.5 pt-1">
                <Link
                  to="/contact?motif=demo"
                  className="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-[#EE9B29] hover:bg-[#e08d1c] text-[#090d2e] text-sm font-bold transition-colors"
                >
                  Demander une démonstration
                  <ArrowRight className="w-4 h-4" />
                </Link>
                <a
                  href="#modules"
                  className="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-white/[0.08] hover:bg-white/[0.14] border border-white/25 text-white text-sm font-semibold transition-colors"
                >
                  Découvrir le logiciel
                </a>
              </div>

              <div className="flex flex-wrap items-center gap-x-5 gap-y-2 pt-1 text-[12.5px] text-white/75">
                <span className="inline-flex items-center gap-1.5 whitespace-nowrap">
                  <Smartphone className="w-3.5 h-3.5 text-[#EE9B29]" />
                  Ordinateur, tablette et téléphone
                </span>
                <span className="inline-flex items-center gap-1.5 whitespace-nowrap">
                  <Calendar className="w-3.5 h-3.5 text-[#EE9B29]" />
                  Trimestres ou semestres
                </span>
                <span className="inline-flex items-center gap-1.5 whitespace-nowrap">
                  <Lock className="w-3.5 h-3.5 text-[#EE9B29]" />
                  Accès protégés par profil
                </span>
              </div>
            </div>

            {/* Colonne droite : Fenêtre desktop légèrement inclinée + iPhone superposé */}
            <div className="lg:col-span-6 relative lg:pl-4">
              <div className="relative pt-2 pb-10">
                {/* Fenêtre navigateur inclinée (surfaces explicitement claires même en mode sombre) */}
                <div className="rounded-2xl border border-white/20 !bg-white !text-[#181b2e] overflow-hidden scolaris-elev-mockup lg:rotate-[-1.2deg]">
                  <div className="px-4 py-2.5 !bg-[#f4f6fb] border-b border-[#e5e9f2] flex items-center justify-between">
                    <div className="flex items-center gap-1.5">
                      <span className="w-2.5 h-2.5 rounded-full bg-[#ef4444]/80" />
                      <span className="w-2.5 h-2.5 rounded-full bg-[#EE9B29]/90" />
                      <span className="w-2.5 h-2.5 rounded-full bg-[#10b981]/80" />
                    </div>
                    <div className="px-3 py-0.5 rounded-md !bg-white border border-[#e5e9f2] text-[10px] font-mono !text-[#5a607a]">
                      scolaris.bj/direction/accueil
                    </div>
                    <span className="text-[10px] font-bold !text-[#2329A8]">Bénin</span>
                  </div>

                  {/* Deux cartes de promotions avec grands donuts multicolores façon Scolaria */}
                  <div className="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 gap-4 !bg-[#f8faff]">
                    <div className="rounded-xl !bg-white border border-[#edf0f7] p-4 space-y-3">
                      <div className="flex items-center justify-between">
                        <p className="text-xs font-bold !text-[#181b2e]">Promotion 6ème</p>
                        <span className="px-2 py-0.5 rounded-full !bg-[#eef2ff] !text-[#2329A8] text-[10px] font-bold">
                          5 classes
                        </span>
                      </div>
                      <div className="flex justify-center py-1">
                        <svg viewBox="0 0 42 42" className="w-24 h-24" aria-hidden="true">
                          <circle cx="21" cy="21" r="14" fill="none" stroke="#eef2ff" strokeWidth="6.5" />
                          <circle cx="21" cy="21" r="14" fill="none" stroke="#355CF5" strokeWidth="6.5" strokeDasharray="34 88" strokeDashoffset="22" />
                          <circle cx="21" cy="21" r="14" fill="none" stroke="#FF6624" strokeWidth="6.5" strokeDasharray="24 88" strokeDashoffset="-12" />
                          <circle cx="21" cy="21" r="14" fill="none" stroke="#EE9B29" strokeWidth="6.5" strokeDasharray="18 88" strokeDashoffset="-36" />
                          <circle cx="21" cy="21" r="14" fill="none" stroke="#10b981" strokeWidth="6.5" strokeDasharray="12 88" strokeDashoffset="-54" />
                        </svg>
                      </div>
                      <div className="space-y-1 text-[10.5px]">
                        <div className="flex justify-between">
                          <span className="!text-[#5a607a]">#1 6ème M A</span>
                          <span className="font-bold !text-[#181b2e] tabular-nums">13,14/20</span>
                        </div>
                        <div className="flex justify-between">
                          <span className="!text-[#5a607a]">#2 6ème M B</span>
                          <span className="font-bold !text-[#181b2e] tabular-nums">12,48/20</span>
                        </div>
                      </div>
                    </div>

                    <div className="rounded-xl !bg-white border border-[#edf0f7] p-4 space-y-3">
                      <div className="flex items-center justify-between">
                        <p className="text-xs font-bold !text-[#181b2e]">Promotion 5ème</p>
                        <span className="px-2 py-0.5 rounded-full !bg-[#eef2ff] !text-[#2329A8] text-[10px] font-bold">
                          5 classes
                        </span>
                      </div>
                      <div className="flex justify-center py-1">
                        <svg viewBox="0 0 42 42" className="w-24 h-24" aria-hidden="true">
                          <circle cx="21" cy="21" r="14" fill="none" stroke="#eef2ff" strokeWidth="6.5" />
                          <circle cx="21" cy="21" r="14" fill="none" stroke="#ef4444" strokeWidth="6.5" strokeDasharray="22 88" strokeDashoffset="22" />
                          <circle cx="21" cy="21" r="14" fill="none" stroke="#84cc16" strokeWidth="6.5" strokeDasharray="20 88" strokeDashoffset="0" />
                          <circle cx="21" cy="21" r="14" fill="none" stroke="#355CF5" strokeWidth="6.5" strokeDasharray="26 88" strokeDashoffset="-20" />
                          <circle cx="21" cy="21" r="14" fill="none" stroke="#9333ea" strokeWidth="6.5" strokeDasharray="20 88" strokeDashoffset="-46" />
                        </svg>
                      </div>
                      <div className="space-y-1 text-[10.5px]">
                        <div className="flex justify-between">
                          <span className="!text-[#5a607a]">#1 5ème M B</span>
                          <span className="font-bold !text-[#181b2e] tabular-nums">12,36/20</span>
                        </div>
                        <div className="flex justify-between">
                          <span className="!text-[#5a607a]">#2 5ème M D</span>
                          <span className="font-bold !text-[#181b2e] tabular-nums">11,78/20</span>
                        </div>
                        <div className="flex justify-between">
                          <span className="!text-[#5a607a]">#3 5ème M A</span>
                          <span className="font-bold !text-[#181b2e] tabular-nums">11,20/20</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                {/* iPhone superposé avec encoche et switches iOS (style Scolaria exact) */}
                <div className="mt-4 sm:mt-0 sm:absolute sm:-bottom-4 sm:left-2 w-full sm:w-[228px] rounded-[28px] border-[5px] border-[#111428] !bg-white !text-[#181b2e] overflow-hidden scolaris-elev-mockup">
                  <div className="pt-2 pb-1.5 px-4 !bg-white flex items-center justify-between text-[10px] font-bold !text-[#181b2e]">
                    <span>08:20</span>
                    <span className="w-14 h-3.5 rounded-full bg-[#111428]" />
                    <span>4G 82%</span>
                  </div>
                  <div className="px-3.5 py-2 border-b border-[#f0f2f8] flex items-center justify-between">
                    <div className="flex items-center gap-2">
                      <span className="w-6 h-6 rounded-lg bg-[#2329A8] text-white flex items-center justify-center">
                        <GraduationCap className="w-3.5 h-3.5" />
                      </span>
                      <span className="text-xs font-extrabold !text-[#181b2e]">Scolaris</span>
                    </div>
                    <span className="text-[10px] font-bold !text-[#355CF5]">Appel 6ème A</span>
                  </div>
                  <div className="p-3 space-y-2.5 text-[11px] !bg-white">
                    {[
                      { nom: 'Mireille DOSSOU', mat: '26A003', on: true },
                      { nom: 'Rodrigue GBAGUIDI', mat: '26A004', on: true },
                      { nom: 'Kévin HOUNTONDJI', mat: '26A005', on: false },
                    ].map((el) => (
                      <div key={el.mat} className="flex items-center justify-between">
                        <div>
                          <p className="font-semibold !text-[#181b2e] leading-tight">{el.nom}</p>
                          <p className="text-[9.5px] !text-[#7c839e] font-mono">— {el.mat}</p>
                        </div>
                        <div
                          className={cn(
                            'w-8 h-4.5 rounded-full p-0.5 flex items-center transition-colors',
                            el.on ? 'bg-[#355CF5] justify-end' : 'bg-[#e2e6f0] justify-start'
                          )}
                        >
                          <span className="w-3.5 h-3.5 rounded-full bg-white block" />
                        </div>
                      </div>
                    ))}
                  </div>
                </div>

                {/* Pastilles flottantes autour du mockup */}
                <div className="hidden sm:flex items-center gap-2 absolute -top-2 right-2 px-3.5 py-2 rounded-full !bg-white !text-[#181b2e] text-[11.5px] font-semibold scolaris-elev-pill scolaris-float">
                  <span className="w-2 h-2 rounded-full bg-[#10b981]" />
                  Notes enregistrées · Mathématiques · 6ème A
                </div>
                <div className="hidden sm:flex items-center gap-2 absolute -bottom-3 right-0 px-3.5 py-2 rounded-full !bg-white !text-[#181b2e] text-[11.5px] font-semibold scolaris-elev-pill scolaris-float-delayed">
                  <span className="w-2 h-2 rounded-full bg-[#FF6624]" />
                  Versement Mobile Money · Reçu imprimé
                </div>
              </div>
            </div>
          </div>
        </div>
        {/* Fondu doux vers la section Marquee */}
        <div className="h-10 bg-gradient-to-b from-transparent to-[#f6f8fc]/15 pointer-events-none" />
      </section>

      {/* ================================================================
          2. MARQUEE DE PILULES + 4 CARTES KPI (FOND DOUX #f6f8fc)
         ================================================================ */}
      <section className="bg-[#f6f8fc] dark:bg-[#0f142e] py-14 lg:py-20 overflow-hidden">
        {/* Bandeau défilant */}
        <div className="relative overflow-hidden mb-12">
          <div className="scolaris-marquee-track gap-3.5 py-2">
            {[...MARQUEE_ITEMS, ...MARQUEE_ITEMS].map((item, idx) => {
              const Icon = item.icon;
              return (
                <div
                  key={`${item.label}-${idx}`}
                  className="inline-flex items-center gap-2.5 px-5 py-2.5 rounded-full bg-white dark:bg-[#151b3d] text-[13px] font-semibold text-[#181b2e] dark:text-[#eef1ff] whitespace-nowrap scolaris-elev-pill"
                >
                  <Icon className="w-4 h-4 text-[#2329A8] dark:text-[#93c5fd]" />
                  <span>{item.label}</span>
                </div>
              );
            })}
          </div>
        </div>

        {/* 4 Cartes KPI blanches aérées avec ombre douce (apparition simultanée sans escalier) */}
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            {KPIS.map((kpi) => (
              <div
                key={kpi.valeur}
                className="h-full rounded-2xl bg-white dark:bg-[#141a3a] p-7 sm:p-8 scolaris-elev-card"
              >
                <p className="font-display text-5xl font-extrabold text-[#2329A8] dark:text-[#93c5fd] tracking-tight tabular-nums">
                  {kpi.valeur}
                </p>
                <p className="mt-4 text-[14px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
                  {kpi.legende}
                </p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* ================================================================
          3. QU'EST-CE QUE SCOLARIS ? — LAYOUT ASYMÉTRIQUE EXACT SCOLARIA
         ================================================================ */}
      <section className="py-20 lg:py-28 bg-white dark:bg-[#0b0e20]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-14 items-start">
            {/* Colonne gauche : Eyebrow + H2 surligné + 3 paragraphes */}
            <div className="lg:col-span-6">
              <div className="flex items-center gap-3 text-[11.5px] font-bold uppercase tracking-[0.14em] text-[#2329A8] dark:text-[#93c5fd]">
                <span className="w-7 h-[2px] bg-[#2329A8] dark:bg-[#93c5fd]" />
                <span>Qu&apos;est-ce que Scolaris ?</span>
              </div>
              <h2 className="mt-3 font-display text-3xl sm:text-4xl lg:text-[44px] font-extrabold tracking-tight text-[#181b2e] dark:text-white leading-[1.12]">
                Le logiciel qui gère{' '}
                <span className="scolaris-highlight">toute la vie scolaire.</span>
              </h2>
              <div className="mt-6 space-y-4 text-[15.5px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
                <p>
                  Scolaris est un logiciel de gestion scolaire en ligne, conçu spécialement pour les{' '}
                  <strong className="text-[#181b2e] dark:text-white font-semibold">
                    écoles primaires, collèges et lycées du Bénin
                  </strong>
                  . Il rassemble dans une seule plateforme tout ce qu&apos;un établissement gère au fil
                  de l&apos;année : inscriptions, pré-inscriptions, classes, emplois du temps, notes,
                  bulletins officiels MESTFP 2024, absences, scolarité FCFA / Mobile Money,
                  vacations RH et examens blancs.
                </p>
                <p>
                  Chaque acteur dispose de son propre espace. La{' '}
                  <strong className="text-[#181b2e] dark:text-white font-semibold">
                    direction et les services administratifs
                  </strong>{' '}
                  pilotent l&apos;établissement depuis un ordinateur ; les{' '}
                  <strong className="text-[#181b2e] dark:text-white font-semibold">enseignants</strong>{' '}
                  travaillent depuis leur téléphone ; les{' '}
                  <strong className="text-[#181b2e] dark:text-white font-semibold">
                    parents et élèves
                  </strong>{' '}
                  suivent les résultats en direct, sans ressaisie ni calcul à la main.
                </p>
                <p>
                  Scolaris ne s&apos;installe pas sur vos ordinateurs : il fonctionne dans un navigateur
                  internet. Chaque établissement dispose de son espace sécurisé et isolé, et
                  l&apos;historique de toutes les années scolaires reste consultable.
                </p>
              </div>
            </div>

            {/* Colonne droite : 2 cartes empilées (Sans = gris doux, Avec = bleu nuit plein décalé à droite) */}
            <div className="lg:col-span-6 space-y-5">
              <div className="rounded-3xl bg-[#f5f4f6] dark:bg-[#171b36] p-7 sm:p-8">
                <p className="font-display text-base font-bold text-[#181b2e] dark:text-white">
                  Sans Scolaris
                </p>
                <ul className="mt-5 space-y-3">
                  {SANS_SCOLARIS.map((item) => (
                    <li
                      key={item}
                      className="flex items-start gap-3 text-[13.5px] text-[#5a607a] dark:text-[#b4bddf]"
                    >
                      <span className="mt-0.5 w-5 h-5 rounded-full bg-[#e6e1e8] dark:bg-[#262c52] text-[#6d6475] dark:text-[#9ea7cc] flex items-center justify-center flex-shrink-0">
                        <ArrowRight className="w-3 h-3" />
                      </span>
                      <span>{item}</span>
                    </li>
                  ))}
                </ul>
              </div>

              <div className="lg:ml-6 rounded-3xl bg-[#16206b] text-white p-7 sm:p-8 scolaris-elev-mockup">
                <p className="font-display text-base font-bold text-white">Avec Scolaris</p>
                <ul className="mt-5 space-y-3">
                  {AVEC_SCOLARIS.map((item) => (
                    <li key={item} className="flex items-start gap-3 text-[13.5px] text-white/90">
                      <span className="mt-0.5 w-5 h-5 rounded-md bg-white/15 text-white flex items-center justify-center flex-shrink-0">
                        <Check className="w-3 h-3" />
                      </span>
                      <span>{item}</span>
                    </li>
                  ))}
                </ul>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ================================================================
          4. QUATRE ESPACES — CARTES MOCKUP SUR FOND PASTEL (STYLE EXACT SCOLARIA)
         ================================================================ */}
      <section className="py-20 lg:py-28 bg-[#f6f8fc] dark:bg-[#0f142e]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center max-w-2xl mx-auto">
            <div className="inline-flex items-center gap-3 text-[11.5px] font-bold uppercase tracking-[0.14em] text-[#2329A8] dark:text-[#93c5fd]">
              <span className="w-6 h-[2px] bg-[#2329A8] dark:bg-[#93c5fd]" />
              <span>Quatre espaces, une seule plateforme</span>
              <span className="w-6 h-[2px] bg-[#2329A8] dark:bg-[#93c5fd]" />
            </div>
            <h2 className="mt-3 font-display text-3xl sm:text-4xl lg:text-[44px] font-extrabold tracking-tight text-[#181b2e] dark:text-white leading-[1.12]">
              Chacun voit ce qui le concerne,{' '}
              <span className="scolaris-highlight">rien de plus.</span>
            </h2>
            <p className="mt-4 text-[15.5px] text-[#5a607a] dark:text-[#b4bddf]">
              La direction pilote, les enseignants saisissent depuis leur téléphone, les parents et
              élèves suivent. Les mêmes données, à jour pour tous, sans ressaisie.
            </p>
          </div>

          <div className="mt-14 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            {QUATRE_ESPACES.map((espace) => (
              <Link
                key={espace.id}
                to={espace.to}
                className="group flex flex-col h-full rounded-2xl bg-white dark:bg-[#141a3a] overflow-hidden scolaris-elev-card transition-transform hover:-translate-y-1"
              >
                {/* Zone visuelle pastel avec mockup UI miniature (exactement comme Scolaria) */}
                <div className={cn('h-48 px-4 pt-5 flex items-end justify-center overflow-hidden', espace.topBg)}>
                  {espace.id === 'direction' && (
                    <div className="w-full rounded-t-xl border border-b-0 border-[#dce4f4] !bg-white p-3 text-[#181b2e] scolaris-elev-card">
                      <div className="flex items-center justify-between text-[9px] font-bold text-[#2329A8] border-b border-[#edf0f7] pb-1.5">
                        <span>Tableau de bord</span>
                        <span className="px-1.5 py-0.5 rounded bg-[#eef2ff] text-[8px]">2025-2026</span>
                      </div>
                      <div className="mt-2 grid grid-cols-3 gap-1.5 text-center">
                        <div className="p-1.5 rounded bg-[#f6f8fc]">
                          <p className="text-[11px] font-extrabold text-[#181b2e] tabular-nums">1 248</p>
                          <p className="text-[8px] text-[#5a607a]">Élèves</p>
                        </div>
                        <div className="p-1.5 rounded bg-[#f6f8fc]">
                          <p className="text-[11px] font-extrabold text-[#2329A8] tabular-nums">62</p>
                          <p className="text-[8px] text-[#5a607a]">Profs</p>
                        </div>
                        <div className="p-1.5 rounded bg-[#f6f8fc]">
                          <p className="text-[11px] font-extrabold text-[#FF6624] tabular-nums">30</p>
                          <p className="text-[8px] text-[#5a607a]">Classes</p>
                        </div>
                      </div>
                      <div className="mt-2 h-2 rounded-full bg-[#eef2ff] overflow-hidden flex">
                        <div className="w-[52%] bg-[#355CF5]" />
                        <div className="w-[48%] bg-[#FF6624]" />
                      </div>
                    </div>
                  )}

                  {espace.id === 'enseignant' && (
                    <div className="w-[168px] rounded-t-[22px] border-[3px] border-b-0 border-[#181b2e] !bg-white overflow-hidden scolaris-elev-card">
                      <div className="pt-1.5 pb-1 px-3 flex items-center justify-between text-[8px] font-bold text-[#181b2e]">
                        <span>08:30</span>
                        <span className="w-8 h-2 rounded-full bg-[#181b2e]" />
                        <span>4G</span>
                      </div>
                      <div className="mx-2 mt-1 rounded-xl bg-[#16206b] text-white p-2.5 space-y-1.5">
                        <p className="text-[10px] font-bold leading-tight">Bonjour, Daniel KOFFI</p>
                        <div className="px-2 py-1 rounded bg-white text-[#181b2e] text-[8.5px] font-semibold">
                          Saisir les notes
                        </div>
                        <div className="px-2 py-1 rounded bg-white/15 text-white text-[8.5px] font-medium">
                          Appel · 3ème M A
                        </div>
                      </div>
                    </div>
                  )}

                  {espace.id === 'parent' && (
                    <div className="w-[168px] rounded-t-[22px] border-[3px] border-b-0 border-[#181b2e] !bg-white overflow-hidden scolaris-elev-card">
                      <div className="py-2 px-3 bg-[#2329A8] text-white text-[9px] font-bold">
                        Notes de ADANDE Clarisse
                      </div>
                      <div className="p-2.5 space-y-1.5 text-[9px] text-[#181b2e]">
                        <div className="flex items-center justify-between px-2 py-1.5 rounded-lg bg-[#f6f8fc]">
                          <span className="font-semibold">1er Trimestre</span>
                          <span className="font-bold text-[#2329A8]">14,96/20</span>
                        </div>
                        <div className="flex items-center justify-between px-2 py-1.5 rounded-lg bg-[#f6f8fc]">
                          <span className="font-semibold">Scolarité FCFA</span>
                          <span className="font-bold text-[#15803d]">Soldé</span>
                        </div>
                      </div>
                    </div>
                  )}

                  {espace.id === 'eleve' && (
                    <div className="w-[168px] rounded-t-[22px] border-[3px] border-b-0 border-[#181b2e] !bg-white overflow-hidden scolaris-elev-card">
                      <div className="py-2 px-3 bg-[#090d2e] text-white text-[9px] font-bold flex items-center justify-between">
                        <span>Mon espace élève</span>
                        <span className="text-[#EE9B29]">3ème A</span>
                      </div>
                      <div className="p-2.5 space-y-1.5 text-[9px] text-[#181b2e]">
                        <div className="px-2 py-1.5 rounded-lg bg-[#eef2ff] font-semibold text-[#2329A8]">
                          Devoir Maths · Demain
                        </div>
                        <div className="px-2 py-1.5 rounded-lg bg-[#f0fdf4] font-semibold text-[#15803d]">
                          ScolaBot IA disponible
                        </div>
                      </div>
                    </div>
                  )}
                </div>

                <div className="p-6 flex-1 flex flex-col">
                  <span
                    className={cn(
                      'inline-block self-start px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider',
                      espace.badgeClass
                    )}
                  >
                    {espace.surtitre}
                  </span>
                  <h3 className="mt-3 font-display text-lg font-bold text-[#181b2e] dark:text-white">
                    {espace.titre}
                  </h3>
                  <p className="mt-2 text-[13.5px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed flex-1">
                    {espace.desc}
                  </p>
                  <span className="mt-5 inline-flex items-center gap-1.5 text-xs font-bold text-[#2329A8] dark:text-[#93c5fd] group-hover:gap-2.5 transition-all">
                    {espace.cta}
                    <ArrowRight className="w-3.5 h-3.5" />
                  </span>
                </div>
              </Link>
            ))}
          </div>

          <div className="mt-10 text-center">
            <Link
              to="/pre-inscription/DEMO-LYCEE"
              className="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white dark:bg-[#141a3a] text-xs font-bold text-[#2329A8] dark:text-[#93c5fd] scolaris-elev-pill hover:text-[#FF6624] transition-colors"
            >
              Découvrir le portail de pré-inscription en ligne
              <ArrowRight className="w-3.5 h-3.5" />
            </Link>
          </div>
        </div>
      </section>

      {/* ================================================================
          5. LE LOGICIEL EN ACTION — ONGLETS VERTICAUX + ÉCRAN APP RÉEL
         ================================================================ */}
      <section id="modules" className="py-20 lg:py-28 bg-white dark:bg-[#0b0e20]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center max-w-2xl mx-auto">
            <div className="inline-flex items-center gap-3 text-[11.5px] font-bold uppercase tracking-[0.14em] text-[#2329A8] dark:text-[#93c5fd]">
              <span className="w-6 h-[2px] bg-[#2329A8] dark:bg-[#93c5fd]" />
              <span>Le logiciel en action</span>
              <span className="w-6 h-[2px] bg-[#2329A8] dark:bg-[#93c5fd]" />
            </div>
            <h2 className="mt-3 font-display text-3xl sm:text-4xl lg:text-[44px] font-extrabold tracking-tight text-[#181b2e] dark:text-white">
              Toute l&apos;année scolaire, module par{' '}
              <span className="scolaris-highlight">module.</span>
            </h2>
            <p className="mt-4 text-[15.5px] text-[#5a607a] dark:text-[#b4bddf]">
              Des écrans réels du logiciel, avec un établissement béninois de démonstration.
            </p>
          </div>

          <div className="mt-14 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
            {/* Gauche : 6 onglets empilés (actif = carte blanche élevée, inactifs = épurés sans bordure) */}
            <div className="lg:col-span-4 space-y-2">
              {MODULE_TABS.map((tab) => {
                const Icon = tab.icon;
                const isActive = tab.id === activeTab;
                return (
                  <button
                    key={tab.id}
                    type="button"
                    onClick={() => setActiveTab(tab.id)}
                    className={cn(
                      'w-full text-left flex items-start gap-4 p-4 rounded-2xl transition-all',
                      isActive
                        ? 'bg-white dark:bg-[#151c42] scolaris-elev-card'
                        : 'bg-transparent hover:bg-[#f6f8fc] dark:hover:bg-[#121736]'
                    )}
                  >
                    <div
                      className={cn(
                        'w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0 transition-colors',
                        isActive
                          ? 'bg-[#2329A8] text-white'
                          : 'bg-[#eef2ff] dark:bg-[#1b224a] text-[#2329A8] dark:text-[#93c5fd]'
                      )}
                    >
                      <Icon className="w-5 h-5" />
                    </div>
                    <div className="min-w-0">
                      <p
                        className={cn(
                          'text-[15px] font-bold',
                          isActive
                            ? 'text-[#181b2e] dark:text-white'
                            : 'text-[#3c435e] dark:text-[#c7d0f0]'
                        )}
                      >
                        {tab.label}
                      </p>
                      <p className="mt-0.5 text-[12.5px] text-[#5a607a] dark:text-[#94a0c6] leading-snug">
                        {tab.subtitle}
                      </p>
                    </div>
                  </button>
                );
              })}
            </div>

            {/* Droite : Cadre applicatif Scolaris complet (style exact capture Scolaria) */}
            <div className="lg:col-span-8 space-y-5">
              <div className="rounded-2xl bg-white dark:bg-[#141a3a] border border-[#e7ebf4] dark:border-[#252d5c] overflow-hidden scolaris-elev-card">
                {/* Barre applicative interne */}
                <div className="px-4 py-3 bg-white dark:bg-[#111635] border-b border-[#edf0f7] dark:border-[#232b57] flex items-center justify-between gap-3 text-[11px]">
                  <div className="flex items-center gap-4 overflow-x-auto">
                    <span className="font-display font-extrabold text-[#2329A8] dark:text-white flex-shrink-0">
                      Scolaris
                    </span>
                    <span className="text-[#5a607a] dark:text-[#94a0c6] hidden sm:inline">Administration</span>
                    <span className="font-semibold text-[#2329A8] dark:text-[#93c5fd] hidden sm:inline">Élèves</span>
                    <span className="text-[#5a607a] dark:text-[#94a0c6] hidden md:inline">Études</span>
                    <span className="text-[#5a607a] dark:text-[#94a0c6] hidden md:inline">Éditions</span>
                    <span className="text-[#5a607a] dark:text-[#94a0c6] hidden md:inline">Finances</span>
                  </div>
                  <div className="flex items-center gap-2 flex-shrink-0">
                    <span className="w-6 h-6 rounded-full bg-[#2329A8] text-white text-[10px] font-bold flex items-center justify-center">
                      AD
                    </span>
                    <span className="font-semibold text-[#181b2e] dark:text-white hidden sm:inline">
                      ADJOVI · Directeur
                    </span>
                  </div>
                </div>

                {/* Contenu interne selon l'onglet actif */}
                <div className="p-5 sm:p-6 space-y-4">
                  <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-[#2329A8] text-white text-[11px] font-semibold">
                    <ArrowLeft className="w-3 h-3" />
                    Retour
                  </div>

                  {activeTab === 'eleves' && (
                    <>
                      <div className="rounded-xl px-5 py-4 bg-gradient-to-r from-[#2329A8] to-[#355CF5] text-white">
                        <p className="font-display text-base sm:text-lg font-bold">
                          Administration des données de la classe 6ème M A
                        </p>
                        <p className="text-xs text-white/80 mt-0.5">Effectif actuel : 46 élèves</p>
                      </div>
                      <div className="flex items-center justify-between gap-3 border-b border-[#edf0f7] dark:border-[#232b57] pb-2 text-xs">
                        <div className="flex items-center gap-5">
                          <span className="text-[#5a607a] dark:text-[#94a0c6]">Inscription unique</span>
                          <span className="text-[#5a607a] dark:text-[#94a0c6]">Import Excel</span>
                          <span className="font-bold text-[#2329A8] dark:text-[#93c5fd] border-b-2 border-[#2329A8] pb-2 -mb-2.5">
                            Liste des élèves
                          </span>
                        </div>
                        <span className="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border border-[#e5e9f2] dark:border-[#2a3466] text-[#7c839e] text-[11px]">
                          <Search className="w-3 h-3" />
                          Rechercher un élève…
                        </span>
                      </div>
                      <div className="overflow-x-auto">
                        <table className="w-full text-xs text-left">
                          <thead className="text-[10.5px] uppercase text-[#7c839e] border-b border-[#edf0f7] dark:border-[#232b57]">
                            <tr>
                              <th className="py-2.5">N° Matricule</th>
                              <th className="py-2.5">Nom</th>
                              <th className="py-2.5">Prénoms</th>
                              <th className="py-2.5">Sexe</th>
                              <th className="py-2.5">Lieu de naissance</th>
                            </tr>
                          </thead>
                          <tbody className="divide-y divide-[#f2f4fa] dark:divide-[#202752]">
                            {[
                              ['26A001', 'ADANDE', 'Clarisse', 'Féminin', 'Cotonou'],
                              ['26A002', 'AKPO', 'Junior', 'Masculin', 'Abomey-Calavi'],
                              ['26A003', 'DOSSOU', 'Mireille', 'Féminin', 'Cotonou'],
                              ['26A004', 'GBAGUIDI', 'Rodrigue', 'Masculin', 'Porto-Novo'],
                            ].map(([mat, nom, pre, sexe, lieu]) => (
                              <tr key={mat}>
                                <td className="py-2.5 font-mono text-[#5a607a] dark:text-[#94a0c6]">{mat}</td>
                                <td className="py-2.5 font-bold text-[#181b2e] dark:text-white">{nom}</td>
                                <td className="py-2.5 text-[#3c435e] dark:text-[#c7d0f0]">{pre}</td>
                                <td className="py-2.5">
                                  <span
                                    className={cn(
                                      'px-2 py-0.5 rounded-full text-[10.5px] font-semibold',
                                      sexe === 'Féminin'
                                        ? 'bg-[#fce7f3] text-[#be185d]'
                                        : 'bg-[#dbeafe] text-[#1d4ed8]'
                                    )}
                                  >
                                    {sexe}
                                  </span>
                                </td>
                                <td className="py-2.5 text-[#5a607a] dark:text-[#b4bddf]">{lieu}</td>
                              </tr>
                            ))}
                          </tbody>
                        </table>
                      </div>
                    </>
                  )}

                  {activeTab === 'notes' && (
                    <>
                      <div className="rounded-xl px-5 py-4 bg-gradient-to-r from-[#2329A8] to-[#355CF5] text-white">
                        <p className="font-display text-base sm:text-lg font-bold">
                          Conseil de classe &amp; Moyennes · Terminale D 1
                        </p>
                        <p className="text-xs text-white/80 mt-0.5">
                          Coefficients officiels MESTFP 2024 : Maths (4), PCT (4), SVT (5)
                        </p>
                      </div>
                      <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        {[
                          { nom: 'ADJAHOUN Espoir', moy: '16,45/20', rang: '1er', mention: 'Félicitations' },
                          { nom: 'TOSSA Nadège', moy: '14,90/20', rang: '2e', mention: 'Tableau d\'honneur' },
                          { nom: 'GBEDJI Lionel', moy: '13,20/20', rang: '5e', mention: 'Encouragements' },
                        ].map((r) => (
                          <div key={r.nom} className="p-4 rounded-xl bg-[#f6f8fc] dark:bg-[#1b224a]">
                            <p className="text-xs font-bold text-[#181b2e] dark:text-white">{r.nom}</p>
                            <p className="mt-1 font-display text-2xl font-extrabold text-[#2329A8] dark:text-[#93c5fd] tabular-nums">
                              {r.moy}
                            </p>
                            <p className="mt-1 text-[11px] text-[#5a607a] dark:text-[#b4bddf]">
                              Rang {r.rang} · {r.mention}
                            </p>
                          </div>
                        ))}
                      </div>
                    </>
                  )}

                  {activeTab === 'bulletins' && (
                    <>
                      <div className="rounded-xl px-5 py-4 bg-gradient-to-r from-[#2329A8] to-[#355CF5] text-white">
                        <p className="font-display text-base sm:text-lg font-bold">
                          Centre d&apos;éditions PDF · Bulletins, Certificats &amp; Cartes
                        </p>
                        <p className="text-xs text-white/80 mt-0.5">
                          Logo de l&apos;établissement, cachet numérique et QR code inclus
                        </p>
                      </div>
                      <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        {[
                          'Bulletins trimestriels & semestriels (impression par classe)',
                          'Relevés de notes et procès-verbaux de conseil',
                          'Certificats de scolarité et attestations officielles',
                          'Planches de cartes scolaires A4 prêtes à découper',
                        ].map((doc) => (
                          <div
                            key={doc}
                            className="flex items-center gap-2.5 p-3.5 rounded-xl bg-[#f6f8fc] dark:bg-[#1b224a]"
                          >
                            <FileCheck2 className="w-4 h-4 text-[#2329A8] dark:text-[#93c5fd] flex-shrink-0" />
                            <span className="font-semibold text-[#181b2e] dark:text-white">{doc}</span>
                          </div>
                        ))}
                      </div>
                    </>
                  )}

                  {activeTab === 'edt' && (
                    <>
                      <div className="rounded-xl px-5 py-4 bg-gradient-to-r from-[#2329A8] to-[#355CF5] text-white">
                        <p className="font-display text-base sm:text-lg font-bold">
                          Emploi du temps automatique · 3ème M A
                        </p>
                        <p className="text-xs text-white/80 mt-0.5">
                          Zéro conflit de salle ni d&apos;enseignant · Cahier de texte lié
                        </p>
                      </div>
                      <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        {[
                          { jour: 'Lun 07h–09h', mat: 'Mathématiques', prof: 'M. Dossou · B2' },
                          { jour: 'Lun 09h–11h', mat: 'PCT', prof: 'M. Agbo · Labo 1' },
                          { jour: 'Mar 07h–09h', mat: 'Français', prof: 'Mme Sossa · B2' },
                          { jour: 'Mar 10h–12h', mat: 'Anglais', prof: 'M. Mensah · B2' },
                        ].map((c) => (
                          <div key={c.jour} className="p-3.5 rounded-xl bg-[#f6f8fc] dark:bg-[#1b224a]">
                            <p className="text-[10.5px] font-bold text-[#FF6624]">{c.jour}</p>
                            <p className="mt-1 font-bold text-[#181b2e] dark:text-white">{c.mat}</p>
                            <p className="mt-0.5 text-[11px] text-[#5a607a] dark:text-[#b4bddf]">{c.prof}</p>
                          </div>
                        ))}
                      </div>
                    </>
                  )}

                  {activeTab === 'finances' && (
                    <>
                      <div className="rounded-xl px-5 py-4 bg-gradient-to-r from-[#2329A8] to-[#355CF5] text-white">
                        <p className="font-display text-base sm:text-lg font-bold">
                          Scolarité FCFA, Mobile Money &amp; Vacations RH
                        </p>
                        <p className="text-xs text-white/80 mt-0.5">
                          MTN MoMo, Moov Money, Celtiis · Reçus PDF et état de paie mensuel
                        </p>
                      </div>
                      <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div className="p-4 rounded-xl bg-[#f6f8fc] dark:bg-[#1b224a]">
                          <p className="text-[11px] text-[#5a607a] dark:text-[#b4bddf]">Encaissé (FCFA)</p>
                          <p className="mt-1 font-display text-xl font-extrabold text-[#2329A8] dark:text-[#93c5fd] tabular-nums">
                            18 450 000
                          </p>
                        </div>
                        <div className="p-4 rounded-xl bg-[#fff7f3] dark:bg-[#2a1a1a]">
                          <p className="text-[11px] text-[#5a607a] dark:text-[#b4bddf]">Dépenses &amp; Paie</p>
                          <p className="mt-1 font-display text-xl font-extrabold text-[#FF6624] tabular-nums">
                            6 120 000
                          </p>
                        </div>
                        <div className="p-4 rounded-xl bg-[#f0fdf4] dark:bg-[#132c23]">
                          <p className="text-[11px] text-[#5a607a] dark:text-[#b4bddf]">Solde net</p>
                          <p className="mt-1 font-display text-xl font-extrabold text-[#15803d] dark:text-[#86efac] tabular-nums">
                            +12 330 000
                          </p>
                        </div>
                      </div>
                    </>
                  )}

                  {activeTab === 'examens' && (
                    <>
                      <div className="rounded-xl px-5 py-4 bg-gradient-to-r from-[#2329A8] to-[#355CF5] text-white">
                        <p className="font-display text-base sm:text-lg font-bold">
                          Examens blancs CEP / BEPC / BAC &amp; ScolaBot IA
                        </p>
                        <p className="text-xs text-white/80 mt-0.5">
                          Préparation nationale et assistant IA connecté aux données autorisées
                        </p>
                      </div>
                      <div className="p-4 rounded-xl bg-[#090d2e] text-white space-y-2">
                        <p className="text-xs font-bold text-[#EE9B29]">
                          ScolaBot IA · Question d&apos;un enseignant
                        </p>
                        <p className="text-xs text-white/85">
                          « Donne-moi les élèves de 3ème M A sous 10 en Maths avant le BEPC blanc. »
                        </p>
                        <p className="text-xs text-[#93c5fd]">
                          Réponse instantanée issue uniquement des classes autorisées de l&apos;enseignant.
                        </p>
                      </div>
                    </>
                  )}
                </div>
              </div>

              {/* 4 badges sous l'aperçu */}
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                {activeModule.badges.map((badge) => (
                  <div
                    key={badge}
                    className="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-[#f6f8fc] dark:bg-[#141a3a] text-[13px] font-semibold text-[#181b2e] dark:text-[#eef1ff]"
                  >
                    <Check className="w-4 h-4 text-[#2329A8] dark:text-[#93c5fd] flex-shrink-0" />
                    <span>{badge}</span>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ================================================================
          6. FOCUS BULLETINS — MAQUETTE HTML RÉALISTE + VÉRIFICATION QR
         ================================================================ */}
      <section className="py-20 lg:py-28 bg-[#f6f8fc] dark:bg-[#0f142e]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <div className="lg:col-span-6 space-y-5">
              <div className="flex items-center gap-3 text-[11.5px] font-bold uppercase tracking-[0.14em] text-[#2329A8] dark:text-[#93c5fd]">
                <span className="w-7 h-[2px] bg-[#2329A8] dark:bg-[#93c5fd]" />
                <span>Bulletins</span>
              </div>
              <h2 className="font-display text-3xl sm:text-4xl lg:text-[40px] font-extrabold tracking-tight text-[#181b2e] dark:text-white leading-[1.12]">
                Des bulletins impeccables, calculés pour vous.
              </h2>
              <p className="text-[15.5px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
                Chaque bulletin applique automatiquement les coefficients de l&apos;arrêté MESTFP 2024
                et porte le logo, le cachet et le QR code de vérification de votre établissement.
              </p>

              <ul className="space-y-3 text-[14px] text-[#181b2e] dark:text-[#e2e7ff]">
                {[
                  'Moyennes, coefficients officiels et rangs calculés automatiquement',
                  'Lecture et Communication écrite séparées en 4ème et 3ème',
                  'En-tête officiel République du Bénin + signature numérisée',
                  'QR code d\'authenticité scannable par les parents et écoles',
                  'Impression groupée par classe ou duplicata en un clic',
                ].map((pt) => (
                  <li key={pt} className="flex items-start gap-2.5">
                    <Check className="w-4 h-4 text-[#2329A8] dark:text-[#93c5fd] mt-0.5 flex-shrink-0" />
                    <span>{pt}</span>
                  </li>
                ))}
              </ul>

              <form
                onSubmit={handleVerifySubmit}
                className="pt-3 flex flex-col sm:flex-row gap-2.5 max-w-lg"
              >
                <div className="relative flex-1">
                  <QrCode className="w-4 h-4 text-[#5a607a] absolute left-3.5 top-1/2 -translate-y-1/2" />
                  <input
                    type="text"
                    value={qrToken}
                    onChange={(e) => setQrToken(e.target.value)}
                    placeholder="Vérifier un code QR de bulletin ou reçu…"
                    className="w-full pl-10 pr-3 py-3 rounded-full bg-white dark:bg-[#141a3a] border border-[#dce2f0] dark:border-[#2e3870] text-xs text-[#181b2e] dark:text-white focus:outline-none focus:border-[#355CF5]"
                  />
                </div>
                <button
                  type="submit"
                  className="inline-flex items-center justify-center gap-1.5 px-5 py-3 rounded-full bg-[#2329A8] hover:bg-[#1b2085] text-white text-xs font-bold transition-colors"
                >
                  <Search className="w-3.5 h-3.5" />
                  Vérifier
                </button>
              </form>
            </div>

            <div className="lg:col-span-6">
              <div className="rounded-2xl bg-white dark:bg-[#141a3a] p-6 sm:p-7 scolaris-elev-card">
                <div className="flex items-start justify-between gap-4 pb-4 border-b border-[#edf0f7] dark:border-[#252d5c]">
                  <div>
                    <p className="text-[10px] font-bold uppercase tracking-wider text-[#5a607a] dark:text-[#93c5fd]">
                      République du Bénin · MESTFP
                    </p>
                    <p className="mt-0.5 font-display text-base font-extrabold text-[#2329A8] dark:text-white">
                      CEG LES COCOTIERS — COTONOU
                    </p>
                    <p className="text-[11.5px] text-[#5a607a] dark:text-[#b4bddf]">
                      Bulletin du 1er Trimestre · 3ème M A · 2025-2026
                    </p>
                  </div>
                  <div className="px-3 py-1 rounded-lg border-2 border-[#15803d] text-[#15803d] dark:border-[#86efac] dark:text-[#86efac] text-[10px] font-extrabold tracking-widest uppercase">
                    VALIDÉ
                  </div>
                </div>

                <div className="mt-3 overflow-x-auto">
                  <table className="w-full text-xs text-left">
                    <thead>
                      <tr className="border-b border-[#edf0f7] dark:border-[#252d5c] text-[#5a607a] dark:text-[#b4bddf]">
                        <th className="py-2.5">Matière</th>
                        <th className="py-2.5 text-center">Coef</th>
                        <th className="py-2.5 text-right">Moy /20</th>
                        <th className="py-2.5 text-right">Rang</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-[#f3f5fb] dark:divide-[#202752]">
                      {[
                        ['Mathématiques', '3', '16,50', '1er'],
                        ['PCT', '2', '15,25', '2e'],
                        ['SVT', '2', '14,80', '3e'],
                        ['Français — Lecture', '2', '14,00', '4e'],
                        ['Français — Comm. écrite', '2', '13,75', '5e'],
                        ['Anglais', '2', '15,00', '2e'],
                      ].map(([mat, coef, moy, rang]) => (
                        <tr key={mat}>
                          <td className="py-2.5 font-medium text-[#181b2e] dark:text-white">{mat}</td>
                          <td className="py-2.5 text-center text-[#5a607a] dark:text-[#b4bddf] tabular-nums">{coef}</td>
                          <td className="py-2.5 text-right font-bold text-[#181b2e] dark:text-white tabular-nums">{moy}</td>
                          <td className="py-2.5 text-right text-[#2329A8] dark:text-[#93c5fd] font-bold">{rang}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>

                <div className="mt-5 pt-4 border-t border-[#edf0f7] dark:border-[#252d5c] flex flex-wrap items-center justify-between gap-4">
                  <div className="flex items-center gap-6">
                    <div>
                      <p className="text-[10px] uppercase tracking-wider text-[#5a607a] dark:text-[#b4bddf]">
                        Moyenne générale
                      </p>
                      <p className="font-display text-2xl font-extrabold text-[#2329A8] dark:text-[#93c5fd] tabular-nums">
                        14,96 / 20
                      </p>
                    </div>
                    <div>
                      <p className="text-[10px] uppercase tracking-wider text-[#5a607a] dark:text-[#b4bddf]">
                        Rang · Mention
                      </p>
                      <p className="text-xs font-bold text-[#181b2e] dark:text-white">
                        2e / 46 · Félicitations
                      </p>
                    </div>
                  </div>
                  <div className="flex items-center gap-2.5 px-3.5 py-2 rounded-xl bg-[#f6f8fc] dark:bg-[#1b224a]">
                    <QrCode className="w-7 h-7 text-[#2329A8] dark:text-[#93c5fd]" />
                    <div className="text-[10px] leading-tight text-[#5a607a] dark:text-[#b4bddf]">
                      <p className="font-bold text-[#181b2e] dark:text-white">Authentifié</p>
                      <p>Scan QR en ligne</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ================================================================
          7. CHRONOLOGIE D'UNE ANNÉE SCOLAIRE (6 ÉTAPES)
         ================================================================ */}
      <section className="py-20 lg:py-28 bg-white dark:bg-[#0b0e20]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <ScrollReveal>
            <div className="max-w-2xl">
              <div className="flex items-center gap-3 text-[11.5px] font-bold uppercase tracking-[0.14em] text-[#2329A8] dark:text-[#93c5fd]">
                <span className="w-7 h-[2px] bg-[#2329A8] dark:bg-[#93c5fd]" />
                <span>Une année avec Scolaris</span>
              </div>
              <h2 className="mt-3 font-display text-3xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight text-[#181b2e] dark:text-white">
                De la rentrée aux résultats, chaque étape est prévue.
              </h2>
            </div>
          </ScrollReveal>

          <div className="mt-12 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {ETAPES_ANNEE.map((etape, i) => (
              <ScrollReveal key={etape.periode} delay={i * 60}>
                <div className="h-full rounded-2xl bg-[#f6f8fc] dark:bg-[#141a3a] p-7">
                  <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white dark:bg-[#1d275c] text-[#2329A8] dark:text-[#93c5fd] text-[10.5px] font-bold tracking-wider scolaris-elev-pill">
                    <Clock className="w-3 h-3" />
                    {etape.periode}
                  </span>
                  <h3 className="mt-4 font-display text-lg font-bold text-[#181b2e] dark:text-white">
                    {etape.titre}
                  </h3>
                  <p className="mt-2 text-[14px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
                    {etape.desc}
                  </p>
                </div>
              </ScrollReveal>
            ))}
          </div>
        </div>
      </section>

      {/* ================================================================
          8. FOCUS ENSEIGNANTS — 2 IPHONES RÉALISTES À GAUCHE + TEXTE À DROITE
         ================================================================ */}
      <section className="py-20 lg:py-28 bg-[#f6f8fc] dark:bg-[#0f142e] overflow-hidden">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-14 items-center">
            {/* Gauche : Panneau incliné + 2 iPhones verticaux décalés + carte flottante */}
            <div className="lg:col-span-6 relative flex justify-center">
              <div className="relative w-full max-w-[500px] py-6">
                {/* Panneau rectangulaire gris-bleu pâle incliné derrière les téléphones */}
                <div
                  aria-hidden="true"
                  className="hidden sm:block absolute inset-x-6 top-16 bottom-2 rounded-[32px] bg-[#e4ebf7] dark:bg-[#1a224d] -rotate-3"
                />

                <div className="relative flex flex-col sm:flex-row items-center sm:items-start justify-center gap-5">
                  {/* iPhone 1 (Gauche, plus bas) : Appel en classe */}
                  <div className="relative sm:mt-12 w-[238px] rounded-[34px] border-[5px] border-[#111428] !bg-white !text-[#181b2e] overflow-hidden scolaris-elev-mockup flex-shrink-0">
                    {/* Barre d'état + Dynamic Island */}
                    <div className="pt-2.5 pb-1.5 px-4 !bg-white flex items-center justify-between text-[9.5px] font-bold !text-[#181b2e]">
                      <span>09:30</span>
                      <span className="w-16 h-4 rounded-full bg-[#111428]" />
                      <span>4G 82%</span>
                    </div>
                    {/* App header */}
                    <div className="px-3.5 py-2 border-b border-[#edf0f7] flex items-center justify-between">
                      <div className="flex items-center gap-1.5">
                        <span className="w-5 h-5 rounded-md bg-[#2329A8] text-white flex items-center justify-center">
                          <GraduationCap className="w-3 h-3" />
                        </span>
                        <span className="text-[11px] font-extrabold !text-[#181b2e]">Scolaris</span>
                      </div>
                      <Menu className="w-3.5 h-3.5 !text-[#5a607a]" />
                    </div>

                    {/* Liste d'appel avec switches iOS */}
                    <div className="p-3 space-y-2.5 text-[10px] !bg-white">
                      {[
                        { nom: 'Rodrigue GBAGUIDI', mat: '26A004', absent: false },
                        { nom: 'Fifamè HOUNKPE', mat: '26A005', absent: false },
                        { nom: 'Sylvain KPADE', mat: '26A006', absent: false },
                        { nom: 'Estelle SOSSOU', mat: '26A007', absent: true, justifiee: true },
                        { nom: 'Brice ZANNOU', mat: '26A008', absent: false },
                      ].map((el) => (
                        <div
                          key={el.mat}
                          className="flex items-center justify-between gap-1.5 pb-2 border-b border-[#f3f5fa] last:border-b-0 last:pb-0"
                        >
                          <div className="min-w-0">
                            <p className="font-semibold !text-[#181b2e] truncate">{el.nom}</p>
                            <p className="text-[8.5px] !text-[#7c839e] font-mono">— {el.mat}</p>
                          </div>
                          <div className="flex items-center gap-1 flex-shrink-0">
                            {el.justifiee && (
                              <span className="px-1.5 py-0.5 rounded bg-[#fef3c7] text-[#b45309] text-[8px] font-bold">
                                Justifiée
                              </span>
                            )}
                            <div
                              className={cn(
                                'w-7 h-4 rounded-full p-0.5 flex items-center',
                                el.absent ? 'bg-[#dc2626] justify-end' : 'bg-[#dde2ee] justify-start'
                              )}
                            >
                              <span className="w-3 h-3 rounded-full bg-white block" />
                            </div>
                          </div>
                        </div>
                      ))}

                      <div className="pt-1">
                        <div className="w-full py-2 rounded-lg bg-[#2329A8] text-white text-center text-[10px] font-bold">
                          Enregistrer
                        </div>
                      </div>

                      <div className="pt-2 border-t border-[#edf0f7]">
                        <p className="text-[8px] font-bold uppercase tracking-wider !text-[#7c839e]">
                          Dernières séances signalées
                        </p>
                        <p className="mt-0.5 text-[8.5px] !text-[#5a607a]">
                          08/10/2026 — <span className="text-[#15803d] font-semibold">aucun absent</span>
                        </p>
                      </div>
                    </div>
                  </div>

                  {/* iPhone 2 (Droite, plus haut) : Notes — Trimestre 1 */}
                  <div className="relative w-[238px] rounded-[34px] border-[5px] border-[#111428] !bg-white !text-[#181b2e] overflow-hidden scolaris-elev-mockup flex-shrink-0">
                    {/* Barre d'état + Dynamic Island */}
                    <div className="pt-2.5 pb-1.5 px-4 !bg-white flex items-center justify-between text-[9.5px] font-bold !text-[#181b2e]">
                      <span>09:30</span>
                      <span className="w-16 h-4 rounded-full bg-[#111428]" />
                      <span>4G 82%</span>
                    </div>
                    {/* App header */}
                    <div className="px-3.5 py-2 border-b border-[#edf0f7] flex items-center justify-between">
                      <div className="flex items-center gap-1.5">
                        <span className="w-5 h-5 rounded-md bg-[#2329A8] text-white flex items-center justify-center">
                          <GraduationCap className="w-3 h-3" />
                        </span>
                        <span className="text-[11px] font-extrabold !text-[#181b2e]">Scolaris</span>
                      </div>
                      <Menu className="w-3.5 h-3.5 !text-[#5a607a]" />
                    </div>

                    <div className="p-3 space-y-2.5 !bg-white">
                      <div className="flex items-center justify-between gap-2 text-[9px]">
                        <span className="px-2 py-1 rounded border border-[#e2e6f0] !text-[#5a607a]">
                          ← Retour
                        </span>
                        <span className="font-bold !text-[#2329A8]">Notes — Trimestre 1</span>
                      </div>

                      <div className="rounded-xl p-2.5 bg-[#16206b] text-white">
                        <p className="text-[7.5px] uppercase tracking-wider text-white/70">
                          Notes (Interrogations + Devoirs)
                        </p>
                        <p className="mt-0.5 text-[10px] font-bold leading-snug">
                          Classe 6ème M A · Mathématiques
                        </p>
                      </div>

                      <div className="flex items-center justify-between text-[8.5px]">
                        <span className="!text-[#5a607a] font-medium">▸ Changer de classe</span>
                        <span className="px-2 py-0.5 rounded border border-[#e2e6f0] !text-[#181b2e] font-semibold">
                          Imprimer
                        </span>
                      </div>

                      {/* Mini tableau de notes réaliste */}
                      <table className="w-full text-[8.5px] text-left">
                        <thead>
                          <tr className="border-b border-[#edf0f7] !text-[#7c839e]">
                            <th className="py-1">Élève</th>
                            <th className="py-1 text-center">Sx</th>
                            <th className="py-1 text-right">Int 1</th>
                            <th className="py-1 text-right">Int 2</th>
                          </tr>
                        </thead>
                        <tbody className="divide-y divide-[#f3f5fa]">
                          {[
                            { nom: 'ADANDE Clarisse', sx: 'F', n1: '12,00', n2: '14,0', ok1: true, ok2: true },
                            { nom: 'AKPO Junior', sx: 'M', n1: '8,50', n2: '11,0', ok1: false, ok2: true },
                            { nom: 'DOSSOU Mireille', sx: 'F', n1: '15,25', n2: '16,0', ok1: true, ok2: true },
                            { nom: 'GBAGUIDI Rodrigue', sx: 'M', n1: '10,00', n2: '9,00', ok1: true, ok2: false },
                            { nom: 'HOUNKPE Fifamè', sx: 'F', n1: '13,00', n2: '12,5', ok1: true, ok2: true },
                          ].map((row) => (
                            <tr key={row.nom}>
                              <td className="py-1.5 font-semibold !text-[#181b2e] truncate max-w-[92px]">
                                {row.nom}
                              </td>
                              <td className="py-1.5 text-center">
                                <span
                                  className={cn(
                                    'px-1 py-0.5 rounded text-[7.5px] font-bold',
                                    row.sx === 'F'
                                      ? 'bg-[#fce7f3] text-[#be185d]'
                                      : 'bg-[#dbeafe] text-[#1d4ed8]'
                                  )}
                                >
                                  {row.sx}
                                </span>
                              </td>
                              <td
                                className={cn(
                                  'py-1.5 text-right font-bold tabular-nums',
                                  row.ok1 ? 'text-[#15803d]' : 'text-[#dc2626]'
                                )}
                              >
                                {row.n1}
                              </td>
                              <td
                                className={cn(
                                  'py-1.5 text-right font-bold tabular-nums',
                                  row.ok2 ? 'text-[#15803d]' : 'text-[#dc2626]'
                                )}
                              >
                                {row.n2}
                              </td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>

                {/* Carte flottante blanche chevauchant le haut-gauche du 1er téléphone */}
                <div className="hidden sm:flex items-center gap-3 absolute left-0 top-24 px-4 py-3 rounded-2xl !bg-white !text-[#181b2e] scolaris-elev-card">
                  <span className="w-9 h-9 rounded-xl bg-[#eef2ff] text-[#2329A8] flex items-center justify-center flex-shrink-0">
                    <UserCheck className="w-4 h-4" />
                  </span>
                  <div className="leading-tight">
                    <p className="text-xs font-extrabold !text-[#181b2e]">Appel enregistré</p>
                    <p className="text-[11px] !text-[#5a607a]">6ème A · 2 absences</p>
                  </div>
                </div>
              </div>
            </div>

            {/* Droite : Texte + 5 points + bouton pill plein */}
            <div className="lg:col-span-6 space-y-5">
              <div className="flex items-center gap-3 text-[11.5px] font-bold uppercase tracking-[0.14em] text-[#2329A8] dark:text-[#93c5fd]">
                <span className="w-7 h-[2px] bg-[#2329A8] dark:bg-[#93c5fd]" />
                <span>Enseignants</span>
              </div>
              <h2 className="font-display text-3xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight text-[#181b2e] dark:text-white leading-[1.12]">
                Le métier d&apos;enseignant,{' '}
                <span className="scolaris-highlight">dans le téléphone.</span>
              </h2>
              <p className="text-[15.5px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
                Les enseignants n&apos;ont plus à attendre une salle informatique : tout se fait
                depuis leur téléphone, en classe ou à la maison.
              </p>
              <ul className="space-y-3 text-[14px] text-[#181b2e] dark:text-[#e2e7ff]">
                {[
                  'Saisie des interrogations et des devoirs, moyennes calculées automatiquement',
                  'Appel en classe : absences signalées aux parents en quelques touches',
                  'Cahier de texte, emploi du temps personnel et suivi des vacations',
                  'Certificats de prise de service et états d\'heures téléchargeables',
                  'Assistant ScolaBot IA pour préparer des exercices par niveau',
                ].map((item) => (
                  <li key={item} className="flex items-start gap-3">
                    <span className="mt-0.5 w-5 h-5 rounded-full bg-[#eef2ff] dark:bg-[#1d275c] text-[#2329A8] dark:text-[#93c5fd] flex items-center justify-center flex-shrink-0">
                      <Check className="w-3 h-3" />
                    </span>
                    <span>{item}</span>
                  </li>
                ))}
              </ul>
              <div className="pt-3">
                <Link
                  to="/connexion"
                  className="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-[#2329A8] hover:bg-[#1b2085] text-white text-sm font-bold transition-colors scolaris-elev-pill"
                >
                  Espace enseignants
                  <ArrowRight className="w-4 h-4" />
                </Link>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ================================================================
          9. PENSÉ POUR LE BÉNIN — GRILLE 3×2 + 2 PHOTOS HD BÉNIN
         ================================================================ */}
      <section className="py-20 lg:py-28 bg-white dark:bg-[#0b0e20]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end">
            <div className="lg:col-span-7">
              <div className="flex items-center gap-3 text-[11.5px] font-bold uppercase tracking-[0.14em] text-[#2329A8] dark:text-[#93c5fd]">
                <span className="w-7 h-[2px] bg-[#2329A8] dark:bg-[#93c5fd]" />
                <span>Pensé pour le Bénin</span>
              </div>
              <h2 className="mt-3 font-display text-3xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight text-[#181b2e] dark:text-white">
                Conçu au Bénin, pour les écoles béninoises.
              </h2>
              <p className="mt-3 text-[15.5px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
                Un logiciel bâti dès le départ pour les programmes nationaux, les réalités de
                classe et les usages FCFA du Bénin.
              </p>
            </div>
            <div className="lg:col-span-5 grid grid-cols-2 gap-4">
              <div className="h-36 rounded-2xl overflow-hidden scolaris-elev-card">
                <img
                  src="/images/benin-lycee-behanzin-1.jpg"
                  alt="Lycée Béhanzin au Bénin"
                  loading="lazy"
                  className="w-full h-full object-cover"
                />
              </div>
              <div className="h-36 rounded-2xl overflow-hidden scolaris-elev-card">
                <img
                  src="/images/benin-pehunco-lycee.jpg"
                  alt="Lycée public au Bénin"
                  loading="lazy"
                  className="w-full h-full object-cover"
                />
              </div>
            </div>
          </div>

          <div className="mt-12 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {ARGUMENTS_BENIN.map((arg, i) => {
              const Icon = arg.icon;
              return (
                <ScrollReveal key={arg.titre} delay={i * 60}>
                  <div className="h-full rounded-2xl bg-[#f6f8fc] dark:bg-[#141a3a] p-7">
                    <div className="w-11 h-11 rounded-xl bg-white dark:bg-[#1d275c] text-[#2329A8] dark:text-[#93c5fd] flex items-center justify-center scolaris-elev-pill">
                      <Icon className="w-5 h-5" />
                    </div>
                    <h3 className="mt-5 font-display text-lg font-bold text-[#181b2e] dark:text-white">
                      {arg.titre}
                    </h3>
                    <p className="mt-2 text-[14px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
                      {arg.desc}
                    </p>
                  </div>
                </ScrollReveal>
              );
            })}
          </div>
        </div>
      </section>

      {/* ================================================================
          10. NOTRE PRÉSENCE — FOND SOMBRE + CARTE D'AFRIQUE DE L'OUEST (BÉNIN)
         ================================================================ */}
      <section
        className="py-20 lg:py-28 text-white"
        style={{
          background:
            'radial-gradient(circle at 25% 30%, rgba(53, 92, 245, 0.25) 0%, transparent 50%), linear-gradient(135deg, #070b26 0%, #0d1547 55%, #121c5e 100%)',
        }}
      >
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center max-w-2xl mx-auto">
            <div className="inline-flex items-center gap-3 text-[11.5px] font-bold uppercase tracking-[0.14em] text-[#93c5fd]">
              <span className="w-6 h-[2px] bg-[#93c5fd]" />
              <span>Notre présence</span>
              <span className="w-6 h-[2px] bg-[#93c5fd]" />
            </div>
            <h2 className="mt-3 font-display text-3xl sm:text-4xl lg:text-[44px] font-extrabold tracking-tight text-white leading-[1.12]">
              Présents partout au Bénin,{' '}
              <span className="px-2 py-0.5 rounded-sm bg-[#EE9B29]/25 text-white">
                près de vous.
              </span>
            </h2>
            <p className="mt-4 text-[15px] text-white/75 leading-relaxed">
              Scolaris accompagne les écoles primaires, collèges et lycées dans les 12 départements
              du Bénin, avec une équipe locale pour installer le logiciel, former vos équipes et
              vous assister toute l&apos;année.
            </p>
          </div>

          <div className="mt-14 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            {/* Gauche : Carte vectorielle de l'Afrique de l'Ouest mettant le Bénin en valeur */}
            <div className="lg:col-span-7">
              <WestAfricaBeninMap />
            </div>

            {/* Droite : Cartes contact glassmorphism sombre façon Scolaria */}
            <div className="lg:col-span-5 space-y-5">
              {/* Carte principale Bénin */}
              <div className="rounded-3xl bg-white/[0.06] border border-white/15 backdrop-blur-sm p-6 sm:p-7 space-y-5">
                <div className="flex items-center gap-3.5">
                  <BeninFlag className="w-8 h-5" />
                  <div>
                    <p className="font-display text-xl font-extrabold text-white">Bénin</p>
                    <p className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#7dd3fc]">
                      <span className="w-2 h-2 rounded-full bg-[#38bdf8]" />
                      En service · 12 départements
                    </p>
                  </div>
                </div>

                <div className="flex flex-wrap gap-2.5">
                  <a
                    href="tel:+2290197000001"
                    className="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/[0.09] hover:bg-white/[0.14] text-xs font-bold text-white transition-colors"
                  >
                    <Phone className="w-3.5 h-3.5 text-[#EE9B29]" />
                    +229 01 97 00 00 01
                  </a>
                  <span className="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/[0.09] text-xs font-semibold text-white/90">
                    <Building2 className="w-3.5 h-3.5 text-[#7dd3fc]" />
                    Cotonou · Parakou
                  </span>
                </div>

                <a
                  href="https://wa.me/2290197000001?text=Bonjour%20Scolaris%20B%C3%A9nin%2C%20je%20souhaite%20une%20d%C3%A9monstration%20pour%20mon%20%C3%A9tablissement."
                  target="_blank"
                  rel="noreferrer"
                  className="w-full inline-flex items-center justify-center gap-2.5 px-6 py-3.5 rounded-full bg-[#25D366] hover:bg-[#1fb857] text-white text-sm font-bold transition-colors"
                >
                  <MessageCircle className="w-4 h-4" />
                  <span>Demander une démo — Bénin</span>
                </a>
              </div>

              {/* Carte couverture nationale 12 départements */}
              <div className="rounded-3xl bg-white/[0.05] border border-white/12 p-6 space-y-3.5">
                <p className="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#EE9B29]">
                  <MapPin className="w-3.5 h-3.5" />
                  Déploiement national (12 départements)
                </p>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                  {POLES_BENIN.map((pole) => (
                    <div
                      key={pole.zone}
                      className="px-3 py-2.5 rounded-xl bg-white/[0.06] border border-white/[0.08]"
                    >
                      <p className="text-[11.5px] font-bold text-white">{pole.zone}</p>
                      <p className="mt-0.5 text-[10.5px] text-white/65 leading-snug">{pole.villes}</p>
                    </div>
                  ))}
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ================================================================
          11. FAQ — ACCORDÉON
         ================================================================ */}
      <section className="py-20 lg:py-28 bg-white dark:bg-[#0b0e20]">
        <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center">
            <div className="inline-flex items-center gap-3 text-[11.5px] font-bold uppercase tracking-[0.14em] text-[#2329A8] dark:text-[#93c5fd]">
              <span className="w-6 h-[2px] bg-[#2329A8] dark:bg-[#93c5fd]" />
              <span>Questions fréquentes</span>
              <span className="w-6 h-[2px] bg-[#2329A8] dark:bg-[#93c5fd]" />
            </div>
            <h2 className="mt-3 font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-[#181b2e] dark:text-white">
              Vous vous demandez peut-être…
            </h2>
          </div>

          <div className="mt-12 divide-y divide-[#e8ecf4] dark:divide-[#232b57] border-y border-[#e8ecf4] dark:border-[#232b57]">
            {FAQS.map((item, idx) => {
              const isOpen = openFaq === idx;
              return (
                <div key={item.q} className="py-5">
                  <button
                    type="button"
                    onClick={() => setOpenFaq(isOpen ? null : idx)}
                    className="w-full flex items-center justify-between gap-4 text-left"
                  >
                    <span className="text-[15.5px] font-bold text-[#181b2e] dark:text-white">
                      {item.q}
                    </span>
                    <ChevronDown
                      className={cn(
                        'w-5 h-5 text-[#2329A8] dark:text-[#93c5fd] flex-shrink-0 transition-transform',
                        isOpen && 'rotate-180'
                      )}
                    />
                  </button>
                  {isOpen && (
                    <p className="mt-3 text-[14.5px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed pr-8">
                      {item.a}
                    </p>
                  )}
                </div>
              );
            })}
          </div>

          <div className="mt-7 text-center">
            <Link
              to="/faq"
              className="inline-flex items-center gap-1.5 text-sm font-bold text-[#2329A8] dark:text-[#93c5fd] hover:underline"
            >
              Toutes les questions
              <ArrowRight className="w-4 h-4" />
            </Link>
          </div>
        </div>
      </section>

      {/* ================================================================
          12. BANNIÈRE CTA FINALE SOMBRE ARRONDIE (STYLE EXACT SCOLARIA)
         ================================================================ */}
      <section className="pb-20 lg:pb-28 px-4 sm:px-6 lg:px-8 bg-white dark:bg-[#0b0e20]">
        <div className="max-w-7xl mx-auto">
          <div
            className="rounded-3xl p-9 sm:p-14 lg:p-16 text-white grid grid-cols-1 lg:grid-cols-12 gap-10 items-center scolaris-elev-mockup"
            style={{
              background:
                'radial-gradient(circle at 85% 20%, rgba(53, 92, 245, 0.35) 0%, transparent 50%), linear-gradient(135deg, #070b26 0%, #101754 55%, #1c2485 100%)',
            }}
          >
            <div className="lg:col-span-7 space-y-4">
              <div className="flex items-center gap-3 text-[11.5px] font-bold uppercase tracking-[0.14em] text-[#EE9B29]">
                <span className="w-7 h-[2px] bg-[#EE9B29]" />
                <span>Passons à l&apos;action</span>
              </div>
              <h2 className="font-display text-3xl sm:text-4xl lg:text-[44px] font-extrabold tracking-tight leading-[1.08]">
                Voyons ensemble comment Scolaris peut servir votre établissement.
              </h2>
              <p className="text-[15px] text-white/75 leading-relaxed max-w-xl">
                Une démonstration en visioconférence ou dans vos locaux au Bénin, sur vos propres
                cas : vos classes, vos coefficients, vos bulletins. Un message déjà rédigé
                s&apos;ouvre dans WhatsApp.
              </p>
            </div>

            <div className="lg:col-span-5 flex flex-col gap-3.5">
              <a
                href="https://wa.me/2290197000001?text=Bonjour%20Scolaris%20B%C3%A9nin%2C%20je%20souhaite%20une%20d%C3%A9monstration%20pour%20mon%20%C3%A9tablissement."
                target="_blank"
                rel="noreferrer"
                className="w-full inline-flex items-center justify-center gap-2.5 px-7 py-4 rounded-full bg-[#25D366] hover:bg-[#1fb857] text-white text-[15px] font-bold transition-colors"
              >
                <MessageCircle className="w-5 h-5" />
                <BeninFlag className="w-5 h-3.5" />
                <span>Démo depuis le Bénin</span>
              </a>
              <Link
                to="/contact?motif=demo"
                className="w-full inline-flex items-center justify-center gap-2 px-7 py-4 rounded-full bg-white/[0.08] hover:bg-white/[0.15] border border-white/30 text-white text-[15px] font-semibold transition-colors"
              >
                Formulaire de demande
                <ArrowRight className="w-4 h-4" />
              </Link>
            </div>
          </div>
        </div>
      </section>

      {/* Bouton flottant WhatsApp Bénin (exactement comme Scolaria) */}
      <a
        href="https://wa.me/2290197000001?text=Bonjour%20Scolaris%20B%C3%A9nin%2C%20j%27ai%20une%20question%20sur%20la%20plateforme."
        target="_blank"
        rel="noreferrer"
        aria-label="Contacter Scolaris Bénin sur WhatsApp"
        className="fixed bottom-6 right-6 z-40 w-14 h-14 rounded-full bg-[#25D366] hover:bg-[#1fb857] text-white flex items-center justify-center transition-transform hover:scale-105 scolaris-elev-fab"
      >
        <MessageCircle className="w-7 h-7" />
      </a>
    </div>
  );
};
