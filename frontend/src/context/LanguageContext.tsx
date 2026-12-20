import React, { createContext, useContext, useEffect, useState } from 'react';
import {
  DICT_FR_EN,
  DICT_FR_EN_LOWER,
  DICT_FR_FON,
  DICT_FR_FON_LOWER,
  normalizeI18nKey,
  translateWithFonRules,
} from '../i18n/dictionaries';

export type LangMode = 'fr' | 'en' | 'fon' | 'yo';
export type ResolvedLang = 'fr' | 'en' | 'fon' | 'yo';

const DICT_FR_YO: Record<string, string> = {
  'Accueil': 'Ilé',
  'Fonctionnalités': 'Àwọn ẹ̀yà ara',
  'Tarifs': 'Àwọn iye owó',
  'À propos': 'Nípa wa',
  'Contact': 'Kàn sí wa',
  'FAQ': 'Àwọn ìbéèrè',
  'Se connecter': 'Wọlé',
  'Connexion': 'Ìwọlé',
  'Déconnexion': 'Jáde',
  'Demander une démo': 'Béèrè àfihàn',
  'Demander une démonstration': 'Béèrè àfihàn',
  'Tableau de bord': 'Pátákó àkóso',
  "Vue d'ensemble": 'Àkópọ̀',
  'Mon espace': 'Àyè mi',
  'Élèves': 'Àwọn akẹ́kọ̀ọ́',
  'Parents': 'Àwọn òbí',
  'Enseignants': 'Àwọn olùkọ́',
  'Classes': 'Àwọn kíláàsì',
  'Classes & Affectations': 'Àwọn kíláàsì àti iṣẹ́',
  'Inscriptions': 'Ìforúkọsílẹ̀',
  'Pré-inscriptions': 'Ìforúkọsílẹ̀ ṣáájú',
  'Notes': 'Àwọn àmì',
  'Mes Notes': 'Àwọn àmì mi',
  'Saisie des Notes': 'Ìkọsílẹ̀ àwọn àmì',
  'Évaluations': 'Àwọn ìdánwò',
  'Bulletins': 'Ìwé ìròyìn àbájáde',
  'Mes Bulletins': 'Ìwé ìròyìn mi',
  'Conseil de Classe': 'Ìgbìmọ̀ kíláàsì',
  'Emploi du temps': 'Àtòjọ àkókò ẹ̀kọ́',
  'Emploi du temps & Devoirs': 'Àtòjọ àkókò àti iṣẹ́ ilé',
  'Cahier de texte & Devoirs': 'Ìwé ẹ̀kọ́ àti iṣẹ́ ilé',
  'Cours & Devoirs PDF': 'Ẹ̀kọ́ àti iṣẹ́ PDF',
  'QCM en ligne': 'Ìdánwò lórí ayélujára',
  'Absences': 'Àìsí ní ilé-ìwé',
  'Mes Absences': 'Àìsí mi',
  'Absences & Retards': 'Àìsí àti ìpẹ́',
  'Vie scolaire & Discipline': 'Ìgbésí ayé ilé-ìwé àti ìbáwí',
  'Santé & Infirmerie': 'Ìlera àti ilé ìtọ́jú',
  'Bibliothèque, Cantine & Bus': 'Ilé-ìwé, oúnjẹ àti ọkọ̀',
  'Finances & Frais': 'Ìṣúná àti owó ilé-ìwé',
  'Dépenses & Budget': 'Ìnáwó àti ètò ìṣúná',
  'RH & Vacations': 'Àwọn òṣìṣẹ́ àti owó oṣù',
  'Paiements': 'Ìsanwó',
  'Notifications': 'Àwọn ìfitónilétí',
  'Circulaires': 'Àwọn ìkéde',
  'Circulaires & Messagerie': 'Ìkéde àti ìfọ̀rọ̀wánilẹ́nuwò',
  'Messagerie directe': 'Ìfọ̀rọ̀wánilẹ́nuwò tààrà',
  "Journal d'audit": 'Ìwé àkọsílẹ̀ àyẹ̀wò',
  'Examens & Inspection': 'Ìdánwò àti àyẹ̀wò',
  'Examens Blancs': 'Ìdánwò àdánwò',
  'Paramètres & Sauvegardes': 'Ètò àti ìpamọ́',
  'Mon abonnement SaaS': 'Ìforúkọsílẹ̀ SaaS mi',
  'Abonnements SaaS': 'Àwọn ìforúkọsílẹ̀ SaaS',
  'Établissements': 'Àwọn ilé-ìwé',
  'Équipe & Rôles': 'Ẹgbẹ́ àti ojúṣe',
  'Sécurité & 2FA': 'Ààbò àti 2FA',
  'Mon Profil': 'Profaili mi',
  'Mes Enfants': 'Àwọn ọmọ mi',
  'Mes Classes': 'Àwọn kíláàsì mi',
  'Appel de Classe': 'Ìpè orúkọ kíláàsì',
  'Calendrier & RDV': 'Kàlẹ́ńdà àti ìpàdé',
  'Enregistrer': 'Fipamọ́',
  'Annuler': 'Fagilé',
  'Supprimer': 'Parẹ́',
  'Modifier': 'Ṣàtúnṣe',
  'Ajouter': 'Fi kún',
  'Rechercher': 'Wá',
  'Actualiser': 'Sọ di tuntun',
  'Télécharger': 'Gba sílẹ̀',
  'Imprimer': 'Tẹ̀ jáde',
  'Envoyer': 'Firánṣẹ́',
  'Fermer': 'Tì',
  'Bonjour': 'Ẹ káàárọ̀',
  'Toutes les classes': 'Gbogbo kíláàsì',
  'Tableau général': 'Tábìlì gbogbogbò',
  'Par jour': 'Lọ́jọ́ọjọ́',
  'Lundi': 'Ọjọ́ Ajé',
  'Mardi': 'Ọjọ́ Ìṣẹ́gun',
  'Mercredi': 'Ọjọ́rú',
  'Jeudi': 'Ọjọ́bọ̀',
  'Vendredi': 'Ọjọ́ Ẹtì',
  'Samedi': 'Ọjọ́ Àbámẹ́ta',
};

