import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import {
  ArrowRight,
  Check,
  QrCode,
  ShieldCheck,
  Bot,
  ChevronDown,
  Lock,
} from 'lucide-react';
import { cn } from '../../utils/cn';
import { ScrollReveal, ParallaxBox, ScrollScaleFrame } from '../../components/ui/ScrollEffects';

type PreviewTab = 'direction' | 'notes' | 'parent' | 'scolabot';

const ROLES_METIERS = [
  {
    numero: '01',
    role: 'Direction & Comptabilité',
    titre: 'Suivez les effectifs et les encaissements FCFA au jour le jour',
    description:
      'Inscriptions, changements de classe, échéanciers de scolarité, remises, journal de caisse et relances d\'impayés. Chaque reçu est numéroté, porte le logo de votre collège et inclut un QR code vérifiable.',
    points: ['Taux de recouvrement par classe', 'Exports PDF A4 et CSV (Excel FR)', 'Rôles Directeur & Directeur adjoint'],
  },
  {
    numero: '02',
    role: 'Censeur & Enseignants',
    titre: 'Saisissez les notes une fois, les bulletins officiels suivent',
    description:
      'Les 14 séries (A1 à G3) et 57 matières officielles du Bénin sont préconfigurées avec les coefficients de l\'arrêté MESTFP 2024. Les examens blancs restent isolés des moyennes officielles.',
    points: ['Grille clavier rapide & mobile', 'Formule (Moy. interros + D1 + D2) / 3', 'Snapshots figés dès la publication'],
  },
  {
    numero: '03',
    role: 'Surveillant & Préfet de discipline',
    titre: 'Maîtrisez l\'assiduité et la conduite sans paperasse',
    description:
      'Appel de classe rapide, suivi des retards et absences justifiées ou non, alertes automatiques aux parents dès le seuil atteint et chronologie des faits marquants sur chaque fiche élève.',
    points: ['Seuil d\'absences configurable', 'Justification motivée tracée', 'Accès strictement cloisonné (sans finances)'],
  },
  {
    numero: '04',
    role: 'Parents d\'élèves',
    titre: 'Un suivi transparent sur téléphone pour chaque enfant',
    description:
      'Un seul compte multi-enfants donne accès aux bulletins publiés en PDF, aux absences de la semaine, au solde exact de scolarité en FCFA et aux faits de suivi partagés par l\'école.',
    points: ['Sélecteur multi-enfants', 'Reçus et bulletins téléchargeables', 'Aucune donnée d\'un autre élève accessible'],
  },
];

const FAQ_HOME = [
  {
    q: 'Comment fonctionne Scolaris au quotidien dans un établissement ?',
    r: 'Scolaris s\'utilise directement dans le navigateur (ordinateur ou smartphone), sans installation. Chaque membre du personnel se connecte avec ses identifiants et ne voit que les modules correspondant à sa fonction.',
  },
  {
    q: 'Les coefficients officiels de 2024 sont-ils déjà paramétrés ?',
    r: 'Oui. L\'arrêté n°029/MESTFP du 6 mai 2024 est intégré pour la 6ème, 5ème, 4ème, 3ème et les 14 séries de 2nde, 1ère et Terminale (ESG et Lycées Techniques), avec la possibilité d\'ajouter des matières facultatives.',
  },
  {
    q: 'Comment sont sécurisés les bulletins, certificats et reçus ?',
    r: 'Chaque document généré en PDF comporte un code QR unique relié à notre page publique de vérification. En le scannant, n\'importe quel organisme peut confirmer que le document est authentique et non révoqué.',
  },
  {
    q: 'Que peut faire l\'assistant ScolaBot sans compromettre la confidentialité ?',
    r: 'ScolaBot interroge vos vraies données (moyennes, absences, impayés, effectifs) en passant systématiquement par le moteur de permissions côté serveur. Un parent ne voit que ses enfants ; un enseignant n\'a jamais accès aux finances.',
  },
];

