import React from 'react';
import { Link } from 'react-router-dom';
import { CheckCircle2, ArrowRight, Sparkles, ShieldCheck } from 'lucide-react';
import { cn } from '../../utils/cn';

const FORMULES = [
  {
    id: 'demo',
    nom: 'Gratuit / Démo',
    accroche: 'Découvrez Scolaris sans engagement sur un établissement test.',
    badge: 'Découverte',
    tarif: 'Gratuit',
    sousTarif: 'Accès de démonstration guidée',
    populaire: false,
    cta: 'Demander un accès démo',
    ctaLink: '/contact?motif=demo&formule=Gratuit+%2F+D%C3%A9mo',
    inclus: [
      'Environnement complet avec données fictives',
      'Test de tous les rôles (Direction, Enseignant, Parent)',
      'Génération de bulletins PDF avec QR code',
      'Démonstration de ScolaBot en direct',
      'Accompagnement découverte 30 minutes',
    ],
  },
  {
    id: 'standard',
    nom: 'Standard',
    accroche: 'Idéal pour les collèges souhaitant digitaliser la pédagogie et les bulletins.',
    badge: 'Essentiel',
    tarif: 'Sur devis',
    sousTarif: 'Adapté à votre effectif d\'élèves',
    populaire: false,
    cta: 'Demander un devis',
    ctaLink: '/contact?motif=devis&formule=Standard',
    inclus: [
      'Gestion des élèves, classes et inscriptions',
      'Grille officielle MESTFP 2024 (14 séries, 57 matières)',
      'Saisie des notes, évaluations et examens blancs',
      'Bulletins PDF scellés avec logo et QR code',
      'Appel de classe, absences et retards',
      'Certificats et attestations officiels PDF',
    ],
  },
  {
    id: 'professionnel',
    nom: 'Professionnel',
    accroche: 'La suite complète : pédagogie, finances FCFA, espace parents et ScolaBot.',
    badge: 'Recommandé',
    tarif: 'Sur devis',
    sousTarif: 'Tarification transparente par année scolaire',
    populaire: true,
    cta: 'Demander un devis',
    ctaLink: '/contact?motif=devis&formule=Professionnel',
    inclus: [
      'Tout le pack Standard inclus',
      'Finances FCFA, échéanciers, reçus PDF et relances',
      'Espace Parents multi-enfants temps réel',
      'Rôles complets : Directeur, Censeur, Surveillant, Préfet',
      'Assistant IA ScolaBot connecté aux données autorisées',
      'Tableaux de bord décisionnels + exports PDF & CSV',
      'Double authentification (2FA) et support prioritaire',
    ],
  },
  {
    id: 'etablissement',
    nom: 'Établissement & Groupe',
    accroche: 'Pour les grands lycées, complexes scolaires et réseaux multi-sites.',
    badge: 'Sur mesure',
    tarif: 'Sur devis',
    sousTarif: 'Déploiement et accompagnement dédiés',
    populaire: false,
    cta: 'Contacter l\'équipe',
    ctaLink: '/contact?motif=devis&formule=%C3%89tablissement+%2F+Groupe',
    inclus: [
      'Tout le pack Professionnel inclus',
      'Gestion multi-établissements centralisée',
      'Import initial de vos listes d\'élèves et classes',
      'Formation sur site de votre équipe administrative',
      'Hébergement haute disponibilité dédié & sauvegardes',
      'Personnalisation avancée des documents et canaux SMS',
    ],
  },
];

