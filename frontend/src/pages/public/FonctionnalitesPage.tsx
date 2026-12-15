import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowRight, Check } from 'lucide-react';
import { cn } from '../../utils/cn';
import { ScrollReveal, ParallaxBox } from '../../components/ui/ScrollEffects';

type Categorie = 'Tous' | 'Pédagogie' | 'Scolarité' | 'Finances' | 'Familles & IA';

const MODULES: Array<{
  numero: string;
  titre: string;
  categorie: Exclude<Categorie, 'Tous'>;
  description: string;
  details: string[];
}> = [
  {
    numero: '01',
    titre: 'Gestion des élèves',
    categorie: 'Scolarité',
    description:
      'Dossier complet de chaque apprenant avec matricule national conservé à vie (ANNEE-SEQUENCE), photo d\'identité stockée en base, liens parentaux, réinscription en masse et suivi des faits actuels.',
    details: ['Matricule unique à vie', 'Modification complète de fiche', 'Certificats, attestations et cartes PDF'],
  },
  {
    numero: '02',
    titre: 'Gestion des enseignants & encadrement',
    categorie: 'Scolarité',
    description:
      'Gestion des profils et droits adaptés à un collège ou lycée : Directeur, Directeur adjoint, Censeur (+ adjoint), Surveillant général (+ adjoint), Préfet de discipline et Enseignants.',
    details: ['Affectations classe / matière', 'Professeur principal par classe', 'Matrice de permissions fine'],
  },
  {
    numero: '03',
    titre: 'Gestion pédagogique (MESTFP 2024)',
    categorie: 'Pédagogie',
    description:
      'Années scolaires semestrielles ou trimestrielles, 14 séries officielles (A1, A2, B, C, D, E, F1–F4, EA, G1–G3) et 57 matières béninoises préconfigurées avec leurs coefficients officiels.',
    details: ['Coefficients Niveau + Série + Matière', 'Ajout souple de matières facultatives', 'Historique par année scolaire'],
  },
  {
    numero: '04',
    titre: 'Notes et évaluations',
    categorie: 'Pédagogie',
    description:
      'Création d\'interrogations, devoirs et examens blancs. Grille de saisie clavier fluide (Tab/Entrée), virgule décimale acceptée, gestion des absents et verrouillage après publication.',
    details: ['Cycle brouillon / validée / publiée', 'Examens blancs strictement isolés', 'Utilisable sur smartphone'],
  },
  {
    numero: '05',
    titre: 'Emploi du temps & Vie scolaire',
    categorie: 'Scolarité',
    description:
      'Appel de classe en lot, suivi des retards et absences justifiées ou non, justification motivée et déclenchement d\'alertes parents dès le franchissement du seuil configuré.',
    details: ['Appel rapide par classe', 'Justification motivée tracée', 'Chronologie disciplinaire par élève'],
  },
  {
    numero: '06',
    titre: 'Finances et paiements (FCFA)',
    categorie: 'Finances',
    description:
      'Paramétrage des frais par niveau, remises, paiements partiels ou complets, journal de caisse, état des impayés par classe et relances ciblées en FCFA entiers.',
    details: ['Reçus PDF numérotés avec QR code', 'Situation financière par classe', 'Relances d\'impayés en masse'],
  },
  {
    numero: '07',
    titre: 'Bulletins et résultats',
    categorie: 'Pédagogie',
    description:
      'Calcul automatique des moyennes générales pondérées, rangs et décisions. Chaque bulletin publié est figé dans un snapshot immuable avec logo du collège et QR code vérifiable.',
    details: ['Snapshots scellés anti-altération', 'Téléchargement PDF individuel ou classe', 'Vérification publique /verifier/:jeton'],
  },
  {
    numero: '08',
    titre: 'Espace parents',
    categorie: 'Familles & IA',
    description:
      'Un seul compte parent pour suivre plusieurs enfants : bulletins publiés uniquement, cumul d\'absences, situation financière, reçus PDF et faits de conduite partagés.',
    details: ['Sélecteur multi-enfants', 'Isolation stricte des données familiales', 'Accès fluide sur téléphone'],
  },
  {
    numero: '09',
    titre: 'Communication & notifications',
    categorie: 'Familles & IA',
    description:
      'Notifications in-app, e-mail et SMS pour les publications de bulletins, seuils d\'absences atteints et relances financières, avec suivi des statuts de lecture.',
    details: ['Canaux activables par établissement', 'Centre de notifications dédié', 'Traçabilité des envois'],
  },
  {
    numero: '10',
    titre: 'Statistiques & tableaux de bord',
    categorie: 'Finances',
    description:
      'Indicateurs décisionnels pour la direction (effectifs, résultats académiques, absentéisme, recouvrement sur 30 jours) avec exports PDF A4 et CSV compatibles Excel en français.',
    details: ['Rapports PDF A4 prêts à imprimer', 'Exports CSV UTF-8 sécurisés', 'Actualisation instantanée'],
  },
  {
    numero: '11',
    titre: 'Assistant IA — ScolaBot',
    categorie: 'Familles & IA',
    description:
      'Assistant scolaire connecté en direct aux données autorisées de chaque utilisateur : moyennes, simulation d\'objectif de note, impayés, fiches élèves, faits et aide pédagogique.',
    details: ['Permissions vérifiées côté serveur', 'Historique isolé par utilisateur', 'Page centrale + accès rapide flottant'],
  },
];

