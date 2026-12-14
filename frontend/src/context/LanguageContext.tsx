import React, { createContext, useContext, useEffect, useState } from 'react';

export type LangMode = 'auto' | 'fr' | 'en' | 'fon';
export type ResolvedLang = 'fr' | 'en' | 'fon';

interface LanguageContextValue {
  mode: LangMode;
  resolvedLang: ResolvedLang;
  setMode: (mode: LangMode) => void;
  cycleMode: () => void;
}

const STORAGE_KEY = 'scolaris_lang';

const LanguageContext = createContext<LanguageContextValue | undefined>(undefined);

const detectBrowserLang = (): ResolvedLang => {
  if (typeof navigator === 'undefined') return 'fr';
  const nav = (navigator.language || 'fr').toLowerCase();
  if (nav.startsWith('fon')) return 'fon';
  if (nav.startsWith('en')) return 'en';
  return 'fr';
};

/**
 * Dictionnaire de traduction automatique FR -> EN couvrant l'interface publique,
 * la navigation, les tableaux de bord, ScolaBot, les statuts et les formulaires.
 */
const DICT_FR_EN: Record<string, string> = {
  // Navigation & actions globales
  'Accueil': 'Home',
  'Fonctionnalités': 'Features',
  'Tarifs': 'Pricing',
  'Tarifs & Devis': 'Pricing & Quotes',
  'À propos': 'About',
  'À propos de Scolaris': 'About Scolaris',
  'FAQ': 'FAQ',
  'Contact': 'Contact',
  'Se connecter': 'Sign in',
  'Se connecter à mon espace': 'Sign in to my portal',
  'Connexion': 'Sign in',
  'Connexion établissement': 'School sign in',
  'Déconnexion': 'Sign out',
  'Mon espace': 'My portal',
  'Demander une démo': 'Request a demo',
  'Demander une démonstration': 'Request a demo',
  'Planifier une démonstration': 'Schedule a demo',
  'Demander un devis': 'Request a quote',
  'Voir les formules': 'View plans',
  'Voir les 11 modules complets': 'Explore all 11 modules',
  'Explorer les fonctionnalités': 'Explore features',
  'Envoyer': 'Send',
  'Envoyer la demande': 'Send request',
  'Envoyer un message': 'Send a message',
  'Annuler': 'Cancel',
  'Enregistrer': 'Save',
  'Enregistrer les modifications': 'Save changes',
  'Modifier': 'Edit',
  'Supprimer': 'Delete',
  'Actualiser': 'Refresh',
  'Fermer': 'Close',
  'Nouveau': 'New',
  'Rechercher': 'Search',
  'Retour à l\'accueil': 'Back to home',
  'Retourner à l\'accueil': 'Return home',

  // Hero & Accueil public
  'Enseignement secondaire général & technique · Bénin': 'General & Technical Secondary Education · Benin',
  'Le logiciel de gestion scolaire bâti pour les collèges et lycées.':
    'School management software built for middle and high schools.',
  'Inscriptions, notes conformes aux coefficients MESTFP 2024, bulletins PDF signés par QR code, recouvrement en FCFA et suivi parental — réunis dans une interface claire, rapide et cloisonnée par rôle.':
    'Enrollments, MESTFP 2024 official grading coefficients, QR-signed PDF report cards, FCFA fee tracking and parent portal — unified in one clear, fast, role-secured platform.',
  'Direction & Finances': 'Management & Finance',
  'Notes & Bulletins': 'Grades & Report Cards',
  'Espace Parents': 'Parent Portal',
  'Pensé pour chaque acteur': 'Built for every role',
  'Chaque responsable dispose exactement de son périmètre.':
    'Every staff member gets their exact scope.',
  'Direction & Comptabilité': 'Management & Accounting',
  'Censeur & Enseignants': 'Academic Dean & Teachers',
  'Surveillant & Préfet de discipline': 'Attendance & Discipline Officers',
  'Parents d\'élèves': 'Parents & Guardians',
  'Zéro falsification': 'Zero forgery',
  'Chaque papier officiel porte votre insigne et un QR code vérifiable.':
    'Every official document carries your school crest and a verifiable QR code.',
  'Questions fréquentes': 'Frequently Asked Questions',
  'Questions fréquentes.': 'Frequently Asked Questions.',
  'Réponses directes avant de déployer.': 'Direct answers before you deploy.',
  'Lire toute la FAQ →': 'Read full FAQ →',
  'Écrire à l\'équipe →': 'Write to our team →',
  'Testez Scolaris avec la structure réelle de votre établissement.':
    'Test Scolaris with your school\'s real structure.',

  // Pages publiques (À propos, Fonctionnalités, Tarifs, Contact, FAQ)
  'Construire un outil sérieux pour les établissements scolaires du Bénin.':
    'Building a reliable platform for schools in Benin.',
  'Notre mission': 'Our mission',
  'Notre vision': 'Our vision',
  'Nos valeurs': 'Our values',
  'Problèmes résolus': 'Problems solved',
  'Architecture modulaire · 11 modules': 'Modular architecture · 11 modules',
  'Chaque besoin de votre établissement, couvert nativement.':
    'Every school need, covered natively.',
  'Tous': 'All',
  'Pédagogie': 'Academics',
  'Scolarité': 'Student Affairs',
  'Finances': 'Finance',
  'Familles & IA': 'Families & AI',
  'Gestion des élèves': 'Student Management',
  'Gestion des enseignants & encadrement': 'Teachers & Staff Management',
  'Gestion pédagogique (MESTFP 2024)': 'Academic Management (MESTFP 2024)',
  'Notes et évaluations': 'Grades & Assessments',
  'Emploi du temps & Vie scolaire': 'Timetable & Attendance',
  'Finances et paiements (FCFA)': 'Finance & Payments (FCFA)',
  'Bulletins et résultats': 'Report Cards & Results',
  'Espace parents': 'Parent Portal',
  'Communication & notifications': 'Communication & Notifications',
  'Statistiques & tableaux de bord': 'Analytics & Dashboards',
  'Assistant IA — ScolaBot': 'AI Assistant — ScolaBot',
  'Une tarification claire en FCFA, adaptée à votre effectif.':
    'Clear FCFA pricing tailored to your student count.',
  'Gratuit / Démo': 'Free / Demo',
  'Gratuit': 'Free',
  'Sur devis': 'Custom quote',
  'Recommandé': 'Recommended',
  'Comparatif détaillé des formules': 'Detailed plan comparison',
  'Parlons de votre établissement.': 'Let\'s talk about your school.',
  'Téléphone': 'Phone',
  'WhatsApp Direct': 'Direct WhatsApp',
  'E-mail': 'Email',
  'Localisation': 'Location',
  'Disponibilité': 'Availability',
  'Nom complet *': 'Full name *',
  'Adresse e-mail *': 'Email address *',
  'Téléphone / WhatsApp': 'Phone / WhatsApp',
  'Établissement': 'School name',
  'Objet *': 'Subject *',
  'Votre besoin *': 'Your message *',

  // Espace connecté (Sidebar & Dashboards)
  'Vue d\'ensemble': 'Overview',
  'Tableau de bord': 'Dashboard',
  'Établissements': 'Schools',
  'Directeurs & Équipes': 'Principals & Teams',
  'Élèves': 'Students',
  'Inscriptions': 'Enrollments',
  'Classes & Affectations': 'Classes & Assignments',
  'Bulletins': 'Report Cards',
  'Vie scolaire & Discipline': 'Attendance & Discipline',
  'Finances & Frais': 'Finance & Fees',
  'Équipe & Rôles': 'Staff & Roles',
  'Paramètres & Alertes': 'Settings & Alerts',
  'Mes Classes': 'My Classes',
  'Évaluations': 'Assessments',
  'Saisie des Notes': 'Grade Entry',
  'Appel de Classe': 'Class Attendance',
  'Examens Blancs': 'Mock Exams',
  'Mes Enfants': 'My Children',
  'Absences & Retards': 'Absences & Tardies',
  'Notifications': 'Notifications',
  'Sécurité (2FA)': 'Security (2FA)',
  'Historique': 'History',
  'ScolaBot — Assistant Scolaris': 'ScolaBot — Scolaris Assistant',
  'Connecté en direct à vos données scolaires autorisées':
    'Connected live to your authorized school data',
  'Accès strictement limité à vos données autorisées.':
    'Access strictly limited to your authorized data.',
  'La gestion scolaire, simplement.': 'School management, simplified.',
  'Produit': 'Product',
  'Entreprise': 'Company',
  'Tous droits réservés.': 'All rights reserved.',
};