export const TarifsPage: React.FC = () => {
  return (
    <div className="space-y-14 pb-16">
      <section className="bg-gradient-to-r from-[#2329A8] to-[#355CF5] text-white py-16">
        <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-4">
          <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-[#EE9B29] text-xs font-semibold">
            <Sparkles className="w-3.5 h-3.5" />
            Formules flexibles en FCFA
          </span>
          <h1 className="font-display text-3xl sm:text-4xl font-extrabold tracking-tight">
            Des offres adaptées à la taille de votre établissement
          </h1>
          <p className="text-sm sm:text-base text-white/85 max-w-2xl mx-auto">
            Commencez par une démonstration gratuite, puis choisissez la formule calibrée sur votre effectif et vos besoins.
          </p>
        </div>
      </section>

      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 items-stretch">
          {FORMULES.map((f) => (
            <div
              key={f.id}
              className={cn(
                'rounded-2xl p-6 flex flex-col justify-between transition-all',
                f.populaire
                  ? 'bg-gradient-to-b from-[#2329A8] to-[#1b2185] text-white border-2 border-[#FF6624] shadow-xl scale-[1.01]'
                  : 'bg-white text-[#181b2e] border border-[#e5d8d0] shadow-xs'
              )}
            >
              <div className="space-y-4">
                <div className="flex items-center justify-between gap-2">
                  <span
                    className={cn(
                      'px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider',
                      f.populaire
                        ? 'bg-[#FF6624] text-white'
                        : 'bg-[#eef2ff] text-[#2329A8]'
                    )}
                  >
                    {f.badge}
                  </span>
                </div>

                <div>
                  <h2
                    className={cn(
                      'font-display text-lg font-extrabold',
                      f.populaire ? 'text-white' : 'text-[#2329A8]'
                    )}
                  >
                    {f.nom}
                  </h2>
                  <p
                    className={cn(
                      'text-xs mt-1 leading-relaxed',
                      f.populaire ? 'text-white/80' : 'text-[#5a607a]'
                    )}
                  >
                    {f.accroche}
                  </p>
                </div>

                <div className={cn('py-3 border-y', f.populaire ? 'border-white/15' : 'border-[#F2E7E1]')}>
                  <p
                    className={cn(
                      'font-display text-2xl font-extrabold',
                      f.populaire ? 'text-[#EE9B29]' : 'text-[#2329A8]'
                    )}
                  >
                    {f.tarif}
                  </p>
                  <p className={cn('text-[11px]', f.populaire ? 'text-white/70' : 'text-[#5a607a]')}>
                    {f.sousTarif}
                  </p>
                </div>

                <ul className="space-y-2.5">
                  {f.inclus.map((item) => (
                    <li key={item} className="flex items-start gap-2 text-xs">
                      <CheckCircle2
                        className={cn(
                          'w-4 h-4 flex-shrink-0 mt-0.5',
                          f.populaire ? 'text-[#EE9B29]' : 'text-emerald-600'
                        )}
                      />
                      <span className={f.populaire ? 'text-white/90' : 'text-[#4e546d]'}>{item}</span>
                    </li>
                  ))}
                </ul>
              </div>

              <div className="pt-6">
                <Link
                  to={f.ctaLink}
                  className={cn(
                    'w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition-colors',
                    f.populaire
                      ? 'bg-[#FF6624] hover:bg-[#e55517] text-white'
                      : 'bg-[#2329A8] hover:bg-[#355CF5] text-white'
                  )}
                >
                  {f.cta}
                  <ArrowRight className="w-3.5 h-3.5" />
                </Link>
              </div>
            </div>
          ))}
        </div>
      </section>

      <section className="max-w-4xl mx-auto px-4">
        <div className="bg-white rounded-2xl border border-[#e5d8d0] p-6 sm:p-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
          <div className="flex items-start gap-3">
            <div className="w-10 h-10 rounded-xl bg-[#eef2ff] text-[#355CF5] flex items-center justify-center flex-shrink-0">
              <ShieldCheck className="w-5 h-5" />
            </div>
            <div>
              <h3 className="font-display text-base font-bold text-[#2329A8]">
                Accompagnement au démarrage inclus
              </h3>
              <p className="text-xs text-[#5a607a] mt-1">
                Chaque déploiement inclut la configuration de votre établissement, de votre logo officiel, de vos classes et une prise en main guidée.
              </p>
            </div>
          </div>
          <Link
            to="/contact?motif=devis"
            className="px-5 py-2.5 rounded-xl bg-[#FF6624] hover:bg-[#e55517] text-white text-xs font-bold whitespace-nowrap"
          >
            Obtenir un devis gratuit
          </Link>
        </div>
      </section>
    </div>
  );
};
