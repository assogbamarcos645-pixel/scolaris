import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import {
  ArrowRight,
  Check,
  X,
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
} from 'lucide-react';
import { cn } from '../../utils/cn';
import { ScrollReveal } from '../../components/ui/ScrollEffects';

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
  { label: 'Pré-inscriptions en ligne', icon: UserPlus },
  { label: 'Notes & moyennes MESTFP', icon: ClipboardCheck },
  { label: 'Bulletins & QR code', icon: QrCode },
  { label: 'Emplois du temps auto', icon: Calendar },
  { label: 'Absences & discipline', icon: ShieldCheck },
  { label: 'Mobile Money FCFA', icon: CreditCard },
  { label: 'RH & Vacations', icon: Briefcase },
  { label: 'Primaire CI–CM2', icon: GraduationCap },
  { label: '14 Séries Bénin (A1–G3)', icon: Award },
  { label: 'ScolaBot IA', icon: Bot },
];

const KPIS = [
  {
    valeur: '4',
    legende: 'espaces reliés : direction, enseignants, parents et élèves',
  },
  {
    valeur: '8',
    legende: 'modules intégrés entre eux, sans aucune double saisie',
  },
  {
    valeur: '14',
    legende: 'séries officielles du Bénin (A1 à G3) + cycle primaire CI–CM2',
  },
  {
    valeur: '12',
    legende: 'départements couverts sur tout le territoire béninois',
  },
];

const SANS_SCOLARIS = [
  'Des heures à calculer les moyennes et coefficients MESTFP à la main.',
  'Des bulletins recopiés ou saisis dans des fichiers Excel dispersés.',
  'Des cahiers d\'appel et fiches de notes perdus en fin de trimestre.',
  'Des reçus manuscrits difficiles à rapprocher avec la caisse FCFA.',
  'Des parents informés des absences ou impayés bien trop tard.',
  'Des heures de vacation des enseignants recomptées chaque fin de mois.',
];

const AVEC_SCOLARIS = [
  'Coefficients officiels (arrêté MESTFP 2024) et rangs calculés automatiquement.',
  'Bulletins PDF avec logo, cachet numérique et QR code édités en un clic.',
  'Saisie des notes et appel numérique directement sur le téléphone des profs.',
  'Scolarité FCFA, Mobile Money (MTN, Moov, Celtiis) et reçus PDF instantanés.',
  'Parents et élèves suivent notes, absences, devoirs et solde en temps réel.',
  'Pointage des vacations, dépenses, budget et état de paie PDF prêts à signer.',
];

const QUATRE_ESPACES = [
  {
    surtitre: 'DIRECTION & ADMINISTRATION',
    titre: 'Piloter l\'établissement',
    desc: 'Inscriptions, pré-inscriptions, caisse FCFA, dépenses, vacations RH, conseil de classe et éditions PDF officielles.',
    cta: 'Espace administration',
    to: '/connexion',
    photo: '/images/benin-montaigne-cotonou.jpg',
    alt: 'Cour d\'un établissement scolaire au Bénin',
  },
  {
    surtitre: 'ENSEIGNANTS',
    titre: 'Travailler depuis son téléphone',
    desc: 'Saisie des notes avec virgule, appel en classe, cahier de texte, emploi du temps et suivi de ses heures de vacation.',
    cta: 'Espace enseignants',
    to: '/connexion',
    photo: '/images/benin-ecole-229.jpg',
    alt: 'Enseignants et élèves dans une classe au Bénin',
  },
  {
    surtitre: 'PARENTS',
    titre: 'Suivre la scolarité de son enfant',
    desc: 'Résultats en direct, alertes d\'absence, téléchargement des bulletins PDF et paiement Mobile Money sécurisé.',
    cta: 'Espace parents',
    to: '/connexion',
    photo: '/images/benin-notre-dame-cour.jpg',
    alt: 'Établissement scolaire béninois',
  },
  {
    surtitre: 'ÉLÈVES',
    titre: 'Consulter ses notes et réviser',
    desc: 'Moyennes par matière, emploi du temps hebdomadaire, devoirs à faire, bulletins et accompagnement ScolaBot IA.',
    cta: 'Espace élève',
    to: '/connexion',
    photo: '/images/benin-eleves-uniforme-2.jpg',
    alt: 'Élèves en uniforme scolaire au Bénin',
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
    label: 'Élèves & pré-inscriptions',
    subtitle: 'Dossiers, import CSV, pré-inscription publique',
    icon: UserPlus,
    badges: [
      'Pré-inscription en ligne + pièces jointes',
      'Import CSV d\'une classe en 30 secondes',
      'Statut passant ou redoublant',
      'Planches de cartes scolaires PDF A4',
    ],
  },
  {
    id: 'notes',
    label: 'Notes, moyennes & conseil',
    subtitle: 'Interrogations, devoirs, compositions',
    icon: ClipboardCheck,
    badges: [
      'Coefficients officiels MESTFP 2024',
      'Primaire CI–CM2 + Collège & Lycée',
      'Mode Conseil de Classe interactif',
      'Calcul automatique des rangs et mentions',
    ],
  },
  {
    id: 'bulletins',
    label: 'Bulletins & éditions PDF',
    subtitle: 'Cachet numérique, signature et QR code',
    icon: FileCheck2,
    badges: [
      'En-tête officiel + logo de votre école',
      'Cachet & signature du chef d\'établissement',
      'QR code infalsifiable vérifiable en ligne',
      'Impression groupée par classe en 1 clic',
    ],
  },
  {
    id: 'edt',
    label: 'Emplois du temps & devoirs',
    subtitle: 'Génération auto sans conflit & cahier de texte',
    icon: Calendar,
    badges: [
      'Générateur automatique sans chevauchement',
      'Vues par classe, enseignant et salle',
      'Cahier de texte partagé avec parents/élèves',
      'Circulaires officielles ciblées',
    ],
  },
  {
    id: 'finances',
    label: 'Scolarité FCFA, MoMo & RH',
    subtitle: 'Tranches, Mobile Money, dépenses & paie',
    icon: CreditCard,
    badges: [
      'Paiement MTN MoMo, Moov Money & Celtiis',
      'Reçus PDF numérotés & relances impayés',
      'Suivi budget vs dépenses (SBEE, salaires)',
      'Vacations enseignants & état de paie PDF',
    ],
  },
  {
    id: 'examens',
    label: 'Examens blancs & ScolaBot IA',
    subtitle: 'CEP, BEPC, BAC & assistant intelligent',
    icon: Bot,
    badges: [
      'Organisation CEP, BEPC et BAC blancs',
      'ScolaBot connecté aux données autorisées',
      'Taux de réussite par série (A1 à G3)',
      'Application PWA installable sur mobile',
    ],
  },
];

const ETAPES_ANNEE = [
  {
    periode: 'JUILLET — AOÛT',
    titre: 'Rentrée préparée',
    desc: 'Paramétrage des classes, séries MESTFP 2024, barèmes de scolarité FCFA et ouverture des pré-inscriptions en ligne.',
  },
  {
    periode: 'SEPTEMBRE',
    titre: 'Inscriptions & réinscriptions',
    desc: 'Validation des dossiers, réinscription en masse des anciens élèves, import CSV et édition des cartes scolaires.',
  },
  {
    periode: 'OCTOBRE',
    titre: 'Emplois du temps',
    desc: 'Génération automatique des plannings sans conflit de salle ni d\'enseignant, visible immédiatement sur mobile.',
  },
  {
    periode: 'TOUTE L\'ANNÉE',
    titre: 'Évaluations, appel & caisse',
    desc: 'Notes saisies au téléphone, absences notifiées aux parents, encaissements Mobile Money et pointage des vacations.',
  },
  {
    periode: 'FIN DE TRIMESTRE',
    titre: 'Conseil de classe & bulletins',
    desc: 'Appréciations en mode Conseil, génération des bulletins PDF avec cachet + QR code et mise à disposition des familles.',
  },
  {
    periode: 'JUIN — JUILLET',
    titre: 'CEP, BEPC, BAC & bilans',
    desc: 'Examens blancs, moyennes annuelles, décisions de passage, états financiers consolidés et préparation de l\'année suivante.',
  },
];