const DICT_FR_YO_LOWER: Record<string, string> = Object.fromEntries(
  Object.entries(DICT_FR_YO).map(([k, v]) => [k.toLowerCase(), v])
);

interface LanguageContextValue {
  mode: LangMode;
  resolvedLang: ResolvedLang;
  setMode: (mode: LangMode) => void;
  cycleMode: () => void;
}

const STORAGE_KEY = 'scolaris_lang';
const CACHE_KEYS: Record<'en' | 'yo', string> = {
  en: 'scolaris_en_cache_v3',
  yo: 'scolaris_yo_cache_v1',
};

const LanguageContext = createContext<LanguageContextValue | undefined>(undefined);

const detectBrowserLang = (): ResolvedLang => {
  if (typeof navigator === 'undefined') return 'fr';
  const nav = (navigator.language || 'fr').toLowerCase();
  if (nav.startsWith('fon')) return 'fon';
  if (nav.startsWith('yo')) return 'yo';
  if (nav.startsWith('en')) return 'en';
  return 'fr';
};

const loadCache = (lang: 'en' | 'yo'): Record<string, string> => {
  try {
    const raw = window.localStorage.getItem(CACHE_KEYS[lang]);
    return raw ? JSON.parse(raw) : {};
  } catch {
    return {};
  }
};

const remoteCache: Record<'en' | 'yo', Record<string, string>> =
  typeof window !== 'undefined'
    ? { en: loadCache('en'), yo: loadCache('yo') }
    : { en: {}, yo: {} };

const pendingNodesByKey = new Map<string, Set<Node>>();
const queue: Array<{ lang: 'en' | 'yo'; key: string }> = [];
const queuedSet = new Set<string>();
let activeWorkers = 0;
const MAX_CONCURRENT_WORKERS = 4;
let saveTimer: number | null = null;
let currentActiveLang: ResolvedLang = 'fr';

const persistCache = (lang: 'en' | 'yo') => {
  if (saveTimer !== null) return;
  saveTimer = window.setTimeout(() => {
    saveTimer = null;
    try {
      const entries = Object.entries(remoteCache[lang]).slice(-1000);
      window.localStorage.setItem(CACHE_KEYS[lang], JSON.stringify(Object.fromEntries(entries)));
    } catch {
      // Ignore quota errors
    }
  }, 500);
};

const originalTextMap = new WeakMap<Node, string>();
const lastAppliedTextMap = new WeakMap<Node, string>();
const originalAttrMap = new WeakMap<Element, Record<string, string>>();
let activeObserver: MutationObserver | null = null;
let isApplying = false;

