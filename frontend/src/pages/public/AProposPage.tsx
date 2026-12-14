import React from 'react';
import { Link } from 'react-router-dom';
import { Target, Eye, HeartHandshake, AlertTriangle, CheckCircle2, ArrowRight, ShieldCheck } from 'lucide-react';

const VALEURS = [
  {
    titre: 'Fiabilité académique',
    texte: 'Chaque formule de calcul, coefficient et bulletin respecte scrupuleusement l\'arrêté MESTFP 2024 et protège l\'historique des résultats par des snapshots scellés.',
  },
  {
    titre: 'Transparence financière',
    texte: 'Tous les encaissements en FCFA sont tracés, numérotés et justifiés par des reçus PDF vérifiables par QR code.',
  },
  {
    titre: 'Simplicité d\'usage',
    texte: 'Une interface claire utilisable aussi bien sur ordinateur au secrétariat que sur smartphone pour l\'appel de classe ou le suivi parental.',
  },
  {
    titre: 'Sécurité & confidentialité',
    texte: 'Isolation multi-établissement, contrôle fin par rôle et permission, double authentification 2FA et assistant IA strictement borné aux données autorisées.',
  },
];

const PROBLEMES_RESOLUS = [
  {
    avant: 'Bulletins calculés à la main ou sur des tableurs fragiles sujets aux erreurs de coefficients.',
    apres: 'Calcul automatisé par niveau et série (14 séries officielles), génération en lot et snapshots figés.',
  },
  {
    avant: 'Suivi difficile des impayés de scolarité et risques de contestation sur les reçus papier.',
    apres: 'Échéanciers par tranche en FCFA, relances automatisées et reçus PDF horodatés avec QR code.',
  },
  {
    avant: 'Parents informés trop tard des absences répétées ou de la baisse de niveau de leur enfant.',
    apres: 'Alertes automatiques dès le seuil d\'absences franchi et accès parent temps réel sur téléphone.',
  },
  {
    avant: 'Certificats de scolarité et attestations facilement falsifiables.',
    apres: 'Page publique /verifier/:jeton permettant à toute administration de vérifier l\'authenticité en 2 secondes.',
  },
];

export const AProposPage: React.FC = () => {
  return (
    <div className="space-y-16 pb-16">
      {/* En-tête */}
      <section className="bg-gradient-to-r from-[#2329A8] to-[#355CF5] text-white py-16">
        <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-4">
          <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-[#EE9B29] text-xs font-semibold">
            <ShieldCheck className="w-3.5 h-3.5" />
            À propos de Scolaris
          </span>
          <h1 className="font-display text-3xl sm:text-4xl font-extrabold tracking-tight">
            La gestion scolaire, simplement.
          </h1>
          <p className="text-sm sm:text-base text-white/85 max-w-2xl mx-auto leading-relaxed">
            Scolaris est une plateforme numérique moderne conçue pour aider les collèges et lycées d&apos;enseignement général et technique à piloter sereinement leur vie pédagogique, administrative et financière.
          </p>
        </div>
      </section>

      {/* Mission & Vision */}
      <section className="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-2 gap-6">
        <div className="bg-white rounded-2xl border border-[#e5d8d0] p-7 space-y-3 shadow-xs">
          <div className="w-11 h-11 rounded-xl bg-[#eef2ff] text-[#355CF5] flex items-center justify-center">
            <Target className="w-5 h-5" />
          </div>
          <h2 className="font-display text-xl font-bold text-[#2329A8]">Notre Mission</h2>
          <p className="text-sm text-[#5a607a] leading-relaxed">
            Offrir aux équipes éducatives (directeurs, censeurs, surveillants, enseignants) un outil fiable, rapide et conforme aux standards officiels pour éliminer les tâches répétitives, sécuriser les finances scolaires et renforcer le lien avec les familles.
          </p>
        </div>

        <div className="bg-white rounded-2xl border border-[#e5d8d0] p-7 space-y-3 shadow-xs">
          <div className="w-11 h-11 rounded-xl bg-[#fff1eb] text-[#FF6624] flex items-center justify-center">
            <Eye className="w-5 h-5" />
          </div>
          <h2 className="font-display text-xl font-bold text-[#2329A8]">Notre Vision</h2>
          <p className="text-sm text-[#5a607a] leading-relaxed">
            Devenir la référence de la gouvernance scolaire numérique en Afrique de l&apos;Ouest en combinant rigueur administrative, documents infalsifiables par QR code et intelligence artificielle éducative responsable (ScolaBot).
          </p>
        </div>
      </section>

      {/* Problèmes résolus */}
      <section className="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div className="text-center max-w-2xl mx-auto space-y-2">
          <span className="text-xs font-bold uppercase tracking-wider text-[#FF6624]">
            Pourquoi nous avons créé Scolaris
          </span>
          <h2 className="font-display text-2xl sm:text-3xl font-extrabold text-[#2329A8]">
            Les défis quotidiens que la plateforme résout
          </h2>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {PROBLEMES_RESOLUS.map((p, idx) => (
            <div key={idx} className="bg-white rounded-2xl border border-[#e5d8d0] p-5 space-y-3">
              <div className="flex items-start gap-2.5 text-xs text-[#9a3412] bg-[#fff5f0] border border-[#ffd4c2] rounded-xl p-3">
                <AlertTriangle className="w-4 h-4 text-[#FF6624] flex-shrink-0 mt-0.5" />
                <span><strong>Avant :</strong> {p.avant}</span>
              </div>
              <div className="flex items-start gap-2.5 text-xs text-emerald-900 bg-emerald-50/70 border border-emerald-200 rounded-xl p-3">
                <CheckCircle2 className="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" />
                <span><strong>Avec Scolaris :</strong> {p.apres}</span>
              </div>
            </div>
          ))}
        </div>
      </section>

      {/* Valeurs */}
      <section className="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div className="flex items-center justify-center gap-2 text-[#2329A8]">
          <HeartHandshake className="w-5 h-5 text-[#EE9B29]" />
          <h2 className="font-display text-2xl font-extrabold">Nos Valeurs</h2>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          {VALEURS.map((v) => (
            <div key={v.titre} className="bg-white rounded-2xl border border-[#e5d8d0] p-5 space-y-2">
              <h3 className="font-display text-sm font-bold text-[#2329A8]">{v.titre}</h3>
              <p className="text-xs text-[#5a607a] leading-relaxed">{v.texte}</p>
            </div>
          ))}
        </div>
      </section>

      {/* CTA */}
      <section className="max-w-4xl mx-auto px-4 text-center space-y-4">
        <h2 className="font-display text-xl font-bold text-[#2329A8]">
          Envie de voir Scolaris en action dans votre établissement ?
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
            to="/fonctionnalites"
            className="px-6 py-3 rounded-xl border border-[#d6c8bf] bg-white hover:bg-[#faf6f3] text-[#2329A8] text-sm font-semibold"
          >
            Explorer les fonctionnalités
          </Link>
        </div>
      </section>
    </div>
  );
};
