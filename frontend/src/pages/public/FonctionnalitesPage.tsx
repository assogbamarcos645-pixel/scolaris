import React from 'react';
import { Link } from 'react-router-dom';
import {
  GraduationCap,
  UserCheck,
  BookOpen,
  ClipboardEdit,
  CalendarClock,
  CreditCard,
  FileBarChart2,
  Users,
  Bell,
  TrendingUp,
  Bot,
  ArrowRight,
  CheckCircle2,
} from 'lucide-react';

const MODULES = [
  {
    titre: 'Gestion des élèves',
    categorie: 'Scolarité',
    icon: <GraduationCap className="w-5 h-5 text-[#355CF5]" />,
    description: 'Dossier complet de l\'apprenant avec matricule national unique conservé à vie (format ANNEE-SEQUENCE), photo d\'identité persistante, liens parentaux, inscriptions, réinscriptions en masse et chronologie des faits actuels.',
    points: ['Matricule unique à vie', 'Fiche modifiable & suivi des faits', 'Documents officiels avec QR code'],
  },
  {
    titre: 'Gestion des enseignants & encadrement',
    categorie: 'Équipe',
    icon: <UserCheck className="w-5 h-5 text-[#2329A8]" />,
    description: 'Organisation fidèle aux collèges et lycées : Directeur, Directeur adjoint, Censeur (+ adjoint), Surveillant général (+ adjoint), Préfet de discipline et Enseignants avec matrice de permissions personnalisable.',
    points: ['Affectations par classe et matière', 'Désignation des professeurs principaux', 'Contrôle d\'accès granulaire par rôle'],
  },
  {
    titre: 'Gestion pédagogique',
    categorie: 'Pédagogie',
    icon: <BookOpen className="w-5 h-5 text-[#FF6624]" />,
    description: 'Structure complète par années scolaires (régime semestriel ou trimestriel), niveaux, classes et séries officielles du Bénin (A1, A2, B, C, D, E, F1 à F4, EA, G1 à G3) avec les 57 matières et coefficients MESTFP 2024.',
    points: ['Grille officielle MESTFP 2024', 'Ajout souple de matières facultatives', 'Séparation examens blancs / notes officielles'],
  },
  {
    titre: 'Notes et évaluations',
    categorie: 'Pédagogie',
    icon: <ClipboardEdit className="w-5 h-5 text-[#355CF5]" />,
    description: 'Grille de saisie rapide utilisable au clavier (Tab/Entrée) et sur smartphone, virgule décimale acceptée, gestion des absents, cycle brouillon / validée / publiée et verrouillage après publication.',
    points: ['Interrogations, devoirs et examens blancs', 'Saisie en lot fluide sur mobile', 'Formule officielle (Moy. interros + D1 + D2) / 3'],
  },
  {
    titre: 'Emploi du temps & Vie scolaire',
    categorie: 'Assiduité',
    icon: <CalendarClock className="w-5 h-5 text-[#EE9B29]" />,
    description: 'Suivi quotidien des séances, appel de classe en lot, enregistrement des absences et retards (type, durée, motif), justification motivée et alertes automatiques au franchissement du seuil d\'absences.',
    points: ['Appel de classe en quelques secondes', 'Seuil d\'alerte paramétrable par école', 'Historique disciplinaire complet'],
  },
  {
    titre: 'Finances et paiements',
    categorie: 'Finances',
    icon: <CreditCard className="w-5 h-5 text-[#FF6624]" />,
    description: 'Gestion intégrale en FCFA entiers : définition des frais par niveau, remises, paiements partiels, journal de caisse, état des impayés par classe, reçus PDF numérotés avec QR code et relances en masse.',
    points: ['Montants en FCFA sans erreur d\'arrondi', 'Reçus PDF officiels avec logo du collège', 'Suivi du taux de recouvrement en direct'],
  },
  {
    titre: 'Bulletins et résultats',
    categorie: 'Pédagogie',
    icon: <FileBarChart2 className="w-5 h-5 text-[#2329A8]" />,
    description: 'Calcul automatisé des moyennes générales pondérées, rangs et décisions. Chaque bulletin publié est figé dans un snapshot immuable et téléchargeable en PDF individuel ou groupé par classe.',
    points: ['Snapshots scellés anti-altération', 'Impression PDF groupée par classe', 'Code QR de vérification publique'],
  },
  {
    titre: 'Espace parents',
    categorie: 'Familles',
    icon: <Users className="w-5 h-5 text-[#355CF5]" />,
    description: 'Portail dédié avec sélecteur multi-enfants : les parents consultent uniquement les bulletins publiés, les absences, la situation financière, les reçus PDF et les faits de suivi partagés.',
    points: ['Sélecteur multi-enfants intégré', 'Téléchargement direct des bulletins et reçus', 'Isolation stricte des données familiales'],
  },
  {
    titre: 'Communication & Notifications',
    categorie: 'Communication',
    icon: <Bell className="w-5 h-5 text-[#EE9B29]" />,
    description: 'Diffusion ciblée des alertes d\'absence, publications de bulletins et relances d\'impayés via notifications in-app, e-mail et SMS avec historique des envois.',
    points: ['Canaux configurables par établissement', 'Centre de notifications avec statut lu/non lu', 'Traçabilité complète des envois'],
  },
  {
    titre: 'Statistiques & Décisionnel',
    categorie: 'Direction',
    icon: <TrendingUp className="w-5 h-5 text-[#2329A8]" />,
    description: 'Tableaux de bord dynamiques par rôle avec graphiques d\'effectifs, résultats académiques, absentéisme et encaissements sur 30 jours, accompagnés d\'exports PDF A4 et CSV (Excel FR).',
    points: ['Rapports de synthèse PDF A4', 'Exports CSV UTF-8 sécurisés pour Excel', 'Cache intelligent invalidé en temps réel'],
  },
  {
    titre: 'Assistant IA — ScolaBot',
    categorie: 'Intelligence Artificielle',
    icon: <Bot className="w-5 h-5 text-[#FF6624]" />,
    description: 'Assistant scolaire intelligent connecté aux données réelles autorisées de chaque utilisateur : moyennes, simulation d\'objectif de note, absences, impayés, recherche de fiche élève et aide pédagogique.',
    points: ['Connecté aux vraies données en base', 'Permissions strictes par rôle', 'Page centrale + accès rapide flottant'],
  },
];