/**
 * Dictionnaire Français -> Fongbé (alphabet national béninois).
 */
const DICT_FR_FON: Record<string, string> = {
  // Navigation & actions globales
  'Accueil': 'Bɛ̀bɛ̀',
  'Fonctionnalités': 'Azɔ̌ lɛ',
  'Tarifs': 'Axɔ́ lɛ',
  'Tarifs & Devis': 'Axɔ́ lɛ & Kɛ́n',
  'À propos': 'Mǐ wu',
  'À propos de Scolaris': 'Scolaris wu',
  'FAQ': 'Nùkanbyɔ́ lɛ',
  'Contact': 'Kàn nǔ byɔ́ mǐ',
  'Se connecter': 'Byɔ́ xɔ̀ mɛ',
  'Se connecter à mon espace': 'Byɔ́ xɔ̀ ce mɛ',
  'Connexion': 'Byɔ́ xɔ̀ mɛ',
  'Connexion établissement': 'Wemaxɔmɛ byɔ́ xɔ̀ mɛ',
  'Déconnexion': 'Tɔ́n sín xɔ̀ mɛ',
  'Mon espace': 'Xɔ̀ ce',
  'Demander une démo': 'Byɔ́ kpɔ́ndéwú',
  'Demander une démonstration': 'Byɔ́ kpɔ́ndéwú',
  'Planifier une démonstration': 'Tò kpɔ́ndéwú',
  'Demander un devis': 'Byɔ́ axɔ́kɛ́n',
  'Voir les formules': 'Kpɔ́n axɔ́ lɛ',
  'Voir les 11 modules complets': 'Kpɔ́n azɔ̌ 11 lɛ bǐ',
  'Explorer les fonctionnalités': 'Kpɔ́n azɔ̌ lɛ',
  'Envoyer': 'Sɛ́ dó',
  'Envoyer la demande': 'Sɛ́ nùbyɔ́ dó',
  'Envoyer un message': 'Sɛ́ wɛn dó',
  'Annuler': 'Jó dó',
  'Enregistrer': 'Wlǎn d\'ayǐ',
  'Enregistrer les modifications': 'Wlǎn ɖyɔɖyɔ lɛ d\'ayǐ',
  'Modifier': 'Ɖyɔ́',
  'Supprimer': 'Súnsún',
  'Actualiser': 'Vɔ́ bló',
  'Fermer': 'Sú',
  'Nouveau': 'Yɔ̌yɔ́',
  'Rechercher': 'Ba',
  'Retour à l\'accueil': 'Lɛ́kɔ wá bɛ̀bɛ̀',
  'Retourner à l\'accueil': 'Lɛ́kɔ wá bɛ̀bɛ̀',

  // Hero & Accueil public
  'Enseignement secondaire général & technique · Bénin': 'Wemaxɔmɛ linsinmɛ tɔn · Benɛ́',
  'Le logiciel de gestion scolaire bâti pour les collèges et lycées.':
    'Azɔ̌wanú wemaxɔmɛ tito tɔn e è bló nú linsinmɛ wemaxɔmɛ lɛ é.',
  'Inscriptions, notes conformes aux coefficients MESTFP 2024, bulletins PDF signés par QR code, recouvrement en FCFA et suivi parental — réunis dans une interface claire, rapide et cloisonnée par rôle.':
    'Nyǐkɔ wlǎnwlǎn, kɛ́n sɔgbe xá MESTFP 2024, wema kɛ́n tɔn kpo QR code kpo, akwɛ́ FCFA kpíkpɔ́n kpo mɛjitɔ́ lɛ sín alɔdó kpo ɖò fí ɖokpo.',
  'Direction & Finances': 'Gǎnhɔnyitɔ́ & Akwɛ́',
  'Notes & Bulletins': 'Kɛ́n & Wema kɛ́n tɔn',
  'Espace Parents': 'Mɛjitɔ́ lɛ sín xɔ̀',
  'Pensé pour chaque acteur': 'È bló nú mɛ ɖokpo ɖokpo',
  'Chaque responsable dispose exactement de son périmètre.':
    'Mɛ ɖokpo ɖokpo ɖó azɔ̌ tɔn pɛ́pɛ́.',
  'Direction & Comptabilité': 'Gǎn lɛ & Akwɛ́kpɔ́ntɔ́',
  'Censeur & Enseignants': 'Mɛsi gǎn & Mɛsi lɛ',
  'Surveillant & Préfet de discipline': 'Nùkpɔ́ntɔ́ & Sɛ́nkpɔ́ntɔ́',
  'Parents d\'élèves': 'Wemaxɔmɛví lɛ sín mɛjitɔ́ lɛ',
  'Zéro falsification': 'Mɛɖé sixu bló adingban ǎ',
  'Chaque papier officiel porte votre insigne et un QR code vérifiable.':
    'Wema ɖokpo ɖokpo ɖó wemaxɔmɛ sín wuntun kpo QR code e è sixu kpɔ́n é kpo.',
  'Questions fréquentes': 'Nùkanbyɔ́ e nɔ wá hwɛhwɛ lɛ',
  'Questions fréquentes.': 'Nùkanbyɔ́ e nɔ wá hwɛhwɛ lɛ.',
  'Réponses directes avant de déployer.': 'Xósin tlɔlɔ cóbɔ a na bɛ́.',
  'Lire toute la FAQ →': 'Xà nùkanbyɔ́ lɛ bǐ →',
  'Écrire à l\'équipe →': 'Wlǎn wɛn sɛ́ dó mǐ →',
  'Testez Scolaris avec la structure réelle de votre établissement.':
    'Tɛ́n Scolaris kpɔ́n xá wemaxɔmɛ towe sín tito.',

  // Pages publiques
  'Construire un outil sérieux pour les établissements scolaires du Bénin.':
    'Bló azɔ̌wanú ɖagbe ɖé nú Benɛ́ sín wemaxɔmɛ lɛ.',
  'Notre mission': 'Azɔ̌ mǐtɔn',
  'Notre vision': 'Nǔ e mǐ jló na mɔ é',
  'Nos valeurs': 'Walɔ ɖagbe mǐtɔn lɛ',
  'Problèmes résolus': 'Tagba e è ɖeɖɛ lɛ é',
  'Tous': 'Bǐ',
  'Pédagogie': 'Nǔkplɔ́nkplɔ́n',
  'Scolarité': 'Wemaxɔmɛví lɛ',
  'Finances': 'Akwɛ́',
  'Familles & IA': 'Xwedó & ScolaBot',
  'Gestion des élèves': 'Wemaxɔmɛví lɛ sín tito',
  'Gestion des enseignants & encadrement': 'Mɛsi lɛ kpo gǎn lɛ kpo',
  'Gestion pédagogique (MESTFP 2024)': 'Nǔkplɔ́nkplɔ́n tito (MESTFP 2024)',
  'Notes et évaluations': 'Kɛ́n lɛ & Tɛ́nkpɔ́n lɛ',
  'Emploi du temps & Vie scolaire': 'Ganmɛ & Wemaxɔmɛ gbɛzán',
  'Finances et paiements (FCFA)': 'Akwɛ́ & Axɔ́ súsu (FCFA)',
  'Bulletins et résultats': 'Wema kɛ́n tɔn lɛ',
  'Espace parents': 'Mɛjitɔ́ lɛ sín xɔ̀',
  'Communication & notifications': 'Wɛn sɛ́dó',
  'Statistiques & tableaux de bord': 'Kɛ́n kpíkpɔ́n',
  'Assistant IA — ScolaBot': 'Alɔdótɔ́ ScolaBot',
  'Gratuit / Démo': 'Vɔ̌nu / Kpɔ́ndéwú',
  'Gratuit': 'Vɔ̌nu',
  'Sur devis': 'Sɔgbe xá wemaxɔmɛ',
  'Recommandé': 'E nyɔ́ hú bǐ',
  'Comparatif détaillé des formules': 'Jlɛ̌ axɔ́ lɛ kpɔ́n',
  'Parlons de votre établissement.': 'Mǐ ni ɖɔ xó dó wemaxɔmɛ towe wu.',
  'Téléphone': 'Alokan',
  'WhatsApp Direct': 'WhatsApp tlɔlɔ',
  'E-mail': 'Imɛ́lu',
  'Localisation': 'Fí e mǐ ɖè é',
  'Disponibilité': 'Ganmɛ azɔ̌ tɔn',
  'Nom complet *': 'Nyǐkɔ towe bǐ *',
  'Adresse e-mail *': 'Imɛ́lu towe *',
  'Téléphone / WhatsApp': 'Alokan / WhatsApp',
  'Établissement': 'Wemaxɔmɛ',
  'Objet *': 'Nǔ e wu a wlan é *',
  'Votre besoin *': 'Wɛn towe *',

  // Espace connecté
  'Vue d\'ensemble': 'Nǔ bǐ kpɔ́n',
  'Tableau de bord': 'Nǔkplɔ́nkplɔ́n kɛ́n',
  'Établissements': 'Wemaxɔmɛ lɛ',
  'Directeurs & Équipes': 'Gǎn lɛ & Azɔ̌watɔ́ lɛ',
  'Élèves': 'Wemaxɔmɛví lɛ',
  'Inscriptions': 'Nyǐkɔ wlǎnwlǎn',
  'Classes & Affectations': 'Xɔ̀ lɛ & Azɔ̌',
  'Bulletins': 'Wema kɛ́n tɔn lɛ',
  'Vie scolaire & Discipline': 'Wemaxɔmɛ gbɛzán & Sɛ́n',
  'Finances & Frais': 'Akwɛ́ & Wemaxɔmɛ kwɛ́',
  'Équipe & Rôles': 'Azɔ̌watɔ́ lɛ & Tɛn yetɔn',
  'Paramètres & Alertes': 'Tito & Wɛn',
  'Mes Classes': 'Xɔ̀ ce lɛ',
  'Évaluations': 'Tɛ́nkpɔ́n lɛ',
  'Saisie des Notes': 'Wlǎn kɛ́n lɛ',
  'Appel de Classe': 'Ylɔ́ nyǐkɔ',
  'Examens Blancs': 'Tɛ́nkpɔ́n kpɔ́ndéwú tɔn',
  'Mes Enfants': 'Vǐ ce lɛ',
  'Absences & Retards': 'Mɛ e ma wá ǎ lɛ',
  'Notifications': 'Wɛn lɛ',
  'Sécurité (2FA)': 'Ayijayǐ (2FA)',
  'Historique': 'Tan',
  'ScolaBot — Assistant Scolaris': 'ScolaBot — Alɔdótɔ́ Scolaris tɔn',
  'Connecté en direct à vos données scolaires autorisées':
    'É ɖò nǔ wemaxɔmɛ towe tɔn lɛ kpɔ́n wɛ tlɔlɔ',
  'Accès strictement limité à vos données autorisées.':
    'Nǔ e è na gbè we lɛ kɛɖɛ wɛ a na mɔ.',
  'La gestion scolaire, simplement.': 'Wemaxɔmɛ tito, bɔkun.',
  'Produit': 'Azɔ̌wanú',
  'Entreprise': 'Azɔ̌xɔsa',
  'Tous droits réservés.': 'Acɛ bǐ nyí mǐtɔn.',
};

