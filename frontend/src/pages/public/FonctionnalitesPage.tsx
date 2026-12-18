import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import {
  ArrowRight,
  Check,
  UserPlus,
  Users,
  Award,
  ClipboardCheck,
  Calendar,
  CreditCard,
  FileCheck2,
  Briefcase,
  Megaphone,
  BarChart3,
  Bot,
  GraduationCap,
  MessageCircle,
} from 'lucide-react';
import { cn } from '../../utils/cn';

type Categorie = 'Tous' | 'Pédagogie' | 'Scolarité' | 'Finances & RH' | 'Familles & IA';

const MODULES: Array<{
  numero: string;
  titre: string;
  categorie: Exclude<Categorie, 'Tous'>;
  icon: React.ComponentType<{ className?: string }>;
  description: string;
  details: string[];
}> = [
  {
    numero: '01',
    titre: 'Élèves, Pré-inscriptions & CSV',
    categorie: 'Scolarité',
    icon: UserPlus,
    description:
      'Portail public de pré-inscription avec pièces jointes, dossiers élèves complets (matricule conservé à vie), réinscription en masse, import CSV en 30 s et planches de cartes scolaires PDF A4.',
    details: ['Pré-inscription publique en ligne', 'Import CSV d\'une classe entière', 'Planches de cartes scolaires PDF A4'],
  },
  {
    numero: '02',
    titre: 'Encadrement & Rôles du collège',
    categorie: 'Scolarité',
    icon: Users,
    description:
      'Gestion des droits adaptée aux établissements béninois : Directeur, Directeur adjoint, Censeur (+ adjoint), Surveillant général (+ adjoint), Préfet de discipline, Comptable et Enseignants.',
    details: ['Affectations classe / matière', 'Professeur principal par classe', 'Matrice de permissions fine'],
  },
  {
    numero: '03',
    titre: 'Primaire CI–CM2 & 14 Séries MESTFP 2024',
    categorie: 'Pédagogie',
    icon: Award,
    description:
      'Cycle primaire complet (CI à CM2 avec compositions) et enseignement secondaire (6ème à Terminale, 14 séries A1 à G3) avec les 57 matières et coefficients officiels de l\'arrêté MESTFP 2024.',
    details: ['Coefficients Niveau + Série + Matière', 'Lecture & Comm. écrite en 4e/3e', 'Trimestres ou semestres'],
  },
  {
    numero: '04',
    titre: 'Notes, Évaluations & Conseil de classe',
    categorie: 'Pédagogie',
    icon: ClipboardCheck,
    description:
      'Interrogations, devoirs, compositions et examens blancs isolés (CEP, BEPC, BAC). Saisie mobile avec virgule décimale et Mode Conseil de Classe pour les appréciations et mentions.',
    details: ['Saisie mobile ultra-rapide', 'Mode Conseil de Classe interactif', 'Examens blancs strictement isolés'],
  },
  {
    numero: '05',
    titre: 'Emploi du temps auto & Cahier de texte',
    categorie: 'Scolarité',
    icon: Calendar,
    description:
      'Générateur automatique d\'emploi du temps sans conflit (classe, enseignant, salle), vues hebdomadaires dédiées et cahier de texte numérique partagé avec les familles et élèves.',
    details: ['Génération automatique sans conflit', 'Cahier de texte & devoirs liés', 'Vues classe, prof et salle'],
  },
  {
    numero: '06',
    titre: 'Scolarité FCFA, Mobile Money & Budget',
    categorie: 'Finances & RH',
    icon: CreditCard,
    description:
      'Barèmes par niveau, tranches, remises, paiement Mobile Money (MTN MoMo, Moov Money, Celtiis), reçus PDF avec QR code, relances d\'impayés et comptabilité des dépenses & budget.',
    details: ['Mobile Money Bénin intégré', 'Reçus PDF numérotés + QR code', 'Suivi budget vs dépenses FCFA'],
  },
  {
    numero: '07',
    titre: 'Bulletins officiels & Documents PDF',
    categorie: 'Pédagogie',
    icon: FileCheck2,
    description:
      'Calcul automatique des moyennes pondérées et rangs. Bulletins scellés en snapshot immuable portant le logo de l\'école, le cachet et la signature numérisée ainsi qu\'un QR code vérifiable.',
    details: ['Logo + cachet & signature numérisée', 'Snapshots scellés anti-altération', 'Vérification publique par QR code'],
  },
  {
    numero: '08',
    titre: 'RH Enseignants, Vacations & Paie PDF',
    categorie: 'Finances & RH',
    icon: Briefcase,
    description:
      'Gestion des contrats (permanents et vacataires), pointage des heures assurées par classe, calcul mensuel automatique en FCFA et génération d\'états de paie PDF prêts à signer.',
    details: ['Contrats permanents & vacataires', 'Pointage des heures assurées', 'État de paie mensuel PDF'],
  },
  {
    numero: '09',
    titre: 'Vie scolaire, Appel & Circulaires',
    categorie: 'Scolarité',
    icon: Megaphone,
    description:
      'Appel numérique par séance, suivi des absences, retards et faits disciplinaires, alertes automatiques aux parents et diffusion de circulaires officielles ciblées.',
    details: ['Appel numérique sur smartphone', 'Seuils d\'absences & alertes', 'Circulaires officielles par classe'],
  },
  {
    numero: '10',
    titre: 'Espace Parents & Espace Élève',
    categorie: 'Familles & IA',
    icon: GraduationCap,
    description:
      'Portail multi-enfants pour les parents (notes, bulletins PDF, absences, Mobile Money) et espace dédié pour chaque élève (moyennes, emploi du temps, devoirs, révisions).',
    details: ['Sélecteur multi-enfants', 'Portail élève dédié', 'Application PWA installable'],
  },
  {
    numero: '11',
    titre: 'Statistiques & Pilotage Direction',
    categorie: 'Finances & RH',
    icon: BarChart3,
    description:
      'Tableaux de bord temps réel pour la direction : taux de réussite par promotion, recouvrement financier FCFA, trésorerie nette, taux d\'absentéisme et exports PDF / CSV Excel FR.',
    details: ['KPIs pédagogiques & financiers', 'Exports PDF A4 et CSV Excel FR', 'Recherche rapide Ctrl+K'],
  },
  {
    numero: '12',
    titre: 'Assistant IA ScolaBot',
    categorie: 'Familles & IA',
    icon: Bot,
    description:
      'Assistant scolaire intelligent connecté en direct aux données autorisées de chaque profil : accompagnement des révisions pour l\'élève, suivi pour le parent, analyses pour l\'enseignant et la direction.',
    details: ['Cloisonnement strict par rôle', 'Réponses sur données réelles', 'Aide aux révisions et exercices'],
  },
];