const CATEGORIES: Categorie[] = ['Tous', 'Pédagogie', 'Scolarité', 'Finances', 'Familles & IA'];

export const FonctionnalitesPage: React.FC = () => {
  const [filtre, setFiltre] = useState<Categorie>('Tous');
  const visibles = filtre === 'Tous' ? MODULES : MODULES.filter((m) => m.categorie === filtre);

  return (
    <div>
      <section className="bg-[#faf6f3] border-b border-[#ece3dd] py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
          <div className="max-w-3xl space-y-3">
            <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#FF6624]">
              Architecture modulaire · 11 modules
            </p>
            <h1 className="font-display text-3xl sm:text-5xl font-extrabold text-[#181b2e] tracking-[-0.03em] leading-tight">
              Chaque besoin de votre établissement, couvert nativement.
            </h1>
            <p className="text-base text-[#4e546d] leading-relaxed">
              De l&apos;inscription à l&apos;édition des bulletins officiels et au suivi comptable FCFA, tous les modules partagent la même base de données en temps réel.
            </p>
          </div>

          {/* Onglets de filtre sobre */}
          <div className="flex flex-wrap gap-2 pt-2">
            {CATEGORIES.map((cat) => (
              <button
                key={cat}
                type="button"
                onClick={() => setFiltre(cat)}
                className={cn(
                  'px-4 py-2 rounded-lg text-xs font-semibold transition-colors border',
                  filtre === cat
                    ? 'bg-[#2329A8] text-white border-[#2329A8]'
                    : 'bg-white text-[#5a607a] border-[#ded2ca] hover:text-[#181b2e]'
                )}
              >
                {cat}
              </button>
            ))}
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 gap-5 pt-2">
            <ParallaxBox speed={-0.12}>
              <figure className="group rounded-xl overflow-hidden border border-[#ded2ca] bg-white transition-transform duration-300 hover:-translate-y-1">
                <div className="overflow-hidden">
                  <img
                    src="/images/benin-segbeya-info.jpg"
                    alt="Salle informatique du CEG Sègbèya à Cotonou"
                    className="w-full h-56 object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                    loading="lazy"
                  />
                </div>
                <figcaption className="px-4 py-2 text-[11px] text-[#5a607a] border-t border-[#ece3dd]">
                  Salle informatique · CEG Sègbèya, Cotonou
                </figcaption>
              </figure>
            </ParallaxBox>
            <ParallaxBox speed={0.14}>
              <figure className="group rounded-xl overflow-hidden border border-[#ded2ca] bg-white transition-transform duration-300 hover:-translate-y-1">
                <div className="overflow-hidden">
                  <img
                    src="/images/benin-terminale-d.jpg"
                    alt="Salle de classe de Terminale D au Complexe Scolaire Catholique d'Azovè"
                    className="w-full h-56 object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                    loading="lazy"
                  />
                </div>
                <figcaption className="px-4 py-2 text-[11px] text-[#5a607a] border-t border-[#ece3dd]">
                  Collège privé Catholique d&apos;Azovè · Terminale D, Couffo
                </figcaption>
              </figure>
            </ParallaxBox>
          </div>
        </div>
      </section>

      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <div className="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-10">
          {visibles.map((mod, idx) => (
            <ScrollReveal key={mod.numero} delay={(idx % 2) * 80}>
              <div className="border-t border-[#ece3dd] pt-6 space-y-3">
                <div className="flex items-center justify-between">
                  <span className="font-mono text-xs font-bold text-[#FF6624]">{mod.numero}</span>
                  <span className="text-[11px] font-semibold text-[#5a607a]">{mod.categorie}</span>
                </div>
                <h2 className="font-display text-xl font-bold text-[#181b2e]">{mod.titre}</h2>
                <p className="text-sm text-[#5a607a] leading-relaxed">{mod.description}</p>
                <ul className="pt-2 space-y-1.5">
                  {mod.details.map((d) => (
                    <li key={d} className="flex items-center gap-2 text-xs font-medium text-[#181b2e]">
                      <Check className="w-3.5 h-3.5 text-[#355CF5] flex-shrink-0" />
                      <span>{d}</span>
                    </li>
                  ))}
                </ul>
              </div>
            </ScrollReveal>
          ))}
        </div>

        <div className="mt-16 pt-10 border-t border-[#ece3dd] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
          <div>
            <h3 className="font-display text-xl font-bold text-[#181b2e]">
              Vous souhaitez voir ces modules sur un établissement test ?
            </h3>
            <p className="text-sm text-[#5a607a] mt-1">
              Nous préparons une démonstration adaptée à vos séries et à votre effectif.
            </p>
          </div>
          <Link
            to="/contact?motif=demo"
            className="inline-flex items-center gap-2 px-6 py-3 rounded-lg bg-[#2329A8] hover:bg-[#1b2085] text-white text-sm font-semibold flex-shrink-0"
          >
            Demander une démonstration
            <ArrowRight className="w-4 h-4" />
          </Link>
        </div>
      </section>
    </div>
  );
};