const shouldSkipElement = (el: Element | null): boolean => {
  if (!el) return true;
  const tag = el.tagName;
  if (
    tag === 'SCRIPT' ||
    tag === 'STYLE' ||
    tag === 'NOSCRIPT' ||
    tag === 'CODE' ||
    tag === 'PRE' ||
    tag === 'SVG'
  ) {
    return true;
  }
  if (el.closest('svg')) return true;
  return Boolean(el.closest('[data-no-translate="true"]'));
};

const isTranslatableKey = (key: string): boolean => {
  if (key.length < 2) return false;
  if (/^[\d\s.,/%+:–—-]+$/.test(key)) return false;
  if (/^[A-Z0-9._@-]{2,14}$/.test(key)) return false;
  if (/^https?:\/\//i.test(key)) return false;
  if (/^\+?\d[\d\s-]{6,}$/.test(key)) return false;
  return /[a-zA-ZÀ-ÿ]/.test(key);
};

const replacePreservingEdges = (orig: string, translated: string): string => {
  const lead = orig.match(/^\s*/)?.[0] ?? '';
  const trail = orig.match(/\s*$/)?.[0] ?? '';
  return `${lead}${translated}${trail}`;
};

const applyResolvedRemoteText = (compositeKey: string, translated: string, lang: 'en' | 'yo') => {
  if (currentActiveLang !== lang) return;
  const nodes = pendingNodesByKey.get(compositeKey);
  if (!nodes) return;

  isApplying = true;
  try {
    nodes.forEach((n) => {
      if (!n.isConnected) return;
      const orig = originalTextMap.get(n);
      if (orig) {
        const nextText = replacePreservingEdges(orig, translated);
        lastAppliedTextMap.set(n, nextText);
        n.nodeValue = nextText;
      }
    });
  } finally {
    activeObserver?.takeRecords();
    isApplying = false;
  }
};

const pumpQueue = () => {
  while (activeWorkers < MAX_CONCURRENT_WORKERS && queue.length > 0) {
    const job = queue.shift()!;
    const compositeKey = `${job.lang}::${job.key}`;
    queuedSet.delete(compositeKey);

    if (currentActiveLang !== job.lang) {
      pendingNodesByKey.delete(compositeKey);
      continue;
    }

    if (remoteCache[job.lang][job.key]) {
      applyResolvedRemoteText(compositeKey, remoteCache[job.lang][job.key], job.lang);
      pendingNodesByKey.delete(compositeKey);
      continue;
    }

    activeWorkers++;
    const url = `https://api.mymemory.translated.net/get?q=${encodeURIComponent(job.key.slice(0, 480))}&langpair=fr|${job.lang}`;

    fetch(url)
      .then((res) => (res.ok ? res.json() : null))
      .then((data) => {
        const translated = String(data?.responseData?.translatedText || '').trim();
        if (
          translated &&
          !translated.toUpperCase().includes('MYMEMORY WARNING') &&
          !translated.toUpperCase().includes('QUERY LENGTH LIMIT')
        ) {
          remoteCache[job.lang][job.key] = translated;
          persistCache(job.lang);
          applyResolvedRemoteText(compositeKey, translated, job.lang);
        }
      })
      .catch(() => {
        // Repli silencieux hors ligne
      })
      .finally(() => {
        pendingNodesByKey.delete(compositeKey);
        activeWorkers--;
        pumpQueue();
      });
  }
};

const lookupDictionary = (key: string, lang: ResolvedLang): string | null => {
  if (lang === 'fon') {
    const exact = DICT_FR_FON[key] ?? DICT_FR_FON_LOWER[key.toLowerCase()];
    if (exact) return exact;
    const ruled = translateWithFonRules(key);
    return ruled !== key ? ruled : null;
  }
  if (lang === 'yo') {
    const exact = DICT_FR_YO[key] ?? DICT_FR_YO_LOWER[key.toLowerCase()];
    if (exact) return exact;
    if (remoteCache.yo[key]) return remoteCache.yo[key];
    return null;
  }
  if (lang === 'en') {
    const exact = DICT_FR_EN[key] ?? DICT_FR_EN_LOWER[key.toLowerCase()];
    if (exact) return exact;
    if (remoteCache.en[key]) return remoteCache.en[key];
    return null;
  }
  return null;
};

const translateImmediate = (raw: string, lang: ResolvedLang, node?: Node): string => {
  if (lang === 'fr') return raw;
  const key = normalizeI18nKey(raw);
  if (!isTranslatableKey(key)) return raw;

  // 1) Correspondance directe dictionnaire / cache local
  const direct = lookupDictionary(key, lang);
  if (direct) return replacePreservingEdges(raw, direct);

  // 2) Gestion des compteurs dynamiques : ex. "Circulaires (5)" ou "Emploi du temps (12)"
  const countMatch = key.match(/^(.+?)\s*(\(\d+\))$/);
  if (countMatch) {
    const baseTr = lookupDictionary(countMatch[1].trim(), lang);
    if (baseTr) {
      return replacePreservingEdges(raw, `${baseTr} ${countMatch[2]}`);
    }
  }

  // 3) Traduction asynchrone MyMemory pour EN et YO (4 workers parallèles + cache persistant)
  if ((lang === 'en' || lang === 'yo') && node && typeof fetch !== 'undefined') {
    const compositeKey = `${lang}::${key}`;
    if (!pendingNodesByKey.has(compositeKey)) {
      pendingNodesByKey.set(compositeKey, new Set());
    }
    pendingNodesByKey.get(compositeKey)!.add(node);
    if (!queuedSet.has(compositeKey)) {
      queuedSet.add(compositeKey);
      queue.push({ lang, key });
      pumpQueue();
    }
  }

  return raw;
};

const applyTranslationToTree = (root: Node, lang: ResolvedLang) => {
  if (isApplying) return;
  isApplying = true;

  try {
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    let node: Node | null = walker.nextNode();
    while (node) {
      const parentEl = node.parentElement;
      if (!shouldSkipElement(parentEl)) {
        if (!originalTextMap.has(node)) {
          originalTextMap.set(node, node.nodeValue || '');
        }
        const orig = originalTextMap.get(node) || '';
        const target = translateImmediate(orig, lang, node);
        if (node.nodeValue !== target) {
          lastAppliedTextMap.set(node, target);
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
            const nextVal = translateImmediate(saved[attr], lang);
            if (currentVal !== nextVal) el.setAttribute(attr, nextVal);
          }
        });
        originalAttrMap.set(el, saved);
      });
    }
  } finally {
    activeObserver?.takeRecords();
    isApplying = false;
  }
};