export const FonctionnalitesPage: React.FC = () => {
  return (
    <div className="space-y-14 pb-16">
      <section className="bg-gradient-to-r from-[#2329A8] to-[#355CF5] text-white py-16">
        <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-4">
          <span className="inline-block px-3 py-1 rounded-full bg-white/15 text-[#EE9B29] text-xs font-semibold">
            11 modules intégrés
          </span>
          <h1 className="font-display text-3xl sm:text-4xl font-extrabold tracking-tight">
            Toutes les fonctionnalités de Scolaris
          </h1>
          <p className="text-sm sm:text-base text-white/85 max-w-2xl mx-auto">
            Une suite complète pensée pour couvrir 100 % des besoins d&apos;un établissement scolaire moderne, sans logiciel externe à bricoler.
          </p>
        </div>
      </section>

      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {MODULES.map((mod) => (
            <div
              key={mod.titre}
              className="bg-white rounded-2xl border border-[#e5d8d0] p-6 flex flex-col justify-between hover:border-[#355CF5] hover:shadow-md transition-all space-y-4"
            >
              <div className="space-y-3">
                <div className="flex items-center justify-between gap-2">
                  <div className="w-11 h-11 rounded-xl bg-[#faf6f3] border border-[#F2E7E1] flex items-center justify-center">
                    {mod.icon}
                  </div>
                  <span className="px-2.5 py-1 rounded-full bg-[#eef2ff] text-[#2329A8] text-[10px] font-bold uppercase tracking-wide">
                    {mod.categorie}
                  </span>
                </div>
                <h2 className="font-display text-lg font-bold text-[#2329A8]">{mod.titre}</h2>
                <p className="text-xs text-[#5a607a] leading-relaxed">{mod.description}</p>
              </div>

              <ul className="pt-3 border-t border-[#F2E7E1] space-y-1.5">
                {mod.points.map((pt) => (
                  <li key={pt} className="flex items-center gap-2 text-xs text-[#181b2e]">
                    <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 flex-shrink-0" />
                    <span>{pt}</span>
                  </li>
                ))}
              </ul>
            </div>
          ))}
        </div>
      </section>

      <section className="max-w-4xl mx-auto px-4 text-center space-y-4">
        <h2 className="font-display text-2xl font-bold text-[#2329A8]">
          Vous souhaitez tester ces modules sur un établissement de démonstration ?
        </h2>
        <div className="flex flex-wrap justify-center gap-3">
          <Link
            to="/contact?motif=demo"
            className="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#FF6624] hover:bg-[#e55517] text-white text-sm font-semibold"
          >
            Demander une démonstration
            <ArrowRight className="w-4 h-4" />
          </Link>
          <Link
            to="/tarifs"
            className="px-6 py-3 rounded-xl border border-[#d6c8bf] bg-white hover:bg-[#faf6f3] text-[#2329A8] text-sm font-semibold"
          >
            Consulter les formules
          </Link>
        </div>
      </section>
    </div>
  );
};
