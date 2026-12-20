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
  'Se connecter': 'Wọlé',
  'Connexion': 'Ìwọlé',
  'Déconnexion': 'Jáde',
  'Tableau de bord': 'Pátákó àkóso',
  'Vue d\'ensemble': 'Àkópọ̀',
  'Élèves': 'Àwọn akẹ́kọ̀ọ́',
  'Parents': 'Àwọn òbí',
  'Enseignants': 'Àwọn olùkọ́',
  'Classes': 'Àwọn kíláàsì',
  'Notes': 'Àwọn àmì',
  'Bulletins': 'Ìwé ìròyìn àbájáde',
  'Emploi du temps': 'Àtòjọ àkókò ẹ̀kọ́',
  'Absences': 'Àìsí ní ilé-ìwé',
  'Absences & Retards': 'Àìsí àti ìpẹ́',
  'Finances & Frais': 'Ìṣúná àti owó ilé-ìwé',
  'Paiements': 'Ìsanwó',
  'Notifications': 'Àwọn ìfitónilétí',
  'Circulaires & Messagerie': 'Ìkéde àti ìfọ̀rọ̀wánilẹ́nuwò',
  'Enregistrer': 'Fipamọ́',
  'Annuler': 'Fagilé',
  'Supprimer': 'Parẹ́',
  'Télécharger': 'Gba sílẹ̀',
  'Bonjour': 'Ẹ káàárọ̀ / Ẹ kú ìrọ̀lẹ́',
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
const EN_CACHE_KEY = 'scolaris_en_cache_v2';

const LanguageContext = createContext<LanguageContextValue | undefined>(undefined);

const detectBrowserLang = (): ResolvedLang => {
  if (typeof navigator === 'undefined') return 'fr';
  const nav = (navigator.language || 'fr').toLowerCase();
  if (nav.startsWith('fon')) return 'fon';
  if (nav.startsWith('en')) return 'en';
  return 'fr';
};

const loadEnCache = (): Record<string, string> => {
  try {
    const raw = window.localStorage.getItem(EN_CACHE_KEY);
    return raw ? JSON.parse(raw) : {};
  } catch {
    return {};
  }
};

const enCache: Record<string, string> = typeof window !== 'undefined' ? loadEnCache() : {};
const pendingNodesByKey = new Map<string, Set<Node>>();
const queueEn: string[] = [];
const queuedSet = new Set<string>();
let processingQueue = false;
let saveTimer: number | null = null;
let currentActiveLang: ResolvedLang = 'fr';

const persistEnCache = () => {
  if (saveTimer !== null) return;
  saveTimer = window.setTimeout(() => {
    saveTimer = null;
    try {
      const entries = Object.entries(enCache).slice(-800);
      window.localStorage.setItem(EN_CACHE_KEY, JSON.stringify(Object.fromEntries(entries)));
    } catch {
      // Ignore quota errors
    }
  }, 600);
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

const processEnQueue = async () => {
  if (processingQueue) return;
  processingQueue = true;

  while (queueEn.length > 0) {
    if (currentActiveLang !== 'en') {
      queueEn.length = 0;
      queuedSet.clear();
      break;
    }

    const key = queueEn.shift()!;
    queuedSet.delete(key);

    if (enCache[key]) continue;

    try {
      // MyMemory API (CORS ouvert nativement, gratuit, sans clé requise)
      const url = `https://api.mymemory.translated.net/get?q=${encodeURIComponent(key.slice(0, 480))}&langpair=fr|en`;
      const res = await fetch(url);
      if (res.ok) {
        const data = await res.json();
        const translated = String(data?.responseData?.translatedText || '').trim();
        if (translated && !translated.toUpperCase().includes('MYMEMORY WARNING')) {
          enCache[key] = translated;
          persistEnCache();
          if (currentActiveLang === 'en') {
            const nodes = pendingNodesByKey.get(key);
            if (nodes) {
              isApplying = true;
              try {
                nodes.forEach((n) => {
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
            }
          }
        }
      }
    } catch {
      // Repli silencieux hors ligne
    } finally {
      pendingNodesByKey.delete(key);
    }

    // Petite pause anti rate-limit
    await new Promise((r) => setTimeout(r, 80));
  }

  processingQueue = false;
};

const translateImmediate = (raw: string, lang: ResolvedLang, node?: Node): string => {
  if (lang === 'fr') return raw;
  const key = normalizeI18nKey(raw);
  if (!isTranslatableKey(key)) return raw;

  if (lang === 'fon') {
    const exact = DICT_FR_FON[key] ?? DICT_FR_FON_LOWER[key.toLowerCase()];
    if (exact) return replacePreservingEdges(raw, exact);
    const ruled = translateWithFonRules(key);
    return ruled !== key ? replacePreservingEdges(raw, ruled) : raw;
  }

  if (lang === 'yo') {
    const exactYo = DICT_FR_YO[key] ?? DICT_FR_YO_LOWER[key.toLowerCase()];
    if (exactYo) return replacePreservingEdges(raw, exactYo);
    return raw;
  }

  // Mode EN : 1) dictionnaire exact normalisé (insensible à la casse), 2) cache local, 3) file MyMemory CORS-safe
  const exactEn = DICT_FR_EN[key] ?? DICT_FR_EN_LOWER[key.toLowerCase()];
  if (exactEn) return replacePreservingEdges(raw, exactEn);

  if (enCache[key]) {
    return replacePreservingEdges(raw, enCache[key]);
  }

  if (node && typeof fetch !== 'undefined') {
    if (!pendingNodesByKey.has(key)) {
      pendingNodesByKey.set(key, new Set());
    }
    pendingNodesByKey.get(key)!.add(node);
    if (!queuedSet.has(key)) {
      queuedSet.add(key);
      queueEn.push(key);
      void processEnQueue();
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
    // Vider les mutations générées par notre propre traduction avant de réactiver l'observateur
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
            // Ignorer nos propres mutations de traduction (ne jamais écraser le texte source FR)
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

    // Deuxième passe sur la frame suivante + 180ms pour capter les composants chargés en lazy()
    const rafId = window.requestAnimationFrame(() => {
      applyTranslationToTree(document.body, resolvedLang);
    });
    const timerId = window.setTimeout(() => {
      applyTranslationToTree(document.body, resolvedLang);
    }, 180);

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
    const order: LangMode[] = ['fr', 'en', 'fon'];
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
