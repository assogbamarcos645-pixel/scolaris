import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { ChevronDown, Search, HelpCircle, ArrowRight } from 'lucide-react';
import { cn } from '../../utils/cn';

const FAQ_ITEMS = [
  {
    categorie: 'Général',
    q: 'Comment fonctionne la plateforme Scolaris ?',
    r: 'Scolaris est une application web sécurisée accessible depuis un navigateur sur ordinateur, tablette ou smartphone, sans rien installer. L\'établissement dispose de son espace privé avec ses années scolaires, classes, élèves, enseignants, bulletins et finances.',
  },
  {
    categorie: 'Général',
    q: 'Qui peut utiliser la plateforme ?',
    r: 'Scolaris s\'adapte à toute la hiérarchie d\'un collège ou lycée : Administrateur, Directeur, Directeur adjoint, Censeur (+ adjoint), Surveillant général (+ adjoint), Préfet de discipline, Enseignants et Parents d\'élèves. Chacun n\'accède qu\'aux modules correspondant à ses permissions.',
  },
  {
    categorie: 'Parents',
    q: 'Les parents peuvent-ils suivre les résultats de leurs enfants ?',
    r: 'Oui. Chaque parent dispose d\'un compte personnel (multi-enfants) lui permettant de consulter les bulletins publiés et de les télécharger en PDF, de voir le cumul d\'absences et retards, les faits de suivi partagés et l\'historique des paiements.',
  },
  {
    categorie: 'Finances',
    q: 'Comment sont gérés les paiements et la scolarité ?',
    r: 'Tous les montants sont gérés en FCFA entiers. La direction définit les frais par niveau, applique d\'éventuelles remises et enregistre les paiements complets ou partiels. Chaque encaissement génère un reçu PDF numéroté avec QR code et met à jour automatiquement les impayés par classe.',
  },
  {
    categorie: 'Sécurité',
    q: 'Les données de l\'établissement sont-elles sécurisées ?',
    r: 'Oui. Les données de chaque établissement sont isolées en base de données, les échanges sont chiffrés en HTTPS, la double authentification (2FA) protège les comptes sensibles et un contrôle d\'accès strict vérifie chaque action côté serveur (y compris dans ScolaBot).',
  },
  {
    categorie: 'Pédagogie',
    q: 'Scolaris respecte-t-il les coefficients officiels du Bénin ?',
    r: 'Oui. Les grilles de l\'arrêté n°029/MESTFP du 6 mai 2024 sont préchargées pour les 14 séries (A1, A2, B, C, D, E, F1 à F4, EA, G1 à G3) et 57 matières, avec calcul automatique selon la formule officielle et séparation stricte des examens blancs.',
  },
  {
    categorie: 'Documents',
    q: 'Comment fonctionne la vérification par QR code sur les bulletins et certificats ?',
    r: 'Chaque bulletin, certificat de scolarité, attestation, carte scolaire et reçu généré par Scolaris inclut un QR code unique. En le scannant avec un téléphone, la page publique /verifier/:jeton confirme immédiatement l\'authenticité du document ou indique s\'il a été révoqué.',
  },
  {
    categorie: 'Assistant IA',
    q: 'Qu\'est-ce que ScolaBot et a-t-il accès aux données d\'autres personnes ?',
    r: 'ScolaBot est l\'assistant intelligent intégré à Scolaris. Il répond à vos questions en consultant uniquement les données autorisées par votre rôle (par exemple, un parent ne voit que ses propres enfants, et un enseignant ne peut jamais consulter les finances).',
  },
];

export const FaqPage: React.FC = () => {
  const [search, setSearch] = useState('');
  const [openIndex, setOpenIndex] = useState<number | null>(0);

  const filtered = FAQ_ITEMS.filter((item) => {
    const q = search.trim().toLowerCase();
    if (!q) return true;
    return (
      item.q.toLowerCase().includes(q) ||
      item.r.toLowerCase().includes(q) ||
      item.categorie.toLowerCase().includes(q)
    );
  });

  return (
    <div className="space-y-12 pb-16">
      <section className="bg-gradient-to-r from-[#2329A8] to-[#355CF5] text-white py-16">
        <div className="max-w-4xl mx-auto px-4 sm:px-6 text-center space-y-4">
          <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-[#EE9B29] text-xs font-semibold">
            <HelpCircle className="w-3.5 h-3.5" />
            Centre d&apos;aide
          </span>
          <h1 className="font-display text-3xl sm:text-4xl font-extrabold tracking-tight">
            Questions fréquentes (FAQ)
          </h1>
          <p className="text-sm text-white/85 max-w-xl mx-auto">
            Retrouvez les réponses aux questions les plus posées sur le fonctionnement, les paiements FCFA, la sécurité et l&apos;espace parents.
          </p>

          <div className="max-w-md mx-auto pt-2">
            <div className="relative">
              <Search className="w-4 h-4 text-[#848aa3] absolute left-3.5 top-1/2 -translate-y-1/2" />
              <input
                type="text"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Rechercher une question (ex. paiements, 2FA, parents)..."
                className="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white text-[#181b2e] text-sm placeholder:text-[#848aa3] focus:outline-none shadow-md"
              />
            </div>
          </div>
        </div>
      </section>

      <section className="max-w-3xl mx-auto px-4 sm:px-6 space-y-3">
        {filtered.length === 0 ? (
          <div className="bg-white rounded-2xl border border-[#e5d8d0] p-8 text-center text-sm text-[#5a607a]">
            Aucune question ne correspond à « {search} ».
          </div>
        ) : (
          filtered.map((item, idx) => {
            const isOpen = openIndex === idx;
            return (
              <div
                key={item.q}
                className="bg-white rounded-2xl border border-[#e5d8d0] overflow-hidden shadow-xs"
              >
                <button
                  type="button"
                  onClick={() => setOpenIndex(isOpen ? null : idx)}
                  className="w-full px-5 py-4 text-left flex items-center justify-between gap-3"
                >
                  <div className="space-y-1">
                    <span className="inline-block text-[10px] font-bold uppercase tracking-wider text-[#FF6624]">
                      {item.categorie}
                    </span>
                    <p className="font-display text-sm font-bold text-[#2329A8]">{item.q}</p>
                  </div>
                  <ChevronDown
                    className={cn(
                      'w-4 h-4 text-[#355CF5] transition-transform flex-shrink-0',
                      isOpen && 'rotate-180'
                    )}
                  />
                </button>
                {isOpen && (
                  <div className="px-5 pb-5 text-xs sm:text-sm text-[#5a607a] leading-relaxed border-t border-[#F2E7E1] pt-3">
                    {item.r}
                  </div>
                )}
              </div>
            );
          })
        )}
      </section>

      <section className="max-w-3xl mx-auto px-4 text-center space-y-3">
        <p className="text-sm text-[#5a607a]">Vous n&apos;avez pas trouvé votre réponse ?</p>
        <Link
          to="/contact"
          className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#FF6624] hover:bg-[#e55517] text-white text-sm font-semibold"
        >
          Contacter notre équipe
          <ArrowRight className="w-4 h-4" />
        </Link>
      </section>
    </div>
  );
};