const ARGUMENTS_BENIN = [
  {
    icon: Award,
    titre: 'Le système éducatif béninois',
    desc: 'Cycle primaire (CI à CM2), premier et second cycle, 14 séries officielles (A1 à G3), coefficients de l\'arrêté MESTFP 2024, CEP, BEPC et BAC.',
  },
  {
    icon: Users,
    titre: 'La réalité des classes',
    desc: 'Grands effectifs, gestion de la conduite, dispenses EPS, statuts passant/redoublant, professeurs permanents et vacataires.',
  },
  {
    icon: Smartphone,
    titre: 'Le téléphone d\'abord (PWA)',
    desc: 'Interface rapide et légère, conçue pour les connexions 3G/4G locales et installable sur Android et iOS sans boutique d\'applications.',
  },
  {
    icon: FileCheck2,
    titre: 'Les documents officiels',
    desc: 'En-tête République du Bénin, logo de votre établissement, cachet et signature numérisée, certificats de scolarité et QR code de contrôle.',
  },
  {
    icon: CreditCard,
    titre: 'Les paiements en FCFA',
    desc: 'Tranches de scolarité par niveau, paiement Mobile Money (MTN, Moov, Celtiis), reçus PDF, suivi des impayés et comptabilité des dépenses.',
  },
  {
    icon: MessageCircle,
    titre: 'Une équipe sur place au Bénin',
    desc: 'Paramétrage initial, reprise de vos listes Excel/CSV, formation de la direction et des enseignants, support réactif sur WhatsApp.',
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
    a: 'Non. Scolaris fonctionne directement depuis un navigateur web sur ordinateur, tablette ou smartphone. Votre établissement dispose de son espace sécurisé et isolé, accessible immédiatement sans serveur local à entretenir.',
  },
  {
    q: 'Pouvez-vous reprendre nos listes d\'élèves existantes sous Excel ?',
    a: 'Oui. L\'outil d\'import CSV intégré permet d\'importer toute une classe ou tout un établissement en quelques secondes, et notre équipe vous accompagne gratuitement lors de la mise en route.',
  },
  {
    q: 'Les coefficients officiels du Bénin (arrêté MESTFP 2024) sont-ils déjà configurés ?',
    a: 'Oui. Toutes les matières et coefficients du primaire (CI–CM2), du premier cycle (6ème à 3ème avec Lecture et Communication écrite) et des 14 séries du second cycle (A1 à G3) sont prêts à l\'emploi.',
  },
  {
    q: 'Comment se passe la formation de la direction et des enseignants ?',
    a: 'Nous assurons une prise en main rapide sur place ou à distance pour le directeur, le censeur, le comptable, les surveillants et les enseignants. La saisie des notes sur téléphone s\'apprend en moins de 15 minutes.',
  },
  {
    q: 'Scolaris gère-t-il les trimestres comme les semestres et les paiements Mobile Money ?',
    a: 'Oui. Chaque établissement choisit son découpage (trimestres ou semestres) et peut encaisser les frais de scolarité en espèces, par virement ou par Mobile Money (MTN MoMo, Moov Money, Celtiis) avec reçu PDF instantané.',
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
          1. HERO SOMBRE INSTITUTIONNEL (2 COLONNES — STYLE SCOLARIA BÉNIN)
         ================================================================ */}
      <section className="relative overflow-hidden bg-[#0b1038] text-white">
        {/* Dégradé bleu nuit + quadrillage géométrique subtil */}
        <div
          className="absolute inset-0 pointer-events-none"
          style={{
            background:
              'linear-gradient(135deg, #090d2e 0%, #141c63 52%, #2329A8 100%)',
          }}
        />
        <div
          className="absolute inset-0 pointer-events-none opacity-[0.07]"
          style={{
            backgroundImage:
              'linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px)',
            backgroundSize: '44px 44px',
          }}
        />

        <div className="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-16 lg:pt-16 lg:pb-24">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-10 items-center">
            {/* Colonne gauche : Badge Bénin + H1 + CTA + Réassurance */}
            <div className="lg:col-span-6 space-y-6">
              <div className="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/20 text-[12px] font-medium text-white/95">
                <BeninFlag />
                <span>Disponible partout au Bénin · Primaire, Collèges &amp; Lycées</span>
              </div>

              <h1 className="font-display text-4xl sm:text-5xl lg:text-[52px] font-extrabold tracking-[-0.03em] leading-[1.06] text-white">
                Toute la vie de votre établissement,{' '}
                <span className="bg-gradient-to-r from-[#93c5fd] via-[#f8d59b] to-[#EE9B29] bg-clip-text text-transparent">
                  dans une seule plateforme.
                </span>
              </h1>

              <p className="text-[15px] sm:text-base text-white/80 leading-relaxed max-w-xl">
                Inscriptions, notes, bulletins officiels MESTFP, emplois du temps, paiements FCFA
                &amp; Mobile Money, vacations RH et examens blancs : Scolaris simplifie le travail
                de la direction, donne aux enseignants un espace sur leur téléphone et ouvre aux
                parents et élèves le suivi en direct.
              </p>

              <div className="flex flex-wrap items-center gap-3 pt-1">
                <Link
                  to="/contact?motif=demo"
                  className="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-[#EE9B29] hover:bg-[#e08d1c] text-[#0b1038] text-sm font-bold transition-colors"
                >
                  Demander une démonstration
                  <ArrowRight className="w-4 h-4" />
                </Link>
                <Link
                  to="/connexion"
                  className="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-white/10 hover:bg-white/15 border border-white/25 text-white text-sm font-semibold transition-colors"
                >
                  Se connecter
                </Link>
              </div>

              <div className="flex flex-wrap items-center gap-x-5 gap-y-2 pt-2 text-[12.5px] text-white/75">
                <span className="inline-flex items-center gap-1.5">
                  <Check className="w-3.5 h-3.5 text-[#EE9B29]" />
                  Ordinateur, tablette et téléphone
                </span>
                <span className="inline-flex items-center gap-1.5">
                  <Check className="w-3.5 h-3.5 text-[#EE9B29]" />
                  Trimestres ou semestres
                </span>
                <span className="inline-flex items-center gap-1.5">
                  <Check className="w-3.5 h-3.5 text-[#EE9B29]" />
                  Accès protégés par profil
                </span>
              </div>
            </div>

            {/* Colonne droite : Mockup composite Desktop + iPhone + 3 pastilles flottantes */}
            <div className="lg:col-span-6 relative">
              <div className="relative pt-4 pb-6 sm:px-2">
                {/* Fenêtre navigateur Desktop */}
                <div className="rounded-2xl border border-white/20 bg-white text-[#181b2e] overflow-hidden">
                  {/* Barre navigateur */}
                  <div className="px-4 py-2.5 bg-[#f4f6fb] border-b border-[#e5e9f2] flex items-center justify-between">
                    <div className="flex items-center gap-1.5">
                      <span className="w-2.5 h-2.5 rounded-full bg-[#ef4444]/80" />
                      <span className="w-2.5 h-2.5 rounded-full bg-[#EE9B29]/90" />
                      <span className="w-2.5 h-2.5 rounded-full bg-[#10b981]/80" />
                    </div>
                    <div className="px-3 py-0.5 rounded-md bg-white border border-[#e5e9f2] text-[10px] font-mono text-[#5a607a]">
                      scolaris.bj/direction/tableau-de-bord
                    </div>
                    <span className="text-[10px] font-semibold text-[#2329A8]">2025-2026</span>
                  </div>

                  {/* Contenu tableau de bord : 2 promotions avec donuts */}
                  <div className="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 gap-4 bg-[#fafbfe]">
                    {/* Carte Promotion 3ème */}
                    <div className="rounded-xl bg-white border border-[#e6eaf4] p-3.5 space-y-3">
                      <div className="flex items-center justify-between">
                        <p className="text-xs font-bold text-[#181b2e]">Promotion 3ème</p>
                        <span className="px-2 py-0.5 rounded-full bg-[#eef2ff] text-[#2329A8] text-[10px] font-semibold">
                          4 classes
                        </span>
                      </div>
                      <div className="flex items-center gap-3">
                        <svg viewBox="0 0 36 36" className="w-16 h-16 flex-shrink-0" aria-hidden="true">
                          <circle cx="18" cy="18" r="14" fill="none" stroke="#eef2ff" strokeWidth="5" />
                          <circle
                            cx="18"
                            cy="18"
                            r="14"
                            fill="none"
                            stroke="#355CF5"
                            strokeWidth="5"
                            strokeDasharray="52 88"
                            strokeDashoffset="22"
                          />
                          <circle
                            cx="18"
                            cy="18"
                            r="14"
                            fill="none"
                            stroke="#FF6624"
                            strokeWidth="5"
                            strokeDasharray="22 88"
                            strokeDashoffset="-30"
                          />
                          <circle
                            cx="18"
                            cy="18"
                            r="14"
                            fill="none"
                            stroke="#EE9B29"
                            strokeWidth="5"
                            strokeDasharray="14 88"
                            strokeDashoffset="-52"
                          />
                        </svg>
                        <div className="space-y-1 text-[11px] flex-1">
                          <div className="flex justify-between">
                            <span className="text-[#5a607a]">3ème M A</span>
                            <span className="font-bold text-[#181b2e] tabular-nums">13,42/20</span>
                          </div>
                          <div className="flex justify-between">
                            <span className="text-[#5a607a]">3ème M B</span>
                            <span className="font-bold text-[#181b2e] tabular-nums">12,68/20</span>
                          </div>
                          <div className="flex justify-between">
                            <span className="text-[#5a607a]">3ème M C</span>
                            <span className="font-bold text-[#181b2e] tabular-nums">11,95/20</span>
                          </div>
                        </div>
                      </div>
                    </div>

                    {/* Carte Promotion Terminale */}
                    <div className="rounded-xl bg-white border border-[#e6eaf4] p-3.5 space-y-3">
                      <div className="flex items-center justify-between">
                        <p className="text-xs font-bold text-[#181b2e]">Terminales D &amp; C</p>
                        <span className="px-2 py-0.5 rounded-full bg-[#fff3eb] text-[#FF6624] text-[10px] font-semibold">
                          MESTFP 2024
                        </span>
                      </div>
                      <div className="space-y-2 text-[11px]">
                        <div>
                          <div className="flex justify-between mb-1">
                            <span className="text-[#5a607a]">Recouvrement FCFA</span>
                            <span className="font-bold text-[#2329A8] tabular-nums">86 %</span>
                          </div>
                          <div className="h-1.5 rounded-full bg-[#eef2ff] overflow-hidden">
                            <div className="h-full w-[86%] bg-[#355CF5] rounded-full" />
                          </div>
                        </div>
                        <div>
                          <div className="flex justify-between mb-1">
                            <span className="text-[#5a607a]">Bulletins validés</span>
                            <span className="font-bold text-[#FF6624] tabular-nums">94 %</span>
                          </div>
                          <div className="h-1.5 rounded-full bg-[#fff3eb] overflow-hidden">
                            <div className="h-full w-[94%] bg-[#FF6624] rounded-full" />
                          </div>
                        </div>
                        <div className="pt-1 flex items-center justify-between text-[10px] text-[#5a607a] border-t border-[#f0f2f8]">
                          <span>Solde net mois</span>
                          <span className="font-bold text-[#059669] tabular-nums">+4 850 000 FCFA</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                {/* Mockup Téléphone superposé (Espace Enseignant) */}
                <div className="mt-4 sm:mt-0 sm:absolute sm:-bottom-4 sm:-left-4 w-full sm:w-[225px] rounded-[22px] border-[3px] border-[#181b2e] bg-white text-[#181b2e] overflow-hidden">
                  <div className="px-3.5 py-2 bg-[#121642] text-white flex items-center justify-between text-[10px]">
                    <span className="font-bold">Scolaris Mobile</span>
                    <span className="text-[#EE9B29] font-semibold">Appel · 6ème A</span>
                  </div>
                  <div className="p-2.5 space-y-1.5 text-[11px]">
                    {[
                      { nom: 'Mireille DOSSOU', code: '26A003', present: true },
                      { nom: 'Rodrigue GBAGUIDI', code: '26A004', present: true },
                      { nom: 'Kévin HOUNTONDJI', code: '26A005', present: false },
                    ].map((el) => (
                      <div
                        key={el.code}
                        className="flex items-center justify-between px-2 py-1.5 rounded-lg bg-[#f6f7fb]"
                      >
                        <div>
                          <p className="font-semibold text-[#181b2e] leading-tight">{el.nom}</p>
                          <p className="text-[9px] text-[#5a607a] font-mono">{el.code}</p>
                        </div>
                        <span
                          className={cn(
                            'px-2 py-0.5 rounded-full text-[9px] font-bold',
                            el.present
                              ? 'bg-[#dcfce7] text-[#15803d]'
                              : 'bg-[#fee2e2] text-[#b91c1c]'
                          )}
                        >
                          {el.present ? 'Présent' : 'Absent'}
                        </span>
                      </div>
                    ))}
                  </div>
                </div>

                {/* Pastilles de notification flottantes */}
                <div className="hidden sm:flex items-center gap-2 absolute -top-2 right-4 px-3 py-1.5 rounded-full bg-white text-[#181b2e] border border-[#e5d8d0] text-[11px] font-semibold scolaris-float">
                  <span className="w-2 h-2 rounded-full bg-[#10b981]" />
                  Notes enregistrées · Mathématiques · 3ème A
                </div>
                <div className="hidden sm:flex items-center gap-2 absolute -bottom-3 right-2 px-3 py-1.5 rounded-full bg-[#121642] text-white border border-white/20 text-[11px] font-semibold scolaris-float-delayed">
                  <span className="w-2 h-2 rounded-full bg-[#EE9B29]" />
                  Versement Mobile Money · Reçu PDF imprimé
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ================================================================
          2. MARQUEE HORIZONTAL + 4 CARTES KPI (FOND CLAIR #faf6f3)
         ================================================================ */}
      <section className="bg-[#faf6f3] dark:bg-[#0f142e] border-b border-[#ece3dd] dark:border-[#232b57] py-12 lg:py-16 overflow-hidden">
        {/* Bandeau défilant de pilules */}
        <div className="relative overflow-hidden mb-10">
          <div className="scolaris-marquee-track gap-3">
            {[...MARQUEE_ITEMS, ...MARQUEE_ITEMS].map((item, idx) => {
              const Icon = item.icon;
              return (
                <div
                  key={`${item.label}-${idx}`}
                  className="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white dark:bg-[#151b3d] border border-[#e5d8d0] dark:border-[#2a3466] text-[12.5px] font-semibold text-[#181b2e] dark:text-[#eef1ff] whitespace-nowrap"
                >
                  <Icon className="w-3.5 h-3.5 text-[#355CF5] dark:text-[#93c5fd]" />
                  <span>{item.label}</span>
                </div>
              );
            })}
          </div>
        </div>

        {/* 4 Cartes KPI */}
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {KPIS.map((kpi, i) => (
              <ScrollReveal key={kpi.valeur} delay={i * 70}>
                <div className="h-full rounded-2xl bg-white dark:bg-[#141a3a] border border-[#e5d8d0] dark:border-[#252d5c] p-6">
                  <p className="font-display text-4xl font-extrabold text-[#2329A8] dark:text-[#93c5fd] tracking-tight tabular-nums">
                    {kpi.valeur}
                  </p>
                  <p className="mt-2.5 text-[13.5px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
                    {kpi.legende}
                  </p>
                </div>
              </ScrollReveal>
            ))}
          </div>
        </div>
      </section>

      {/* ================================================================
          3. QU'EST-CE QUE SCOLARIS ? + COMPARATIF SANS / AVEC
         ================================================================ */}
      <section className="py-16 lg:py-24 bg-white dark:bg-[#0b0e20]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <ScrollReveal>
            <div className="max-w-3xl">
              <div className="flex items-center gap-3 text-[11px] font-bold uppercase tracking-[0.14em] text-[#355CF5] dark:text-[#93c5fd]">
                <span className="w-7 h-[2px] bg-[#FF6624]" />
                <span>Qu&apos;est-ce que Scolaris ?</span>
              </div>
              <h2 className="mt-3 font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-[#181b2e] dark:text-white leading-tight">
                Le logiciel qui gère toute la vie scolaire au Bénin.
              </h2>
              <div className="mt-5 space-y-3 text-[15px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
                <p>
                  Scolaris fonctionne directement en ligne, sans logiciel lourd à installer ni serveur
                  à acheter. Chaque école primaire, collège ou lycée béninois dispose de son propre
                  environnement sécurisé et isolé, avec conservation de tout l&apos;historique d&apos;année en année.
                </p>
                <p>
                  Toutes les règles du système éducatif national sont intégrées nativement : cycle
                  primaire CI–CM2, premier cycle (6ème à 3ème), 14 séries du second cycle (A1 à G3),
                  coefficients de l&apos;arrêté MESTFP 2024 et comptabilité en FCFA.
                </p>
              </div>
            </div>
          </ScrollReveal>

          {/* Comparatif 2 colonnes Sans / Avec */}
          <div className="mt-10 grid grid-cols-1 lg:grid-cols-2 gap-6">
            <ScrollReveal>
              <div className="h-full rounded-2xl border border-[#f0d5c8] dark:border-[#4b2a2a] bg-[#fffaf7] dark:bg-[#1a131c] p-6 sm:p-8">
                <p className="text-xs font-bold uppercase tracking-wider text-[#c2410c] dark:text-[#fb923c]">
                  Sans Scolaris
                </p>
                <h3 className="mt-1 font-display text-xl font-bold text-[#181b2e] dark:text-white">
                  Double saisie, feuilles volantes et retards de fin de trimestre
                </h3>
                <ul className="mt-5 space-y-3">
                  {SANS_SCOLARIS.map((item) => (
                    <li
                      key={item}
                      className="flex items-start gap-3 text-[13.5px] text-[#5a607a] dark:text-[#c7bfd0]"
                    >
                      <span className="mt-0.5 w-5 h-5 rounded-full bg-[#fee2e2] dark:bg-[#3f1d1d] text-[#dc2626] flex items-center justify-center flex-shrink-0">
                        <X className="w-3 h-3" />
                      </span>
                      <span>{item}</span>
                    </li>
                  ))}
                </ul>
              </div>
            </ScrollReveal>

            <ScrollReveal delay={100}>
              <div className="h-full rounded-2xl border border-[#c7d4fe] dark:border-[#2a3b8c] bg-[#f5f8ff] dark:bg-[#11183b] p-6 sm:p-8">
                <p className="text-xs font-bold uppercase tracking-wider text-[#2329A8] dark:text-[#93c5fd]">
                  Avec Scolaris
                </p>
                <h3 className="mt-1 font-display text-xl font-bold text-[#181b2e] dark:text-white">
                  Tout est relié, automatique et vérifiable en temps réel
                </h3>
                <ul className="mt-5 space-y-3">
                  {AVEC_SCOLARIS.map((item) => (
                    <li
                      key={item}
                      className="flex items-start gap-3 text-[13.5px] text-[#181b2e] dark:text-[#e2e7ff]"
                    >
                      <span className="mt-0.5 w-5 h-5 rounded-full bg-[#2329A8] text-white flex items-center justify-center flex-shrink-0">
                        <Check className="w-3 h-3" />
                      </span>
                      <span>{item}</span>
                    </li>
                  ))}
                </ul>
              </div>
            </ScrollReveal>
          </div>
        </div>
      </section>

      {/* ================================================================
          4. QUATRE ESPACES, UNE SEULE PLATEFORME (FOND #faf6f3)
         ================================================================ */}
      <section className="py-16 lg:py-24 bg-[#faf6f3] dark:bg-[#0f142e] border-y border-[#ece3dd] dark:border-[#232b57]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <ScrollReveal>
            <div className="text-center max-w-2xl mx-auto">
              <div className="inline-flex items-center gap-3 text-[11px] font-bold uppercase tracking-[0.14em] text-[#355CF5] dark:text-[#93c5fd]">
                <span className="w-6 h-[2px] bg-[#FF6624]" />
                <span>Quatre espaces, une seule plateforme</span>
                <span className="w-6 h-[2px] bg-[#FF6624]" />
              </div>
              <h2 className="mt-3 font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-[#181b2e] dark:text-white">
                Chacun voit ce qui le concerne,{' '}
                <span className="relative inline-block">
                  <span className="relative z-10">rien de plus.</span>
                  <span className="absolute left-0 right-0 bottom-1 h-2.5 bg-[#EE9B29]/35 dark:bg-[#355CF5]/45 -z-0 rounded-sm" />
                </span>
              </h2>
              <p className="mt-3 text-[15px] text-[#5a607a] dark:text-[#b4bddf]">
                Direction, censeur, surveillant, enseignants, parents et élèves disposent chacun d&apos;un
                portail dédié avec des droits strictement contrôlés.
              </p>
            </div>
          </ScrollReveal>

          <div className="mt-12 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
            {QUATRE_ESPACES.map((espace, i) => (
              <ScrollReveal key={espace.surtitre} delay={i * 75}>
                <Link
                  to={espace.to}
                  className="group flex flex-col h-full rounded-2xl bg-white dark:bg-[#141a3a] border border-[#e5d8d0] dark:border-[#252d5c] hover:border-[#355CF5] overflow-hidden transition-colors"
                >
                  <div className="h-40 overflow-hidden bg-[#ece3dd] dark:bg-[#1b224a]">
                    <img
                      src={espace.photo}
                      alt={espace.alt}
                      loading="lazy"
                      className="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-500"
                    />
                  </div>
                  <div className="p-5 flex-1 flex flex-col">
                    <p className="text-[10.5px] font-bold uppercase tracking-wider text-[#FF6624]">
                      {espace.surtitre}
                    </p>
                    <h3 className="mt-1.5 font-display text-lg font-bold text-[#181b2e] dark:text-white">
                      {espace.titre}
                    </h3>
                    <p className="mt-2 text-[13px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed flex-1">
                      {espace.desc}
                    </p>
                    <span className="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-[#2329A8] dark:text-[#93c5fd] group-hover:gap-2.5 transition-all">
                      {espace.cta}
                      <ArrowRight className="w-3.5 h-3.5" />
                    </span>
                  </div>
                </Link>
              </ScrollReveal>
            ))}
          </div>

          {/* Accès direct pré-inscription publique */}
          <div className="mt-8 flex flex-wrap items-center justify-center gap-3 text-center">
            <span className="text-xs text-[#5a607a] dark:text-[#b4bddf]">
              Besoin de recevoir les dossiers d&apos;admission en ligne ?
            </span>
            <Link
              to="/pre-inscription/DEMO-LYCEE"
              className="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white dark:bg-[#141a3a] border border-[#d6c8bf] dark:border-[#2e3870] hover:border-[#355CF5] text-xs font-bold text-[#2329A8] dark:text-[#93c5fd] transition-colors"
            >
              Tester le formulaire de pré-inscription (DEMO-LYCEE)
              <ArrowRight className="w-3.5 h-3.5" />
            </Link>
          </div>
        </div>
      </section>

      {/* ================================================================
          5. LE LOGICIEL EN ACTION — ONGLETS VERTICAUX (STYLE SCOLARIA)
         ================================================================ */}
      <section className="py-16 lg:py-24 bg-white dark:bg-[#0b0e20]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <ScrollReveal>
            <div className="text-center max-w-2xl mx-auto">
              <div className="inline-flex items-center gap-3 text-[11px] font-bold uppercase tracking-[0.14em] text-[#355CF5] dark:text-[#93c5fd]">
                <span className="w-6 h-[2px] bg-[#FF6624]" />
                <span>Le logiciel en action</span>
                <span className="w-6 h-[2px] bg-[#FF6624]" />
              </div>
              <h2 className="mt-3 font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-[#181b2e] dark:text-white">
                Toute l&apos;année scolaire, module par{' '}
                <span className="relative inline-block">
                  <span className="relative z-10">module.</span>
                  <span className="absolute left-0 right-0 bottom-1 h-2.5 bg-[#355CF5]/25 dark:bg-[#EE9B29]/35 -z-0 rounded-sm" />
                </span>
              </h2>
              <p className="mt-3 text-[15px] text-[#5a607a] dark:text-[#b4bddf]">
                Explorez les écrans clés de Scolaris sur un établissement béninois de démonstration.
              </p>
            </div>
          </ScrollReveal>

          <div className="mt-12 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {/* Colonne gauche : 6 onglets empilés verticalement */}
            <div className="lg:col-span-4 space-y-2.5">
              {MODULE_TABS.map((tab) => {
                const Icon = tab.icon;
                const isActive = tab.id === activeTab;
                return (
                  <button
                    key={tab.id}
                    type="button"
                    onClick={() => setActiveTab(tab.id)}
                    className={cn(
                      'w-full text-left flex items-center gap-3.5 p-3.5 rounded-xl border transition-all',
                      isActive
                        ? 'bg-white dark:bg-[#151c42] border-[#2329A8] dark:border-[#355CF5] border-b-[3px] border-b-[#FF6624]'
                        : 'bg-[#faf6f3]/70 dark:bg-[#111633] border-transparent hover:border-[#e5d8d0] dark:hover:border-[#252d5c]'
                    )}
                  >
                    <div
                      className={cn(
                        'w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 transition-colors',
                        isActive
                          ? 'bg-[#2329A8] text-white'
                          : 'bg-[#eef2ff] dark:bg-[#1c2452] text-[#355CF5] dark:text-[#93c5fd]'
                      )}
                    >
                      <Icon className="w-5 h-5" />
                    </div>
                    <div className="min-w-0">
                      <p
                        className={cn(
                          'text-sm font-bold truncate',
                          isActive
                            ? 'text-[#181b2e] dark:text-white'
                            : 'text-[#444a66] dark:text-[#b4bddf]'
                        )}
                      >
                        {tab.label}
                      </p>
                      <p className="text-[11.5px] text-[#5a607a] dark:text-[#8f99bd] truncate">
                        {tab.subtitle}
                      </p>
                    </div>
                  </button>
                );
              })}
            </div>

            {/* Colonne droite : Aperçu interactif du module + 4 badges */}
            <div className="lg:col-span-8 space-y-4">
              <div className="rounded-2xl border border-[#e5d8d0] dark:border-[#252d5c] bg-[#faf6f3] dark:bg-[#121735] overflow-hidden">
                {/* Barre fenêtre */}
                <div className="px-4 py-3 bg-[#121642] text-white flex items-center justify-between text-xs">
                  <div className="flex items-center gap-2">
                    <span className="w-2.5 h-2.5 rounded-full bg-[#FF6624]" />
                    <span className="font-semibold">{activeModule.label}</span>
                  </div>
                  <span className="text-[11px] text-white/70 font-mono">
                    Lycée Démo Cotonou · 2025-2026
                  </span>
                </div>

                {/* Corps de l'aperçu selon l'onglet */}
                <div className="p-5 sm:p-6 bg-white dark:bg-[#141a3a]">
                  {activeTab === 'eleves' && (
                    <div className="space-y-4">
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <div>
                          <p className="text-sm font-bold text-[#181b2e] dark:text-white">
                            Registre des élèves &amp; Pré-inscriptions en ligne
                          </p>
                          <p className="text-xs text-[#5a607a] dark:text-[#b4bddf]">
                            1 248 inscrits · 18 dossiers en attente de validation
                          </p>
                        </div>
                        <span className="px-3 py-1 rounded-full bg-[#eef2ff] dark:bg-[#1e285c] text-[#2329A8] dark:text-[#93c5fd] text-xs font-bold">
                          Import CSV prêt
                        </span>
                      </div>
                      <div className="overflow-x-auto rounded-xl border border-[#ece3dd] dark:border-[#252d5c]">
                        <table className="w-full text-xs text-left">
                          <thead className="bg-[#faf6f3] dark:bg-[#1b224a] text-[#5a607a] dark:text-[#b4bddf]">
                            <tr>
                              <th className="px-3 py-2.5">Matricule</th>
                              <th className="px-3 py-2.5">Élève</th>
                              <th className="px-3 py-2.5">Classe</th>
                              <th className="px-3 py-2.5">Statut</th>
                            </tr>
                          </thead>
                          <tbody className="divide-y divide-[#f2e7e1] dark:divide-[#232b57]">
                            {[
                              ['BJ-2026-0142', 'AHOUANSOU Prisca', '3ème M A', 'Passant'],
                              ['BJ-2026-0143', 'KOUSSOUHO Joël', 'Tle D 1', 'Passant'],
                              ['BJ-2026-0144', 'SOGLO Mireille', 'CM2 A', 'Nouvelle'],
                              ['BJ-2026-0145', 'ZINSOU Brice', '2nde C', 'Pré-inscrit'],
                            ].map(([mat, nom, cls, st]) => (
                              <tr key={mat}>
                                <td className="px-3 py-2.5 font-mono text-[#2329A8] dark:text-[#93c5fd]">{mat}</td>
                                <td className="px-3 py-2.5 font-semibold text-[#181b2e] dark:text-white">{nom}</td>
                                <td className="px-3 py-2.5 text-[#5a607a] dark:text-[#b4bddf]">{cls}</td>
                                <td className="px-3 py-2.5">
                                  <span className="px-2 py-0.5 rounded-full bg-[#dcfce7] dark:bg-[#143a2b] text-[#15803d] dark:text-[#86efac] font-semibold">
                                    {st}
                                  </span>
                                </td>
                              </tr>
                            ))}
                          </tbody>
                        </table>
                      </div>
                    </div>
                  )}

                  {activeTab === 'notes' && (
                    <div className="space-y-4">
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <div>
                          <p className="text-sm font-bold text-[#181b2e] dark:text-white">
                            Grille de saisie &amp; Mode Conseil de Classe · Tle D 1
                          </p>
                          <p className="text-xs text-[#5a607a] dark:text-[#b4bddf]">
                            Coefficients MESTFP 2024 appliqués : Maths (4), PCT (4), SVT (5)
                          </p>
                        </div>
                        <span className="px-3 py-1 rounded-full bg-[#fff3eb] dark:bg-[#3a1f14] text-[#FF6624] text-xs font-bold">
                          Moyenne classe : 13,18/20
                        </span>
                      </div>
                      <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        {[
                          { nom: 'ADJAHOUN Espoir', moy: '16,45/20', rang: '1er', mention: 'Félicitations' },
                          { nom: 'TOSSA Nadège', moy: '14,90/20', rang: '2e', mention: 'Tableau d\'honneur' },
                          { nom: 'GBEDJI Lionel', moy: '13,20/20', rang: '5e', mention: 'Encouragements' },
                        ].map((row) => (
                          <div
                            key={row.nom}
                            className="p-3.5 rounded-xl border border-[#ece3dd] dark:border-[#252d5c] bg-[#faf6f3]/60 dark:bg-[#1b224a]"
                          >
                            <p className="text-xs font-bold text-[#181b2e] dark:text-white">{row.nom}</p>
                            <p className="mt-1 font-display text-xl font-extrabold text-[#2329A8] dark:text-[#93c5fd] tabular-nums">
                              {row.moy}
                            </p>
                            <p className="mt-1 text-[11px] text-[#5a607a] dark:text-[#b4bddf]">
                              Rang {row.rang} · {row.mention}
                            </p>
                          </div>
                        ))}
                      </div>
                    </div>
                  )}

                  {activeTab === 'bulletins' && (
                    <div className="space-y-4">
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <p className="text-sm font-bold text-[#181b2e] dark:text-white">
                          Édition officielle des bulletins &amp; certificats PDF A4
                        </p>
                        <span className="px-3 py-1 rounded-full bg-[#dcfce7] dark:bg-[#143a2b] text-[#15803d] dark:text-[#86efac] text-xs font-bold">
                          QR Code + Cachet actifs
                        </span>
                      </div>
                      <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        {[
                          'Bulletins trimestriels & semestriels (PDF groupé)',
                          'Relevés de notes & procès-verbaux de conseil',
                          'Certificats de scolarité & attestations',
                          'Planches de cartes scolaires avec photo',
                        ].map((doc) => (
                          <div
                            key={doc}
                            className="flex items-center gap-2.5 p-3 rounded-xl border border-[#ece3dd] dark:border-[#252d5c]"
                          >
                            <FileCheck2 className="w-4 h-4 text-[#355CF5] flex-shrink-0" />
                            <span className="font-medium text-[#181b2e] dark:text-white">{doc}</span>
                          </div>
                        ))}
                      </div>
                    </div>
                  )}

                  {activeTab === 'edt' && (
                    <div className="space-y-3">
                      <p className="text-sm font-bold text-[#181b2e] dark:text-white">
                        Emploi du temps généré sans conflit · 3ème M A
                      </p>
                      <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                        {[
                          { jour: 'Lundi 07h–09h', mat: 'Mathématiques', salle: 'Salle B2 · M. Dossou' },
                          { jour: 'Lundi 09h–11h', mat: 'PCT', salle: 'Labo 1 · M. Agbo' },
                          { jour: 'Mardi 07h–09h', mat: 'Français Lecture', salle: 'Salle B2 · Mme Sossa' },
                          { jour: 'Mardi 10h–12h', mat: 'Anglais', salle: 'Salle B2 · M. Mensah' },
                        ].map((c) => (
                          <div
                            key={c.jour}
                            className="p-3 rounded-xl border border-[#dce4ff] dark:border-[#2a3673] bg-[#f5f8ff] dark:bg-[#1b224a]"
                          >
                            <p className="text-[10px] font-bold text-[#FF6624]">{c.jour}</p>
                            <p className="mt-1 font-bold text-[#181b2e] dark:text-white">{c.mat}</p>
                            <p className="mt-0.5 text-[11px] text-[#5a607a] dark:text-[#b4bddf]">{c.salle}</p>
                          </div>
                        ))}
                      </div>
                    </div>
                  )}

                  {activeTab === 'finances' && (
                    <div className="space-y-4">
                      <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div className="p-3.5 rounded-xl bg-[#f5f8ff] dark:bg-[#1b224a] border border-[#dce4ff] dark:border-[#2a3673]">
                          <p className="text-[11px] text-[#5a607a] dark:text-[#b4bddf]">Recettes scolarité</p>
                          <p className="mt-1 font-display text-lg font-extrabold text-[#2329A8] dark:text-[#93c5fd] tabular-nums">
                            18 450 000 FCFA
                          </p>
                        </div>
                        <div className="p-3.5 rounded-xl bg-[#fffaf7] dark:bg-[#2a1a1a] border border-[#f2d8c9] dark:border-[#4b2d2d]">
                          <p className="text-[11px] text-[#5a607a] dark:text-[#b4bddf]">Dépenses &amp; vacations</p>
                          <p className="mt-1 font-display text-lg font-extrabold text-[#FF6624] tabular-nums">
                            6 120 000 FCFA
                          </p>
                        </div>
                        <div className="p-3.5 rounded-xl bg-[#f0fdf4] dark:bg-[#132c23] border border-[#bbf7d0] dark:border-[#1f4d3b]">
                          <p className="text-[11px] text-[#5a607a] dark:text-[#b4bddf]">Solde net caisse</p>
                          <p className="mt-1 font-display text-lg font-extrabold text-[#15803d] dark:text-[#86efac] tabular-nums">
                            +12 330 000 FCFA
                          </p>
                        </div>
                      </div>
                      <p className="text-xs text-[#5a607a] dark:text-[#b4bddf]">
                        Encaissement Mobile Money (MTN MoMo, Moov Money, Celtiis) intégré, relances
                        d&apos;impayés et état de paie mensuel PDF des enseignants vacataires.
                      </p>
                    </div>
                  )}

                  {activeTab === 'examens' && (
                    <div className="space-y-4">
                      <div className="p-4 rounded-xl bg-[#0b1038] text-white space-y-2">
                        <div className="flex items-center gap-2 text-xs font-bold text-[#EE9B29]">
                          <Bot className="w-4 h-4" />
                          <span>ScolaBot IA · Assistant connecté aux données autorisées</span>
                        </div>
                        <p className="text-xs text-white/80">
                          « Quels élèves de 3ème M A ont moins de 10 en Mathématiques avant le BEPC blanc ? »
                        </p>
                        <p className="text-xs text-[#93c5fd] font-medium">
                          ScolaBot analyse uniquement les classes autorisées de l&apos;utilisateur et
                          propose la liste ciblée + exercices de remédiation.
                        </p>
                      </div>
                    </div>
                  )}
                </div>
              </div>

              {/* 4 badges de fonctionnalités sous l'aperçu */}
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                {activeModule.badges.map((badge) => (
                  <div
                    key={badge}
                    className="flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-[#faf6f3] dark:bg-[#141a3a] border border-[#e5d8d0] dark:border-[#252d5c] text-xs font-semibold text-[#181b2e] dark:text-[#eef1ff]"
                  >
                    <Check className="w-3.5 h-3.5 text-[#355CF5] dark:text-[#93c5fd] flex-shrink-0" />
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
      <section className="py-16 lg:py-24 bg-[#faf6f3] dark:bg-[#0f142e] border-y border-[#ece3dd] dark:border-[#232b57]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
            {/* Gauche : Explication + 5 points + mini vérificateur QR */}
            <div className="lg:col-span-6 space-y-5">
              <div className="flex items-center gap-3 text-[11px] font-bold uppercase tracking-[0.14em] text-[#355CF5] dark:text-[#93c5fd]">
                <span className="w-7 h-[2px] bg-[#FF6624]" />
                <span>Bulletins officiels Bénin</span>
              </div>
              <h2 className="font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-[#181b2e] dark:text-white leading-tight">
                Des bulletins impeccables, calculés pour vous.
              </h2>
              <p className="text-[15px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
                Fini les erreurs de formule en fin de trimestre. Chaque bulletin applique
                automatiquement la grille officielle du Bénin (arrêté MESTFP 2024) et porte le logo,
                le cachet et le QR code unique de votre établissement.
              </p>

              <ul className="space-y-2.5 text-[13.5px] text-[#181b2e] dark:text-[#e2e7ff]">
                {[
                  'Moyennes pondérées, rangs par matière et moyenne générale automatiques',
                  'Lecture et Communication écrite séparées en 4ème et 3ème comme exigé',
                  'En-tête officiel de votre établissement + cachet et signature numérisée',
                  'QR code infalsifiable vérifiable instantanément par les parents',
                  'Impression groupée de toute une classe ou réédition de duplicata en 1 clic',
                ].map((pt) => (
                  <li key={pt} className="flex items-start gap-2.5">
                    <Check className="w-4 h-4 text-[#2329A8] dark:text-[#93c5fd] mt-0.5 flex-shrink-0" />
                    <span>{pt}</span>
                  </li>
                ))}
              </ul>

              {/* Mini vérificateur QR direct */}
              <form
                onSubmit={handleVerifySubmit}
                className="pt-3 flex flex-col sm:flex-row gap-2 max-w-lg"
              >
                <div className="relative flex-1">
                  <QrCode className="w-4 h-4 text-[#5a607a] absolute left-3.5 top-1/2 -translate-y-1/2" />
                  <input
                    type="text"
                    value={qrToken}
                    onChange={(e) => setQrToken(e.target.value)}
                    placeholder="Vérifier un code QR de bulletin ou reçu..."
                    className="w-full pl-10 pr-3 py-2.5 rounded-xl bg-white dark:bg-[#141a3a] border border-[#d6c8bf] dark:border-[#2e3870] text-xs text-[#181b2e] dark:text-white focus:outline-none focus:border-[#355CF5]"
                  />
                </div>
                <button
                  type="submit"
                  className="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#2329A8] hover:bg-[#1b2085] text-white text-xs font-bold transition-colors"
                >
                  <Search className="w-3.5 h-3.5" />
                  Vérifier
                </button>
              </form>
            </div>

            {/* Droite : Maquette HTML réaliste d'un bulletin béninois */}
            <div className="lg:col-span-6">
              <div className="rounded-2xl bg-white dark:bg-[#141a3a] border border-[#d6c8bf] dark:border-[#2a3466] p-5 sm:p-6">
                <div className="flex items-start justify-between gap-4 pb-4 border-b border-[#ece3dd] dark:border-[#252d5c]">
                  <div>
                    <p className="text-[10px] font-bold uppercase tracking-wider text-[#5a607a] dark:text-[#93c5fd]">
                      République du Bénin · MESTFP
                    </p>
                    <p className="mt-0.5 font-display text-sm sm:text-base font-extrabold text-[#2329A8] dark:text-white">
                      CEG LES COCOTIERS — COTONOU
                    </p>
                    <p className="text-[11px] text-[#5a607a] dark:text-[#b4bddf]">
                      Bulletin du 1er Trimestre · Classe : 3ème M A · 2025-2026
                    </p>
                  </div>
                  <div className="px-2.5 py-1 rounded-lg border-2 border-[#15803d] text-[#15803d] dark:border-[#86efac] dark:text-[#86efac] text-[10px] font-extrabold tracking-widest uppercase">
                    VALIDÉ
                  </div>
                </div>

                <div className="mt-3 overflow-x-auto">
                  <table className="w-full text-[11.5px] text-left">
                    <thead>
                      <tr className="border-b border-[#ece3dd] dark:border-[#252d5c] text-[#5a607a] dark:text-[#b4bddf]">
                        <th className="py-2">Matière</th>
                        <th className="py-2 text-center">Coef</th>
                        <th className="py-2 text-right">Moy /20</th>
                        <th className="py-2 text-right">Rang</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-[#f5eee9] dark:divide-[#202752]">
                      {[
                        ['Mathématiques', '3', '16,50', '1er'],
                        ['PCT', '2', '15,25', '2e'],
                        ['SVT', '2', '14,80', '3e'],
                        ['Français — Lecture', '2', '14,00', '4e'],
                        ['Français — Comm. écrite', '2', '13,75', '5e'],
                        ['Anglais', '2', '15,00', '2e'],
                      ].map(([mat, coef, moy, rang]) => (
                        <tr key={mat}>
                          <td className="py-2 font-medium text-[#181b2e] dark:text-white">{mat}</td>
                          <td className="py-2 text-center text-[#5a607a] dark:text-[#b4bddf] tabular-nums">{coef}</td>
                          <td className="py-2 text-right font-bold text-[#181b2e] dark:text-white tabular-nums">{moy}</td>
                          <td className="py-2 text-right text-[#355CF5] dark:text-[#93c5fd] font-semibold">{rang}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>

                <div className="mt-4 pt-4 border-t border-[#ece3dd] dark:border-[#252d5c] flex flex-wrap items-center justify-between gap-4">
                  <div className="flex items-center gap-5">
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
                  <div className="flex items-center gap-2 px-3 py-2 rounded-xl bg-[#faf6f3] dark:bg-[#1b224a] border border-[#e5d8d0] dark:border-[#2a3466]">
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
          7. CHRONOLOGIE D'UNE ANNÉE SCOLAIRE AU BÉNIN (6 ÉTAPES)
         ================================================================ */}
      <section className="py-16 lg:py-24 bg-white dark:bg-[#0b0e20]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <ScrollReveal>
            <div className="max-w-2xl">
              <div className="flex items-center gap-3 text-[11px] font-bold uppercase tracking-[0.14em] text-[#355CF5] dark:text-[#93c5fd]">
                <span className="w-7 h-[2px] bg-[#FF6624]" />
                <span>Une année avec Scolaris</span>
              </div>
              <h2 className="mt-3 font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-[#181b2e] dark:text-white">
                De la rentrée aux examens nationaux, chaque étape est prévue.
              </h2>
            </div>
          </ScrollReveal>

          <div className="mt-10 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            {ETAPES_ANNEE.map((etape, i) => (
              <ScrollReveal key={etape.periode} delay={i * 60}>
                <div className="h-full rounded-2xl border border-[#e5d8d0] dark:border-[#252d5c] bg-[#faf6f3]/50 dark:bg-[#141a3a] p-6">
                  <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#eef2ff] dark:bg-[#1d275c] text-[#2329A8] dark:text-[#93c5fd] text-[10.5px] font-bold tracking-wider">
                    <Clock className="w-3 h-3" />
                    {etape.periode}
                  </span>
                  <h3 className="mt-3 font-display text-lg font-bold text-[#181b2e] dark:text-white">
                    {etape.titre}
                  </h3>
                  <p className="mt-2 text-[13.5px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
                    {etape.desc}
                  </p>
                </div>
              </ScrollReveal>
            ))}
          </div>
        </div>
      </section>

      {/* ================================================================
          8. FOCUS ENSEIGNANTS — DOUBLE MOCKUP MOBILE (FOND #faf6f3)
         ================================================================ */}
      <section className="py-16 lg:py-24 bg-[#faf6f3] dark:bg-[#0f142e] border-y border-[#ece3dd] dark:border-[#232b57]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
            <div className="lg:col-span-6 space-y-5">
              <div className="flex items-center gap-3 text-[11px] font-bold uppercase tracking-[0.14em] text-[#355CF5] dark:text-[#93c5fd]">
                <span className="w-7 h-[2px] bg-[#FF6624]" />
                <span>Enseignants</span>
              </div>
              <h2 className="font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-[#181b2e] dark:text-white leading-tight">
                Le métier d&apos;enseignant, dans le téléphone.
              </h2>
              <p className="text-[15px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
                Pas besoin d&apos;ordinateur pour saisir les notes ou faire l&apos;appel. L&apos;espace
                enseignant est pensé mobile-first pour les salles de classe du Bénin.
              </p>
              <ul className="space-y-2.5 text-[13.5px] text-[#181b2e] dark:text-[#e2e7ff]">
                {[
                  'Saisie rapide des notes au téléphone (virgule acceptée, validation instantanée)',
                  'Appel numérique par séance avec notification directe aux parents',
                  'Cahier de texte et emploi du temps personnel toujours en poche',
                  'Suivi transparent des heures assurées et vacations mensuelles',
                  'Aide pédagogique et préparation d\'exercices avec ScolaBot IA',
                ].map((item) => (
                  <li key={item} className="flex items-start gap-2.5">
                    <Check className="w-4 h-4 text-[#FF6624] mt-0.5 flex-shrink-0" />
                    <span>{item}</span>
                  </li>
                ))}
              </ul>
              <div className="pt-2">
                <Link
                  to="/connexion"
                  className="inline-flex items-center gap-2 text-sm font-bold text-[#2329A8] dark:text-[#93c5fd] hover:underline"
                >
                  Ouvrir l&apos;espace enseignant
                  <ArrowRight className="w-4 h-4" />
                </Link>
              </div>
            </div>

            {/* Droite : 2 écrans téléphone côte à côte + pastille */}
            <div className="lg:col-span-6 relative">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {/* Téléphone 1 : Appel */}
                <div className="rounded-[24px] border-[3px] border-[#181b2e] dark:border-[#3b4785] bg-white dark:bg-[#141a3a] overflow-hidden">
                  <div className="px-4 py-2.5 bg-[#2329A8] text-white flex items-center justify-between text-[11px]">
                    <span className="font-bold">Appel en classe</span>
                    <span>6ème A</span>
                  </div>
                  <div className="p-3.5 space-y-2 text-xs">
                    {[
                      ['AGBO Clarisse', true],
                      ['DOSSOU Yannick', true],
                      ['HOUNKPE Boris', false],
                      ['KIKI Ornella', true],
                      ['SOGLO Franck', false],
                    ].map(([nom, ok]) => (
                      <div
                        key={String(nom)}
                        className="flex items-center justify-between px-2.5 py-2 rounded-lg bg-[#faf6f3] dark:bg-[#1b224a]"
                      >
                        <span className="font-medium text-[#181b2e] dark:text-white">{nom}</span>
                        <span
                          className={cn(
                            'px-2 py-0.5 rounded-full text-[10px] font-bold',
                            ok
                              ? 'bg-[#dcfce7] text-[#15803d]'
                              : 'bg-[#fee2e2] text-[#b91c1c]'
                          )}
                        >
                          {ok ? 'Présent' : 'Absent'}
                        </span>
                      </div>
                    ))}
                  </div>
                </div>

                {/* Téléphone 2 : Saisie des notes */}
                <div className="rounded-[24px] border-[3px] border-[#181b2e] dark:border-[#3b4785] bg-white dark:bg-[#141a3a] overflow-hidden sm:mt-6">
                  <div className="px-4 py-2.5 bg-[#121642] text-white flex items-center justify-between text-[11px]">
                    <span className="font-bold">Devoir n°2 · Maths</span>
                    <span className="text-[#EE9B29]">3ème B</span>
                  </div>
                  <div className="p-3.5 space-y-2 text-xs">
                    {[
                      ['AHOUANSOU Prisca', '16,5'],
                      ['BOTON Wilfried', '13,0'],
                      ['KPODAR Estelle', '15,25'],
                      ['TOGNON Fabrice', '11,5'],
                      ['ZANNOU Grâce', '14,75'],
                    ].map(([nom, note]) => (
                      <div
                        key={nom}
                        className="flex items-center justify-between px-2.5 py-2 rounded-lg bg-[#faf6f3] dark:bg-[#1b224a]"
                      >
                        <span className="font-medium text-[#181b2e] dark:text-white">{nom}</span>
                        <span className="px-2.5 py-0.5 rounded-md bg-white dark:bg-[#141a3a] border border-[#d6c8bf] dark:border-[#2e3870] font-bold text-[#2329A8] dark:text-[#93c5fd] tabular-nums">
                          {note}
                        </span>
                      </div>
                    ))}
                  </div>
                </div>
              </div>

              <div className="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white dark:bg-[#141a3a] border border-[#e5d8d0] dark:border-[#252d5c] text-xs font-semibold text-[#181b2e] dark:text-white">
                <span className="w-2 h-2 rounded-full bg-[#10b981]" />
                Appel enregistré · 6ème A · 2 absences notifiées aux parents
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ================================================================
          9. PENSÉ POUR LE BÉNIN — 6 ARGUMENTS + 2 PHOTOS UNIQUES HD
         ================================================================ */}
      <section className="py-16 lg:py-24 bg-white dark:bg-[#0b0e20]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end">
            <div className="lg:col-span-7">
              <div className="flex items-center gap-3 text-[11px] font-bold uppercase tracking-[0.14em] text-[#355CF5] dark:text-[#93c5fd]">
                <span className="w-7 h-[2px] bg-[#FF6624]" />
                <span>Pensé pour le Bénin</span>
              </div>
              <h2 className="mt-3 font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-[#181b2e] dark:text-white">
                Conçu au Bénin, pour les réalités des écoles béninoises.
              </h2>
              <p className="mt-3 text-[15px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
                Un logiciel pensé dès la première ligne pour les programmes officiels, les
                contraintes terrain et les usages financiers du Bénin.
              </p>
            </div>
            <div className="lg:col-span-5 grid grid-cols-2 gap-3">
              <div className="h-32 sm:h-36 rounded-2xl overflow-hidden border border-[#e5d8d0] dark:border-[#252d5c]">
                <img
                  src="/images/benin-lycee-behanzin-1.jpg"
                  alt="Lycée Béhanzin au Bénin"
                  loading="lazy"
                  className="w-full h-full object-cover"
                />
              </div>
              <div className="h-32 sm:h-36 rounded-2xl overflow-hidden border border-[#e5d8d0] dark:border-[#252d5c]">
                <img
                  src="/images/benin-pehunco-lycee.jpg"
                  alt="Lycée public au Bénin"
                  loading="lazy"
                  className="w-full h-full object-cover"
                />
              </div>
            </div>
          </div>

          <div className="mt-10 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            {ARGUMENTS_BENIN.map((arg, i) => {
              const Icon = arg.icon;
              return (
                <ScrollReveal key={arg.titre} delay={i * 60}>
                  <div className="h-full rounded-2xl border border-[#e5d8d0] dark:border-[#252d5c] bg-[#faf6f3]/50 dark:bg-[#141a3a] p-6">
                    <div className="w-10 h-10 rounded-xl bg-[#eef2ff] dark:bg-[#1d275c] text-[#2329A8] dark:text-[#93c5fd] flex items-center justify-center">
                      <Icon className="w-5 h-5" />
                    </div>
                    <h3 className="mt-4 font-display text-base font-bold text-[#181b2e] dark:text-white">
                      {arg.titre}
                    </h3>
                    <p className="mt-2 text-[13.5px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed">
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
          10. PRÉSENCE NATIONALE AU BÉNIN (12 DÉPARTEMENTS)
         ================================================================ */}
      <section className="py-16 lg:py-24 bg-[#faf6f3] dark:bg-[#0f142e] border-y border-[#ece3dd] dark:border-[#232b57]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div className="lg:col-span-7 space-y-5">
              <div className="flex items-center gap-3 text-[11px] font-bold uppercase tracking-[0.14em] text-[#355CF5] dark:text-[#93c5fd]">
                <span className="w-7 h-[2px] bg-[#FF6624]" />
                <span>Notre présence au Bénin</span>
              </div>
              <h2 className="font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-[#181b2e] dark:text-white">
                Près de votre établissement, dans les 12 départements.
              </h2>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                {POLES_BENIN.map((pole) => (
                  <div
                    key={pole.zone}
                    className="p-3.5 rounded-xl bg-white dark:bg-[#141a3a] border border-[#e5d8d0] dark:border-[#252d5c]"
                  >
                    <p className="flex items-center gap-1.5 text-xs font-bold text-[#2329A8] dark:text-[#93c5fd]">
                      <MapPin className="w-3.5 h-3.5 text-[#FF6624]" />
                      {pole.zone}
                    </p>
                    <p className="mt-1 text-[12px] text-[#5a607a] dark:text-[#b4bddf]">{pole.villes}</p>
                  </div>
                ))}
              </div>
            </div>

            {/* Carte contact Bénin dédiée */}
            <div className="lg:col-span-5">
              <div className="rounded-2xl bg-white dark:bg-[#141a3a] border border-[#d6c8bf] dark:border-[#2a3466] p-6 sm:p-7 space-y-5">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-2.5">
                    <BeninFlag className="w-7 h-5" />
                    <div>
                      <p className="font-display text-lg font-extrabold text-[#181b2e] dark:text-white">
                        Scolaris Bénin
                      </p>
                      <p className="text-xs text-[#5a607a] dark:text-[#b4bddf]">
                        Cotonou &amp; déploiement national
                      </p>
                    </div>
                  </div>
                  <span className="px-2.5 py-1 rounded-full bg-[#dcfce7] dark:bg-[#143a2b] text-[#15803d] dark:text-[#86efac] text-[11px] font-bold">
                    En service
                  </span>
                </div>

                <div className="space-y-2.5 text-sm text-[#181b2e] dark:text-[#eef1ff]">
                  <a
                    href="tel:+2290197000001"
                    className="flex items-center gap-2.5 font-semibold hover:text-[#2329A8] dark:hover:text-[#93c5fd]"
                  >
                    <Phone className="w-4 h-4 text-[#355CF5]" />
                    <span>+229 01 97 00 00 01</span>
                  </a>
                  <p className="flex items-center gap-2.5 text-xs text-[#5a607a] dark:text-[#b4bddf]">
                    <Building2 className="w-4 h-4 text-[#FF6624]" />
                    <span>Installation, import Excel/CSV et formation sur place ou à distance</span>
                  </p>
                </div>

                <div className="space-y-2.5 pt-1">
                  <a
                    href="https://wa.me/2290197000001?text=Bonjour%20Scolaris%20B%C3%A9nin%2C%20je%20souhaite%20une%20d%C3%A9monstration%20pour%20mon%20%C3%A9tablissement."
                    target="_blank"
                    rel="noreferrer"
                    className="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-[#25D366] hover:bg-[#1fb857] text-[#082412] text-sm font-bold transition-colors"
                  >
                    <MessageCircle className="w-4 h-4" />
                    Demander une démo sur WhatsApp
                  </a>
                  <Link
                    to="/contact?motif=demo"
                    className="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-[#faf6f3] dark:bg-[#1b224a] hover:bg-[#eef2ff] dark:hover:bg-[#232c61] border border-[#e5d8d0] dark:border-[#2a3466] text-[#181b2e] dark:text-white text-sm font-semibold transition-colors"
                  >
                    Formulaire de démonstration
                    <ArrowRight className="w-4 h-4" />
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ================================================================
          11. FAQ — ACCORDÉON
         ================================================================ */}
      <section className="py-16 lg:py-24 bg-white dark:bg-[#0b0e20]">
        <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center">
            <div className="inline-flex items-center gap-3 text-[11px] font-bold uppercase tracking-[0.14em] text-[#355CF5] dark:text-[#93c5fd]">
              <span className="w-6 h-[2px] bg-[#FF6624]" />
              <span>Questions fréquentes</span>
              <span className="w-6 h-[2px] bg-[#FF6624]" />
            </div>
            <h2 className="mt-3 font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-[#181b2e] dark:text-white">
              Vous vous demandez peut-être…
            </h2>
          </div>

          <div className="mt-10 divide-y divide-[#ece3dd] dark:divide-[#232b57] border-y border-[#ece3dd] dark:border-[#232b57]">
            {FAQS.map((item, idx) => {
              const isOpen = openFaq === idx;
              return (
                <div key={item.q} className="py-4">
                  <button
                    type="button"
                    onClick={() => setOpenFaq(isOpen ? null : idx)}
                    className="w-full flex items-center justify-between gap-4 text-left"
                  >
                    <span className="text-[15px] font-bold text-[#181b2e] dark:text-white">
                      {item.q}
                    </span>
                    <ChevronDown
                      className={cn(
                        'w-5 h-5 text-[#355CF5] flex-shrink-0 transition-transform',
                        isOpen && 'rotate-180'
                      )}
                    />
                  </button>
                  {isOpen && (
                    <p className="mt-3 text-[14px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed pr-8">
                      {item.a}
                    </p>
                  )}
                </div>
              );
            })}
          </div>

          <div className="mt-6 text-center">
            <Link
              to="/faq"
              className="inline-flex items-center gap-1.5 text-sm font-bold text-[#2329A8] dark:text-[#93c5fd] hover:underline"
            >
              Voir toutes les questions
              <ArrowRight className="w-4 h-4" />
            </Link>
          </div>
        </div>
      </section>

      {/* ================================================================
          12. BANNIÈRE CTA FINALE SOMBRE ARRONDIE (STYLE SCOLARIA)
         ================================================================ */}
      <section className="pb-16 lg:pb-24 px-4 sm:px-6 lg:px-8 bg-white dark:bg-[#0b0e20]">
        <div className="max-w-7xl mx-auto">
          <div
            className="rounded-3xl p-8 sm:p-12 lg:p-14 text-white grid grid-cols-1 lg:grid-cols-12 gap-8 items-center"
            style={{
              background:
                'linear-gradient(135deg, #090d2e 0%, #172070 58%, #2329A8 100%)',
            }}
          >
            <div className="lg:col-span-7 space-y-3">
              <div className="flex items-center gap-3 text-[11px] font-bold uppercase tracking-[0.14em] text-[#EE9B29]">
                <span className="w-7 h-[2px] bg-[#EE9B29]" />
                <span>Passons à l&apos;action</span>
              </div>
              <h2 className="font-display text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight leading-tight">
                Voyons ensemble comment Scolaris peut équiper votre établissement au Bénin.
              </h2>
              <p className="text-sm sm:text-[15px] text-white/80 leading-relaxed max-w-xl">
                Démonstration personnalisée de 20 minutes sur vos propres classes et barèmes, sans
                engagement.
              </p>
            </div>

            <div className="lg:col-span-5 flex flex-col gap-3">
              <a
                href="https://wa.me/2290197000001?text=Bonjour%20Scolaris%20B%C3%A9nin%2C%20je%20souhaite%20planifier%20une%20d%C3%A9monstration."
                target="_blank"
                rel="noreferrer"
                className="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-[#25D366] hover:bg-[#1fb857] text-[#082412] text-sm font-bold transition-colors"
              >
                <MessageCircle className="w-4 h-4" />
                Démo WhatsApp — Bénin (+229)
              </a>
              <Link
                to="/contact?motif=demo"
                className="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-white/10 hover:bg-white/15 border border-white/25 text-white text-sm font-semibold transition-colors"
              >
                Formulaire de demande
                <ArrowRight className="w-4 h-4" />
              </Link>
            </div>
          </div>
        </div>
      </section>

      {/* Bouton flottant WhatsApp Bénin (style Scolaria) */}
      <a
        href="https://wa.me/2290197000001?text=Bonjour%20Scolaris%20B%C3%A9nin%2C%20j%27ai%20une%20question%20sur%20la%20plateforme."
        target="_blank"
        rel="noreferrer"
        aria-label="Contacter Scolaris Bénin sur WhatsApp"
        className="fixed bottom-5 right-5 z-40 w-12 h-12 rounded-full bg-[#25D366] hover:bg-[#1fb857] text-white flex items-center justify-center transition-transform hover:scale-105"
      >
        <MessageCircle className="w-6 h-6" />
      </a>
    </div>
  );
};