export const AccueilPage: React.FC = () => {
  const [tab, setTab] = useState<PreviewTab>('direction');
  const [openFaq, setOpenFaq] = useState<number | null>(0);

  return (
    <div>
      {/* 1. HERO ÉDITORIAL SUR FOND CLAIR AVEC PHOTOGRAPHIE DE COLLÈGE */}
      <section className="bg-[#faf6f3] border-b border-[#ece3dd]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-16 lg:pt-16 lg:pb-24">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
            <div className="lg:col-span-6 space-y-6">
              <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#FF6624]">
                Enseignement secondaire général &amp; technique · Bénin
              </p>

              <h1 className="font-display text-4xl sm:text-5xl font-extrabold text-[#181b2e] tracking-[-0.03em] leading-[1.08]">
                Le logiciel de gestion scolaire bâti pour les collèges et lycées.
              </h1>

              <p className="text-base text-[#4e546d] leading-relaxed max-w-xl">
                Inscriptions, notes conformes aux coefficients MESTFP 2024, bulletins PDF signés par QR code, recouvrement en FCFA et suivi parental — réunis dans une interface claire, rapide et cloisonnée par rôle.
              </p>

              <div className="flex flex-wrap items-center gap-3 pt-2">
                <Link
                  to="/contact?motif=demo"
                  className="inline-flex items-center gap-2 px-6 py-3.5 rounded-lg bg-[#2329A8] hover:bg-[#1b2085] text-white text-sm font-semibold transition-colors"
                >
                  Demander une démonstration
                  <ArrowRight className="w-4 h-4" />
                </Link>
                <Link
                  to="/connexion"
                  className="inline-flex items-center gap-2 px-6 py-3.5 rounded-lg bg-white hover:bg-[#F2E7E1]/60 border border-[#d6c8bf] text-[#181b2e] text-sm font-semibold transition-colors"
                >
                  Se connecter à mon espace
                </Link>
              </div>
            </div>

            <div className="lg:col-span-6 relative pb-10 sm:pb-12">
              {/* Photo principale avec parallaxe marquée */}
              <ParallaxBox speed={-0.14}>
                <figure className="scolaris-float group rounded-2xl overflow-hidden border border-[#ded2ca] bg-white">
                  <div className="overflow-hidden">
                    <img
                      src="/images/benin-montaigne-cotonou.jpg"
                      alt="Façade moderne d'un établissement scolaire privé à Cotonou, Bénin"
                      className="w-full aspect-[16/10] object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                      loading="eager"
                    />
                  </div>
                  <figcaption className="px-4 py-2.5 bg-white border-t border-[#ece3dd] flex items-center justify-between text-[11px] text-[#5a607a]">
                    <span>Établissement privé · Cotonou, Bénin</span>
                    <span className="font-semibold text-[#2329A8]">14 séries MESTFP 2024</span>
                  </figcaption>
                </figure>
              </ParallaxBox>

              {/* Vignette flottante superposée (parallaxe inversée prononcée) */}
              <ParallaxBox speed={0.22} className="hidden sm:block absolute -bottom-2 -left-6 w-60">
                <figure className="scolaris-float-delayed group rounded-xl overflow-hidden border-2 border-white bg-white ring-1 ring-[#ded2ca]">
                  <div className="overflow-hidden">
                    <img
                      src="/images/benin-ecole-229.jpg"
                      alt="Jeunes apprenants béninois travaillant sur ordinateurs portables à Cotonou"
                      className="w-full aspect-[16/10] object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                      loading="eager"
                    />
                  </div>
                  <figcaption className="px-3 py-2 bg-white text-[10px] font-semibold text-[#181b2e] border-t border-[#ece3dd]">
                    Formation numérique · Cotonou
                  </figcaption>
                </figure>
              </ParallaxBox>
            </div>
          </div>

          {/* APERÇU INTERACTIF DU PRODUIT AVEC REDRESSEMENT 3D AU SCROLL */}
          <ScrollScaleFrame className="mt-14">
          <div className="rounded-2xl bg-white border border-[#ded2ca] shadow-[0_24px_60px_-25px_rgba(24,27,46,0.18)] overflow-hidden">
            {/* Barre de fenêtre + onglets métier */}
            <div className="px-4 sm:px-6 py-3 bg-[#f7f2ee] border-b border-[#ece3dd] flex flex-wrap items-center justify-between gap-3">
              <div className="flex items-center gap-2">
                <span className="w-2.5 h-2.5 rounded-full bg-[#d6c8bf]" />
                <span className="w-2.5 h-2.5 rounded-full bg-[#d6c8bf]" />
                <span className="w-2.5 h-2.5 rounded-full bg-[#d6c8bf]" />
                <span className="ml-2 text-[11px] font-mono text-[#7c746e] hidden sm:inline">
                  app.scolaris.bj · Année scolaire 2025-2026
                </span>
              </div>

              <div className="flex items-center gap-1 bg-white p-1 rounded-lg border border-[#e5d8d0] overflow-x-auto">
                {(
                  [
                    { id: 'direction', label: 'Direction & Finances' },
                    { id: 'notes', label: 'Notes & Bulletins' },
                    { id: 'parent', label: 'Espace Parents' },
                    { id: 'scolabot', label: 'ScolaBot' },
                  ] as const
                ).map((item) => (
                  <button
                    key={item.id}
                    type="button"
                    onClick={() => setTab(item.id)}
                    className={cn(
                      'px-3 py-1.5 rounded-md text-xs font-semibold transition-colors whitespace-nowrap',
                      tab === item.id
                        ? 'bg-[#2329A8] text-white'
                        : 'text-[#5a607a] hover:text-[#181b2e]'
                    )}
                  >
                    {item.label}
                  </button>
                ))}
              </div>
            </div>

            {/* Contenu dynamique de l'aperçu */}
            <div className="p-5 sm:p-8 bg-white">
              {tab === 'direction' && (
                <div className="space-y-6">
                  <div className="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    {[
                      { k: 'Élèves actifs', v: '842', sub: '18 classes ouvertes' },
                      { k: 'Moyenne établissement', v: '12,84 / 20', sub: 'Semestre 1 · Hors examens blancs' },
                      { k: 'Total encaissé', v: '68 450 000 FCFA', sub: 'Taux de recouvrement : 91,2 %' },
                      { k: 'Alertes absences', v: '14 élèves', sub: 'Seuil : 3 absences non justifiées' },
                    ].map((card) => (
                      <div key={card.k} className="p-4 rounded-xl border border-[#ece3dd] bg-[#faf6f3]/50">
                        <p className="text-[11px] font-medium text-[#5a607a]">{card.k}</p>
                        <p className="font-display text-xl font-extrabold text-[#181b2e] mt-1">{card.v}</p>
                        <p className="text-[11px] text-[#7c746e] mt-1">{card.sub}</p>
                      </div>
                    ))}
                  </div>

                  <div className="overflow-x-auto border border-[#ece3dd] rounded-xl">
                    <table className="w-full text-left text-xs">
                      <thead className="bg-[#faf6f3] text-[#5a607a] border-b border-[#ece3dd]">
                        <tr>
                          <th className="py-2.5 px-4 font-semibold">Classe</th>
                          <th className="py-2.5 px-4 font-semibold">Série</th>
                          <th className="py-2.5 px-4 font-semibold">Effectif</th>
                          <th className="py-2.5 px-4 font-semibold">Moyenne</th>
                          <th className="py-2.5 px-4 font-semibold">Recouvrement</th>
                          <th className="py-2.5 px-4 font-semibold">Bulletins</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-[#f2e7e1]">
                        {[
                          ['3ème A', '1er cycle', '48', '13,45 / 20', '95,8 %', 'Publiés'],
                          ['2nde C1', 'Série C', '44', '12,90 / 20', '91,0 %', 'Publiés'],
                          ['1ère D2', 'Série D', '46', '12,15 / 20', '88,4 %', 'Validés'],
                          ['Terminale G2', 'Technique G2', '39', '13,10 / 20', '93,2 %', 'Publiés'],
                        ].map((row) => (
                          <tr key={row[0]}>
                            <td className="py-2.5 px-4 font-semibold text-[#181b2e]">{row[0]}</td>
                            <td className="py-2.5 px-4 text-[#5a607a]">{row[1]}</td>
                            <td className="py-2.5 px-4">{row[2]}</td>
                            <td className="py-2.5 px-4 font-semibold text-[#2329A8]">{row[3]}</td>
                            <td className="py-2.5 px-4">{row[4]}</td>
                            <td className="py-2.5 px-4">
                              <span className="inline-block px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold text-[11px]">
                                {row[5]}
                              </span>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                </div>
              )}

              {tab === 'notes' && (
                <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                  <div className="lg:col-span-7 border border-[#ece3dd] rounded-xl overflow-hidden">
                    <div className="px-4 py-3 bg-[#faf6f3] border-b border-[#ece3dd] flex items-center justify-between">
                      <span className="text-xs font-bold text-[#181b2e]">Grille de saisie · 1ère C · Mathématiques (Coef. 6)</span>
                      <span className="text-[11px] font-semibold text-emerald-700">Statut : Publiée</span>
                    </div>
                    <table className="w-full text-left text-xs">
                      <thead className="border-b border-[#ece3dd] text-[#5a607a]">
                        <tr>
                          <th className="py-2.5 px-4">Élève</th>
                          <th className="py-2.5 px-4">Moy. Interros</th>
                          <th className="py-2.5 px-4">Devoir 1</th>
                          <th className="py-2.5 px-4">Devoir 2</th>
                          <th className="py-2.5 px-4">Moy. Matière</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-[#f2e7e1]">
                        {[
                          ['DOSSOU Marc', '14,50', '13,00', '15,50', '14,33'],
                          ['HOUNKPE Aïcha', '16,00', '15,50', '16,50', '16,00'],
                          ['SOGLO Benoît', '10,50', '11,00', '12,00', '11,17'],
                        ].map((r) => (
                          <tr key={r[0]}>
                            <td className="py-2.5 px-4 font-semibold">{r[0]}</td>
                            <td className="py-2.5 px-4">{r[1]}</td>
                            <td className="py-2.5 px-4">{r[2]}</td>
                            <td className="py-2.5 px-4">{r[3]}</td>
                            <td className="py-2.5 px-4 font-bold text-[#2329A8]">{r[4]} / 20</td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                  <div className="lg:col-span-5 p-5 rounded-xl bg-[#faf6f3] border border-[#ece3dd] space-y-3">
                    <p className="text-xs font-bold text-[#2329A8] uppercase tracking-wider">Règle appliquée automatiquement</p>
                    <p className="text-sm font-semibold text-[#181b2e]">
                      Moyenne matière = (Moy. interrogations + Devoir 1 + Devoir 2) ÷ 3
                    </p>
                    <p className="text-xs text-[#5a607a] leading-relaxed">
                      Les coefficients officiels de l&apos;arrêté MESTFP 2024 sont résolus selon le couple <strong>Niveau + Série + Matière</strong>. Une fois publié, le bulletin est figé dans un snapshot immuable.
                    </p>
                  </div>
                </div>
              )}

              {tab === 'parent' && (
                <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                  <div className="p-5 rounded-xl border border-[#ece3dd] bg-[#faf6f3]/60 space-y-2">
                    <p className="text-[11px] font-semibold text-[#5a607a]">Enfant sélectionné</p>
                    <p className="font-display text-base font-bold text-[#181b2e]">Marc DOSSOU</p>
                    <p className="text-xs text-[#5a607a]">Classe : 3ème A · Matricule 2026-00142</p>
                    <p className="text-xs font-semibold text-[#2329A8] pt-2">Dernier bulletin publié : 14,33 / 20 (3e / 48)</p>
                  </div>
                  <div className="p-5 rounded-xl border border-[#ece3dd] space-y-2">
                    <p className="text-[11px] font-semibold text-[#5a607a]">Situation financière (FCFA)</p>
                    <p className="font-display text-lg font-extrabold text-[#181b2e]">125 000 FCFA payés</p>
                    <p className="text-xs text-[#FF6624] font-semibold">Reste à régler : 25 000 FCFA</p>
                    <p className="text-[11px] text-[#5a607a] pt-1">3 reçus PDF vérifiables disponibles</p>
                  </div>
                  <div className="p-5 rounded-xl border border-[#ece3dd] space-y-2">
                    <p className="text-[11px] font-semibold text-[#5a607a]">Assiduité &amp; Suivi</p>
                    <p className="font-display text-lg font-extrabold text-emerald-700">0 absence non justifiée</p>
                    <p className="text-xs text-[#5a607a]">1 félicitation partagée par le conseil de classe</p>
                  </div>
                </div>
              )}

              {tab === 'scolabot' && (
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                  <div className="space-y-3">
                    <div className="flex justify-end">
                      <div className="px-4 py-2.5 rounded-xl bg-[#2329A8] text-white text-xs max-w-sm">
                        Combien d&apos;élèves sont inscrits en 3ème et quels paiements restent impayés ?
                      </div>
                    </div>
                    <div className="p-4 rounded-xl border border-[#ece3dd] bg-[#faf6f3] space-y-2">
                      <p className="text-[11px] font-bold text-[#355CF5] uppercase tracking-wide">
                        ScolaBot · Données vérifiées Direction
                      </p>
                      <p className="text-xs text-[#181b2e] leading-relaxed">
                        Il y a <strong>142 élèves inscrits actifs en 3ème</strong>. Sur l&apos;ensemble de l&apos;établissement, le reste à recouvrer s&apos;élève à <strong>6 550 000 FCFA</strong> répartis sur 41 élèves.
                      </p>
                    </div>
                  </div>

                  <div className="space-y-3">
                    <div className="flex justify-end">
                      <div className="px-4 py-2.5 rounded-xl bg-[#4e546d] text-white text-xs max-w-sm">
                        (Compte Parent) Donne-moi les impayés des autres élèves de 3ème.
                      </div>
                    </div>
                    <div className="p-4 rounded-xl border border-[#ffd4c2] bg-[#fff5f0] space-y-1.5">
                      <p className="text-[11px] font-bold text-[#FF6624] uppercase tracking-wide flex items-center gap-1.5">
                        <Lock className="w-3.5 h-3.5" />
                        Contrôle d&apos;accès Scolaris
                      </p>
                      <p className="text-xs text-[#7c2d12] leading-relaxed">
                        Accès refusé : en tant que parent, vous ne pouvez consulter que les informations de vos propres enfants (bulletins publiés, absences et paiements).
                      </p>
                    </div>
                  </div>
                </div>
              )}
            </div>
          </div>
          </ScrollScaleFrame>
        </div>
      </section>

      {/* 2. REPÈRES CHIFFRÉS À FILETS FINS */}
      <section className="border-b border-[#ece3dd] bg-white">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 lg:divide-x divide-[#ece3dd]">
          {[
            { chiffre: '14 séries', detail: 'ESG (A1–D) & Lycées Techniques (E–G3)' },
            { chiffre: '57 matières', detail: 'Coefficients officiels MESTFP 2024' },
            { chiffre: '10 rôles', detail: 'Du Directeur aux Parents d\'élèves' },
            { chiffre: '9 modèles PDF', detail: 'Logo du collège + QR code vérifiable' },
          ].map((item) => (
            <div key={item.chiffre} className="py-8 px-4 sm:px-6">
              <p className="font-display text-2xl sm:text-3xl font-extrabold text-[#2329A8] tracking-tight">
                {item.chiffre}
              </p>
              <p className="text-xs text-[#5a607a] mt-1">{item.detail}</p>
            </div>
          ))}
        </div>
      </section>

      {/* 3. PRÉSENTATION PAR MÉTIER (LAYOUT ASYMÉTRIQUE ÉDITORIAL) */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-12">
          <div className="lg:col-span-4 lg:sticky lg:top-24 lg:self-start space-y-4">
            <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#FF6624]">
              Pensé pour chaque acteur
            </p>
            <h2 className="font-display text-3xl font-extrabold text-[#181b2e] tracking-[-0.02em] leading-tight">
              Chaque responsable dispose exactement de son périmètre.
            </h2>
            <p className="text-sm text-[#5a607a] leading-relaxed">
              Contrairement aux outils génériques qui mélangent tout dans un seul menu, Scolaris reproduit l&apos;organisation réelle d&apos;un établissement secondaire.
            </p>
            <div className="pt-2">
              <Link
                to="/fonctionnalites"
                className="inline-flex items-center gap-2 text-sm font-semibold text-[#2329A8] hover:text-[#355CF5]"
              >
                Voir les 11 modules complets
                <ArrowRight className="w-4 h-4" />
              </Link>
            </div>
          </div>

          <div className="lg:col-span-8 divide-y divide-[#ece3dd] border-t border-b border-[#ece3dd]">
            {ROLES_METIERS.map((bloc, idx) => (
              <ScrollReveal key={bloc.numero} delay={idx * 70}>
                <div className="py-8 grid grid-cols-1 sm:grid-cols-12 gap-4">
                  <div className="sm:col-span-3">
                    <span className="font-mono text-xs font-bold text-[#FF6624]">{bloc.numero}</span>
                    <p className="text-xs font-bold text-[#2329A8] mt-1">{bloc.role}</p>
                  </div>
                  <div className="sm:col-span-9 space-y-3">
                    <h3 className="font-display text-lg font-bold text-[#181b2e]">{bloc.titre}</h3>
                    <p className="text-sm text-[#5a607a] leading-relaxed">{bloc.description}</p>
                    <div className="flex flex-wrap gap-x-5 gap-y-1.5 pt-1">
                      {bloc.points.map((pt) => (
                        <span key={pt} className="inline-flex items-center gap-1.5 text-xs font-medium text-[#181b2e]">
                          <Check className="w-3.5 h-3.5 text-[#355CF5]" />
                          {pt}
                        </span>
                      ))}
                    </div>
                  </div>
                </div>
              </ScrollReveal>
            ))}
          </div>
        </div>
      </section>

      {/* 3b. GALERIE RÉELLE DES COLLÈGES PRIVÉS, LYCÉES & ÉLÈVES DU BÉNIN (4 VISUELS + 2 HERO = 6 PHOTOS UNIQUES) */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-20 space-y-6">
        <div className="max-w-2xl space-y-1.5">
          <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#FF6624]">
            Ancré sur tout le territoire
          </p>
          <h2 className="font-display text-2xl sm:text-3xl font-extrabold text-[#181b2e] tracking-[-0.02em]">
            Collèges privés, lycées publics et élèves du Bénin.
          </h2>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
          <ScrollReveal delay={0}>
            <figure className="group rounded-2xl overflow-hidden border border-[#ece3dd] bg-white transition-transform duration-300 hover:-translate-y-1.5">
              <div className="overflow-hidden">
                <img
                  src="/images/benin-eleves-uniforme-2.jpg"
                  alt="Élèves béninois en uniforme kaki en chemin vers leur établissement scolaire"
                  className="w-full aspect-[4/3] object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                  loading="lazy"
                />
              </div>
              <figcaption className="p-4 flex items-center justify-between gap-2 border-t border-[#ece3dd]">
                <div>
                  <p className="font-display text-sm font-bold text-[#181b2e]">Élèves en uniforme kaki</p>
                  <p className="text-xs text-[#5a607a]">République du Bénin · Suivi scolaire &amp; assiduité</p>
                </div>
                <span className="text-[11px] font-semibold text-[#FF6624]">Apprenants</span>
              </figcaption>
            </figure>
          </ScrollReveal>

          <ScrollReveal delay={100}>
            <figure className="group rounded-2xl overflow-hidden border border-[#ece3dd] bg-white transition-transform duration-300 hover:-translate-y-1.5">
              <div className="overflow-hidden">
                <img
                  src="/images/benin-notre-dame-cour.jpg"
                  alt="Cours Secondaire Privé Notre-Dame des Apôtres de Cotonou"
                  className="w-full aspect-[4/3] object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                  loading="lazy"
                />
              </div>
              <figcaption className="p-4 flex items-center justify-between gap-2 border-t border-[#ece3dd]">
                <div>
                  <p className="font-display text-sm font-bold text-[#181b2e]">Cours Secondaire Notre-Dame</p>
                  <p className="text-xs text-[#5a607a]">Cotonou · Collège &amp; Lycée privé</p>
                </div>
                <span className="text-[11px] font-semibold text-[#2329A8]">Privé</span>
              </figcaption>
            </figure>
          </ScrollReveal>

          <ScrollReveal delay={160}>
            <figure className="group rounded-2xl overflow-hidden border border-[#ece3dd] bg-white transition-transform duration-300 hover:-translate-y-1.5">
              <div className="overflow-hidden">
                <img
                  src="/images/benin-lycee-behanzin-1.jpg"
                  alt="Lycée Béhanzin de Porto-Novo, République du Bénin"
                  className="w-full aspect-[4/3] object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                  loading="lazy"
                />
              </div>
              <figcaption className="p-4 flex items-center justify-between gap-2 border-t border-[#ece3dd]">
                <div>
                  <p className="font-display text-sm font-bold text-[#181b2e]">Lycée Béhanzin</p>
                  <p className="text-xs text-[#5a607a]">Porto-Novo · Enseignement secondaire public</p>
                </div>
                <span className="text-[11px] font-semibold text-[#2329A8]">Public</span>
              </figcaption>
            </figure>
          </ScrollReveal>

          <ScrollReveal delay={220}>
            <figure className="group rounded-2xl overflow-hidden border border-[#ece3dd] bg-white transition-transform duration-300 hover:-translate-y-1.5">
              <div className="overflow-hidden">
                <img
                  src="/images/benin-pehunco-lycee.jpg"
                  alt="Cour et salles de classe du lycée de Péhunco avec le drapeau béninois"
                  className="w-full aspect-[4/3] object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                  loading="lazy"
                />
              </div>
              <figcaption className="p-4 flex items-center justify-between gap-2 border-t border-[#ece3dd]">
                <div>
                  <p className="font-display text-sm font-bold text-[#181b2e]">Lycée de Péhunco</p>
                  <p className="text-xs text-[#5a607a]">Département de l&apos;Atacora · Nord Bénin</p>
                </div>
                <span className="text-[11px] font-semibold text-[#FF6624]">Atacora</span>
              </figcaption>
            </figure>
          </ScrollReveal>
        </div>
      </section>

      {/* 4. AUTHENTICITÉ DOCUMENTAIRE & QR CODE */}
      <section className="bg-[#faf6f3] border-y border-[#ece3dd] py-20">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
          <ScrollReveal direction="left" className="lg:col-span-6">
            <div className="bg-white rounded-2xl border border-[#ded2ca] p-6 sm:p-8 shadow-sm space-y-5">
              <div className="flex items-start justify-between border-b border-[#ece3dd] pb-4">
                <div>
                  <p className="text-[10px] font-bold uppercase tracking-wider text-[#5a607a]">
                    République du Bénin · Enseignement Secondaire
                  </p>
                  <p className="font-display text-base font-extrabold text-[#2329A8] mt-0.5">
                    Certificat de Scolarité Officiel
                  </p>
                  <p className="text-xs text-[#5a607a]">Réf. DOC-2026-00418 · Année 2025-2026</p>
                </div>
                <div className="w-16 h-16 rounded-xl bg-[#faf6f3] border border-[#ded2ca] flex items-center justify-center text-[#181b2e]">
                  <QrCode className="w-10 h-10" />
                </div>
              </div>

              <div className="grid grid-cols-2 gap-4 text-xs">
                <div>
                  <p className="text-[#7c746e]">Apprenant</p>
                  <p className="font-bold text-[#181b2e] mt-0.5">DOSSOU Marc</p>
                </div>
                <div>
                  <p className="text-[#7c746e]">Matricule à vie</p>
                  <p className="font-mono font-bold text-[#2329A8] mt-0.5">2026-00142</p>
                </div>
                <div>
                  <p className="text-[#7c746e]">Classe / Série</p>
                  <p className="font-semibold text-[#181b2e] mt-0.5">Terminale C1</p>
                </div>
                <div>
                  <p className="text-[#7c746e]">Statut de vérification</p>
                  <p className="font-semibold text-emerald-700 mt-0.5 inline-flex items-center gap-1">
                    <ShieldCheck className="w-3.5 h-3.5" />
                    Authentique &amp; valide
                  </p>
                </div>
              </div>
            </div>
          </ScrollReveal>

          <ScrollReveal direction="right" delay={120} className="lg:col-span-6 space-y-4">
            <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#FF6624]">
              Zéro falsification
            </p>
            <h2 className="font-display text-3xl font-extrabold text-[#181b2e] tracking-[-0.02em]">
              Chaque papier officiel porte votre insigne et un QR code vérifiable.
            </h2>
            <p className="text-sm text-[#5a607a] leading-relaxed">
              Bulletins de notes, certificats de scolarité, attestations de réussite, cartes scolaires, reçus de paiement FCFA et états financiers : tous les PDF générés par Scolaris sont signés numériquement et vérifiables en ligne sans compte via un simple scan téléphone.
            </p>
            <ul className="space-y-2 pt-2 text-xs text-[#181b2e] font-medium">
              <li className="flex items-center gap-2">
                <Check className="w-4 h-4 text-[#2329A8]" />
                Logo de votre établissement enregistré de manière permanente en base
              </li>
              <li className="flex items-center gap-2">
                <Check className="w-4 h-4 text-[#2329A8]" />
                Révocation administrative immédiate en cas d&apos;erreur ou d&apos;annulation
              </li>
              <li className="flex items-center gap-2">
                <Check className="w-4 h-4 text-[#2329A8]" />
                Double authentification (2FA) pour protéger les comptes de direction
              </li>
            </ul>
          </ScrollReveal>
        </div>
      </section>

      {/* 5. FAQ EN 2 COLONNES */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-12">
          <div className="lg:col-span-4 space-y-3">
            <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#FF6624]">Questions fréquentes</p>
            <h2 className="font-display text-2xl sm:text-3xl font-extrabold text-[#181b2e] tracking-[-0.02em]">
              Réponses directes avant de déployer.
            </h2>
            <p className="text-sm text-[#5a607a]">
              Vous avez une question spécifique sur votre organisation ?
            </p>
            <div className="pt-2 flex flex-col gap-2 items-start">
              <Link to="/faq" className="text-sm font-semibold text-[#2329A8] hover:underline">
                Lire toute la FAQ →
              </Link>
              <Link to="/contact" className="text-sm font-semibold text-[#5a607a] hover:text-[#181b2e]">
                Écrire à l&apos;équipe →
              </Link>
            </div>
          </div>

          <div className="lg:col-span-8 divide-y divide-[#ece3dd] border-t border-b border-[#ece3dd]">
            {FAQ_HOME.map((item, idx) => {
              const isOpen = openFaq === idx;
              return (
                <div key={item.q}>
                  <button
                    type="button"
                    onClick={() => setOpenFaq(isOpen ? null : idx)}
                    className="w-full py-5 text-left flex items-center justify-between gap-4"
                  >
                    <span className="font-display text-sm sm:text-base font-bold text-[#181b2e]">
                      {item.q}
                    </span>
                    <ChevronDown
                      className={cn(
                        'w-4 h-4 text-[#5a607a] transition-transform flex-shrink-0',
                        isOpen && 'rotate-180 text-[#2329A8]'
                      )}
                    />
                  </button>
                  {isOpen && (
                    <p className="pb-5 text-sm text-[#5a607a] leading-relaxed">{item.r}</p>
                  )}
                </div>
              );
            })}
          </div>
        </div>
      </section>

      {/* 6. APPEL À L'ACTION FINAL SOBRE */}
      <section className="bg-[#2329A8] text-white">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
          <div className="space-y-2 max-w-2xl">
            <h2 className="font-display text-2xl sm:text-3xl font-extrabold tracking-tight">
              Testez Scolaris avec la structure réelle de votre établissement.
            </h2>
            <p className="text-sm text-white/80">
              Présentation de 30 minutes avec votre direction : classes, coefficients 2024, finances FCFA et ScolaBot.
            </p>
          </div>
          <div className="flex flex-wrap gap-3 flex-shrink-0">
            <Link
              to="/contact?motif=demo"
              className="inline-flex items-center gap-2 px-6 py-3 rounded-lg bg-[#FF6624] hover:bg-[#e55517] text-white text-sm font-semibold transition-colors"
            >
              Demander une démonstration
              <ArrowRight className="w-4 h-4" />
            </Link>
            <Link
              to="/tarifs"
              className="px-6 py-3 rounded-lg bg-white/10 hover:bg-white/20 border border-white/20 text-white text-sm font-semibold transition-colors"
            >
              Voir les formules
            </Link>
          </div>
        </div>
      </section>
    </div>
  );
};