export const LanguageProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [mode, setModeState] = useState<LangMode>(() => {
    if (typeof window === 'undefined') return 'fr';
    const saved = window.localStorage.getItem(STORAGE_KEY);
    if (saved === 'fr' || saved === 'en' || saved === 'fon' || saved === 'yo') return saved;
    return detectBrowserLang();
  });

  const resolvedLang: ResolvedLang = mode;

  useEffect(() => {
    currentActiveLang = resolvedLang;
    document.documentElement.lang = resolvedLang;
    if (typeof document === 'undefined' || !document.body) return;

    // Vider la file de la langue précédente
    queue.length = 0;
    queuedSet.clear();
    pendingNodesByKey.clear();

    applyTranslationToTree(document.body, resolvedLang);

    const observer = new MutationObserver((mutations) => {
      if (isApplying) return;
      for (const m of mutations) {
        if (m.type === 'childList') {
          m.addedNodes.forEach((added) => {
            if (added.nodeType === Node.ELEMENT_NODE || added.nodeType === Node.TEXT_NODE) {
              applyTranslationToTree(added, resolvedLang);
            }
          });
        } else if (m.type === 'characterData' && m.target.nodeType === Node.TEXT_NODE) {
          const textNode = m.target;
          if (!shouldSkipElement(textNode.parentElement)) {
            const freshText = textNode.nodeValue || '';
            if (lastAppliedTextMap.get(textNode) === freshText) {
              continue;
            }
            originalTextMap.set(textNode, freshText);
            if (resolvedLang !== 'fr') {
              isApplying = true;
              try {
                const target = translateImmediate(freshText, resolvedLang, textNode);
                if (textNode.nodeValue !== target) {
                  lastAppliedTextMap.set(textNode, target);
                  textNode.nodeValue = target;
                }
              } finally {
                observer.takeRecords();
                isApplying = false;
              }
            }
          }
        }
      }
    });

    activeObserver = observer;
    observer.observe(document.body, { childList: true, subtree: true, characterData: true });

    const rafId = window.requestAnimationFrame(() => {
      applyTranslationToTree(document.body, resolvedLang);
    });
    const timerId = window.setTimeout(() => {
      applyTranslationToTree(document.body, resolvedLang);
    }, 220);

    return () => {
      window.cancelAnimationFrame(rafId);
      window.clearTimeout(timerId);
      observer.disconnect();
      if (activeObserver === observer) activeObserver = null;
    };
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
    const order: LangMode[] = ['fr', 'en', 'fon', 'yo'];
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