const translateString = (raw: string, lang: ResolvedLang): string => {
  if (lang === 'fr') return raw;
  const trimmed = raw.trim();
  if (!trimmed) return raw;
  const dict = lang === 'fon' ? DICT_FR_FON : DICT_FR_EN;
  const exact = dict[trimmed];
  if (exact) {
    return raw.replace(trimmed, exact);
  }
  return raw;
};

const originalTextMap = new WeakMap<Node, string>();
const originalAttrMap = new WeakMap<Element, Record<string, string>>();

const shouldSkipElement = (el: Element | null): boolean => {
  if (!el) return true;
  const tag = el.tagName;
  if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'NOSCRIPT' || tag === 'CODE' || tag === 'PRE') {
    return true;
  }
  return Boolean(el.closest('[data-no-translate="true"]'));
};

const applyTranslationToTree = (root: Node, lang: ResolvedLang) => {
  const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
  let node: Node | null = walker.nextNode();
  while (node) {
    const parentEl = node.parentElement;
    if (!shouldSkipElement(parentEl)) {
      if (!originalTextMap.has(node)) {
        originalTextMap.set(node, node.nodeValue || '');
      }
      const orig = originalTextMap.get(node) || '';
      const target = translateString(orig, lang);
      if (node.nodeValue !== target) {
        node.nodeValue = target;
      }
    }
    node = walker.nextNode();
  }

  if (root instanceof Element || root === document.body) {
    const container = root instanceof Element ? root : document.body;
    container.querySelectorAll('input[placeholder], textarea[placeholder], [title]').forEach((el) => {
      if (shouldSkipElement(el)) return;
      const saved = originalAttrMap.get(el) || {};
      ['placeholder', 'title'].forEach((attr) => {
        const currentVal = el.getAttribute(attr);
        if (currentVal !== null) {
          if (saved[attr] === undefined) saved[attr] = currentVal;
          const nextVal = translateString(saved[attr], lang);
          if (currentVal !== nextVal) el.setAttribute(attr, nextVal);
        }
      });
      originalAttrMap.set(el, saved);
    });
  }
};