const CATEGORIES: Categorie[] = ['Tous', 'Pédagogie', 'Scolarité', 'Finances & RH', 'Familles & IA'];

export const FonctionnalitesPage: React.FC = () => {
  const [categorie, setCategorie] = useState<Categorie>('Tous');

  const modulesFiltres =
    categorie === 'Tous' ? MODULES : MODULES.filter((m) => m.categorie === categorie);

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
              <span>12 modules reliés · 100 % Bénin</span>
            </div>
            <h1 className="font-display text-3xl sm:text-5xl font-extrabold tracking-[-0.03em] leading-[1.08] text-white">
              Tous les outils de votre établissement,{' '}
              <span className="bg-gradient-to-r from-[#7dd3fc] via-[#fde68a] to-[#EE9B29] bg-clip-text text-transparent">
                dans un seul système.
              </span>
            </h1>
            <p className="text-[15.5px] text-white/75 leading-relaxed max-w-2xl">
              De la pré-inscription en ligne jusqu&apos;aux bulletins signés par QR code, en passant
              par le Mobile Money FCFA, les emplois du temps automatiques, les vacations RH et
              ScolaBot IA.
            </p>
            <div className="flex flex-wrap gap-3 pt-1">
              <Link
                to="/contact?motif=demo"
                className="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-[#EE9B29] hover:bg-[#e08d1c] text-[#090d2e] text-sm font-bold transition-colors"
              >
                Demander une démonstration
                <ArrowRight className="w-4 h-4" />
              </Link>
              <Link
                to="/pre-inscription/DEMO-LYCEE"
                className="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-white/10 hover:bg-white/15 border border-white/25 text-white text-sm font-semibold transition-colors"
              >
                Tester la pré-inscription
              </Link>
            </div>
          </div>

          <div className="lg:col-span-5">
            <figure className="rounded-3xl overflow-hidden border border-white/15 bg-white/5 scolaris-elev-mockup">
              <img
                src="/images/benin-college-cotonou.jpg"
                alt="Établissement scolaire au Bénin équipé avec Scolaris"
                className="w-full h-60 sm:h-68 object-cover"
              />
            </figure>
          </div>
        </div>
      </section>

      {/* Filtres & Grille des 12 modules */}
      <section className="py-16 lg:py-24 bg-[#f6f8fc] dark:bg-[#0f142e]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
          <div className="flex flex-wrap items-center justify-center gap-2.5">
            {CATEGORIES.map((cat) => (
              <button
                key={cat}
                type="button"
                onClick={() => setCategorie(cat)}
                className={cn(
                  'px-5 py-2.5 rounded-full text-xs font-bold transition-all',
                  categorie === cat
                    ? 'bg-[#2329A8] text-white scolaris-elev-pill'
                    : 'bg-white dark:bg-[#141a3a] text-[#4c536e] dark:text-[#b4bddf] hover:text-[#2329A8] scolaris-elev-pill'
                )}
              >
                {cat}
              </button>
            ))}
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {modulesFiltres.map((mod) => {
              const Icon = mod.icon;
              return (
                <div
                  key={mod.numero}
                  className="h-full rounded-2xl bg-white dark:bg-[#141a3a] p-7 flex flex-col scolaris-elev-card transition-transform hover:-translate-y-1"
                >
                  <div className="flex items-center justify-between gap-3">
                    <div className="w-11 h-11 rounded-xl bg-[#eef2ff] dark:bg-[#1d275c] text-[#2329A8] dark:text-[#93c5fd] flex items-center justify-center">
                      <Icon className="w-5 h-5" />
                    </div>
                    <span className="px-3 py-1 rounded-full bg-[#f6f8fc] dark:bg-[#1b224a] text-[10.5px] font-bold uppercase tracking-wider text-[#355CF5] dark:text-[#93c5fd]">
                      {mod.categorie}
                    </span>
                  </div>

                  <h2 className="mt-5 font-display text-lg font-bold text-[#181b2e] dark:text-white">
                    {mod.titre}
                  </h2>
                  <p className="mt-2 text-[13.5px] text-[#5a607a] dark:text-[#b4bddf] leading-relaxed flex-1">
                    {mod.description}
                  </p>

                  <ul className="mt-5 pt-4 border-t border-[#edf0f7] dark:border-[#232b57] space-y-2">
                    {mod.details.map((d) => (
                      <li
                        key={d}
                        className="flex items-center gap-2 text-xs font-semibold text-[#181b2e] dark:text-[#e2e7ff]"
                      >
                        <Check className="w-3.5 h-3.5 text-[#2329A8] dark:text-[#93c5fd] flex-shrink-0" />
                        <span>{d}</span>
                      </li>
                    ))}
                  </ul>
                </div>
              );
            })}
          </div>
        </div>
      </section>

      {/* Bannière CTA finale sombre */}
      <section className="py-16 lg:py-24 px-4 sm:px-6 lg:px-8 bg-white dark:bg-[#0b0e20]">
        <div className="max-w-7xl mx-auto">
          <div
            className="rounded-3xl p-8 sm:p-12 lg:p-14 text-white grid grid-cols-1 lg:grid-cols-12 gap-8 items-center scolaris-elev-mockup"
            style={{
              background:
                'radial-gradient(circle at 85% 20%, rgba(53, 92, 245, 0.35) 0%, transparent 50%), linear-gradient(135deg, #070b26 0%, #101754 55%, #1c2485 100%)',
            }}
          >
            <div className="lg:col-span-7 space-y-3">
              <p className="text-[11px] font-bold uppercase tracking-[0.14em] text-[#EE9B29]">
                Démonstration sur mesure
              </p>
              <h2 className="font-display text-2xl sm:text-4xl font-extrabold leading-tight">
                Envie de voir ces 12 modules en action sur vos classes ?
              </h2>
              <p className="text-sm sm:text-[15px] text-white/75">
                Présentation en 20 minutes à Cotonou ou en visioconférence, sans engagement.
              </p>
            </div>
            <div className="lg:col-span-5 flex flex-col gap-3">
              <a
                href="https://wa.me/2290197000001?text=Bonjour%20Scolaris%20B%C3%A9nin%2C%20je%20souhaite%20voir%20les%20modules%20en%20d%C3%A9monstration."
                target="_blank"
                rel="noreferrer"
                className="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-[#25D366] hover:bg-[#1fb857] text-white text-sm font-bold transition-colors"
              >
                <MessageCircle className="w-4 h-4" />
                Démo WhatsApp — Bénin
              </a>
              <Link
                to="/tarifs"
                className="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-white/10 hover:bg-white/15 border border-white/25 text-white text-sm font-semibold transition-colors"
              >
                Consulter les formules
                <ArrowRight className="w-4 h-4" />
              </Link>
            </div>
          </div>
        </div>
      </section>
    </div>
  );
};
