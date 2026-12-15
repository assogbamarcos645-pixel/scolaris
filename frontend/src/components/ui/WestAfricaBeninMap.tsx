import React from 'react';

/**
 * Carte vectorielle de l'Afrique de l'Ouest mettant en valeur le Bénin
 * (Cotonou · Porto-Novo au sud et Parakou au nord), sur fond sombre institutionnel.
 */
export const WestAfricaBeninMap: React.FC = () => {
  return (
    <div className="relative rounded-3xl border border-white/15 bg-[#070e33] overflow-hidden scolaris-elev-mockup">
      <svg
        viewBox="0 0 720 460"
        className="w-full h-auto block select-none"
        role="img"
        aria-label="Carte de l'Afrique de l'Ouest mettant en évidence le Bénin"
      >
        <defs>
          {/* Trame discrète de points sur l'océan */}
          <pattern id="oceanDots" width="12" height="12" patternUnits="userSpaceOnUse">
            <circle cx="2" cy="2" r="0.85" fill="rgba(147, 197, 253, 0.14)" />
          </pattern>
          {/* Dégradé lumineux pour le Bénin */}
          <linearGradient id="beninFill" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stopColor="#38bdf8" />
            <stop offset="55%" stopColor="#355CF5" />
            <stop offset="100%" stopColor="#2329A8" />
          </linearGradient>
          {/* Halo radial doux derrière le Bénin */}
          <radialGradient id="beninGlow" cx="50%" cy="50%" r="50%">
            <stop offset="0%" stopColor="rgba(56, 189, 248, 0.42)" />
            <stop offset="100%" stopColor="rgba(56, 189, 248, 0)" />
          </radialGradient>
        </defs>

        {/* Fond océan + trame de points */}
        <rect width="720" height="460" fill="#070e33" />
        <rect width="720" height="460" fill="url(#oceanDots)" />

        {/* Halo doux centré sur le Bénin */}
        <circle cx="426" cy="272" r="105" fill="url(#beninGlow)" />

        {/* === PAYS D'AFRIQUE DE L'OUEST (bleu nuit foncé + frontières fines) === */}
        <g fill="#121e54" stroke="rgba(191, 219, 254, 0.24)" strokeWidth="1.15" strokeLinejoin="round">
          {/* Mauritanie */}
          <path d="M55,10 L185,10 L218,75 L205,130 L120,132 L78,120 L55,82 Z" />
          {/* Sénégal */}
          <path d="M48,118 L120,132 L134,168 L112,190 L52,186 L40,152 Z" />
          {/* Mali */}
          <path d="M185,10 L318,10 L358,76 L350,152 L292,165 L242,202 L195,212 L134,168 L120,132 L205,130 L218,75 Z" />
          {/* Niger */}
          <path d="M358,76 L530,38 L585,88 L582,192 L492,198 L442,198 L412,188 L350,152 Z" />
          {/* Tchad (partie ouest) */}
          <path d="M585,88 L705,78 L715,245 L612,262 L582,192 Z" />
          {/* Guinée */}
          <path d="M68,186 L134,168 L195,212 L202,258 L168,284 L126,274 L84,242 Z" />
          {/* Sierra Leone */}
          <path d="M84,242 L126,274 L120,312 L88,302 Z" />
          {/* Liberia */}
          <path d="M126,274 L168,284 L182,340 L142,354 L120,312 Z" />
          {/* Côte d'Ivoire */}
          <path d="M168,284 L202,258 L272,252 L288,348 L215,358 L182,340 Z" />
          {/* Burkina Faso */}
          <path d="M242,202 L292,165 L350,152 L412,188 L398,236 L346,246 L272,252 L244,234 Z" />
          {/* Ghana */}
          <path d="M272,252 L346,246 L362,252 L374,344 L318,360 L288,348 Z" />
          {/* Togo */}
          <path d="M362,252 L386,246 L392,342 L374,344 Z" />
          {/* Nigeria */}
          <path d="M442,198 L582,192 L612,262 L588,344 L548,376 L478,368 L440,342 L434,264 L446,232 Z" />
          {/* Cameroun (partie nord-ouest) */}
          <path d="M612,262 L715,245 L715,418 L578,418 L548,376 L588,344 Z" />
        </g>

        {/* === LE BÉNIN MIS EN VALEUR (forme fidèle : nord élargi vers le Niger, couloir vers le Golfe de Guinée) === */}
        <path
          d="M386,246 L398,236 L412,188 L434,185 L452,204 L446,232 L434,264 L440,342 L392,342 L388,288 Z"
          fill="url(#beninFill)"
          stroke="#ffffff"
          strokeWidth="1.8"
          strokeLinejoin="round"
        />

        {/* Halos concentriques sur Cotonou · Porto-Novo (Sud Bénin) */}
        <g transform="translate(418, 336)">
          <circle r="18" fill="rgba(238, 155, 41, 0.16)" />
          <circle r="11" fill="rgba(238, 155, 41, 0.34)" />
          <circle r="4.8" fill="#EE9B29" stroke="#ffffff" strokeWidth="1.6" />
        </g>

        {/* Halo secondaire sur Parakou (Nord Bénin) */}
        <g transform="translate(422, 248)">
          <circle r="11" fill="rgba(255, 255, 255, 0.18)" />
          <circle r="3.6" fill="#ffffff" />
        </g>

        {/* Labels discrets des pays voisins */}
        <g fill="rgba(203, 213, 225, 0.58)" fontSize="11" fontFamily="Work Sans, sans-serif" fontWeight="500">
          <text x="115" y="76">Mauritanie</text>
          <text x="66" y="160">Sénégal</text>
          <text x="242" y="114">Mali</text>
          <text x="458" y="128">Niger</text>
          <text x="625" y="170">Tchad</text>
          <text x="122" y="232">Guinée</text>
          <text x="80" y="294" fontSize="9.5">Sierra Leone</text>
          <text x="132" y="330" fontSize="9.5">Liberia</text>
          <text x="200" y="314">Côte d&apos;Ivoire</text>
          <text x="292" y="214">Burkina Faso</text>
          <text x="310" y="312">Ghana</text>
          <text x="366" y="302" fontSize="9.5">Togo</text>
          <text x="492" y="286">Nigeria</text>
          <text x="606" y="366">Cameroun</text>
        </g>

        {/* Labels maritimes */}
        <g fill="rgba(147, 197, 253, 0.45)" fontSize="11" fontStyle="italic" fontFamily="Work Sans, sans-serif">
          <text x="34" y="346">Océan Atlantique</text>
          <text x="220" y="408">Golfe de Guinée</text>
        </g>

        {/* Légendes nettes du Bénin */}
        <g fontFamily="Sora, Work Sans, sans-serif">
          <text x="444" y="252" fill="#e0f2fe" fontSize="10.5" fontWeight="700">
            Parakou
          </text>
          <text x="438" y="366" fill="#ffffff" fontSize="14" fontWeight="800" letterSpacing="0.06em">
            BÉNIN
          </text>
          <text x="438" y="382" fill="#cbd5e1" fontSize="11" fontWeight="500">
            Porto-Novo · Cotonou
          </text>
        </g>
      </svg>
    </div>
  );
};