export const LanguageProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [mode, setModeState] = useState<LangMode>(() => {
    if (typeof window === 'undefined') return 'auto';
    const saved = window.localStorage.getItem(STORAGE_KEY);
    if (saved === 'fr' || saved === 'en' || saved === 'fon' || saved === 'auto') return saved;
    return 'auto';
  });

  const resolvedLang: ResolvedLang = mode === 'auto' ? detectBrowserLang() : mode;

  useEffect(() => {
    document.documentElement.lang = resolvedLang;
    if (typeof document === 'undefined' || !document.body) return;

    applyTranslationToTree(document.body, resolvedLang);

    if (resolvedLang === 'fr') return;

    const observer = new MutationObserver((mutations) => {
      for (const m of mutations) {
        m.addedNodes.forEach((added) => {
          if (added.nodeType === Node.ELEMENT_NODE || added.nodeType === Node.TEXT_NODE) {
            applyTranslationToTree(added, resolvedLang);
          }
        });
      }
    });

    observer.observe(document.body, { childList: true, subtree: true });
    return () => observer.disconnect();
  }, [resolvedLang]);

  const setMode = (next: LangMode) => {
    setModeState(next);
    try {
      window.localStorage.setItem(STORAGE_KEY, next);
    } catch {
      // Ignore storage errors
    }
  };

  const cycleMode = () => {
    const order: LangMode[] = ['auto', 'fr', 'en', 'fon'];
    const next = order[(order.indexOf(mode) + 1) % order.length];
    setMode(next);
  };

  return (
    <LanguageContext.Provider value={{ mode, resolvedLang, setMode, cycleMode }}>
      {children}
    </LanguageContext.Provider>
  );
};

export const useLanguage = (): LanguageContextValue => {
  const ctx = useContext(LanguageContext);
  if (!ctx) throw new Error('useLanguage doit être utilisé dans LanguageProvider');
  return ctx;
};
