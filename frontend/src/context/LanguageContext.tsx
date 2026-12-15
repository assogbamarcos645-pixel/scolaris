import React, { createContext, useContext, useEffect, useState } from 'react';
import { DICT_FR_EN, DICT_FR_FON, translateWithFonRules } from '../i18n/dictionaries';

export type LangMode = 'fr' | 'en' | 'fon';
export type ResolvedLang = 'fr' | 'en' | 'fon';

interface LanguageContextValue {
  mode: LangMode;
  resolvedLang: ResolvedLang;
  setMode: (mode: LangMode) => void;
  cycleMode: () => void;
}

const STORAGE_KEY = 'scolaris_lang';
const EN_CACHE_KEY = 'scolaris_en_cache_v1';

const LanguageContext = createContext<LanguageContextValue | undefined>(undefined);

const detectBrowserLang = (): ResolvedLang => {
  if (typeof navigator === 'undefined') return 'fr';
  const nav = (navigator.language || 'fr').toLowerCase();
  if (nav.startsWith('fon')) return 'fon';
  if (nav.startsWith('en')) return 'en';
  return 'fr';
};

// Cache persistant des traductions automatiques EN (Google Translate public endpoint)
const loadEnCache = (): Record<string, string> => {
  try {
    const raw = window.localStorage.getItem(EN_CACHE_KEY);
    return raw ? JSON.parse(raw) : {};
  } catch {
    return {};
  }
};

const enCache: Record<string, string> = typeof window !== 'undefined' ? loadEnCache() : {};
const inFlightEn = new Set<string>();
const pendingNodesByText = new Map<string, Set<Node>>();
let saveTimer: number | null = null;

const persistEnCache = () => {
  if (saveTimer !== null) return;
  saveTimer = window.setTimeout(() => {
    saveTimer = null;
    try {
      const entries = Object.entries(enCache).slice(-600);
      window.localStorage.setItem(EN_CACHE_KEY, JSON.stringify(Object.fromEntries(entries)));
    } catch {
      // Ignore quota errors
    }
  }, 800);
};

const originalTextMap = new WeakMap<Node, string>();
const originalAttrMap = new WeakMap<Element, Record<string, string>>();
let isApplying = false;

const shouldSkipElement = (el: Element | null): boolean => {
  if (!el) return true;
  const tag = el.tagName;
  if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'NOSCRIPT' || tag === 'CODE' || tag === 'PRE') {
    return true;
  }
  return Boolean(el.closest('[data-no-translate="true"]'));
};

const isTranslatableText = (trimmed: string): boolean => {
  if (trimmed.length < 2) return false;
  // Ignorer les nombres purs, montants FCFA purs, dates, codes courts tout en majuscules sans espace
  if (/^[\d\s.,/%+:–—-]+$/.test(trimmed)) return false;
  if (/^[A-Z0-9._@-]{2,14}$/.test(trimmed)) return false;
  if (/^https?:\/\//i.test(trimmed)) return false;
  return /[a-zA-ZÀ-ÿ]/.test(trimmed);
};

const fetchGoogleTranslateEn = async (trimmed: string, activeLangRef: { current: ResolvedLang }) => {
  if (inFlightEn.has(trimmed) || enCache[trimmed]) return;
  inFlightEn.add(trimmed);
  try {
    const url = `https://translate.googleapis.com/translate_a/single?client=gtx&sl=fr&tl=en&dt=t&q=${encodeURIComponent(trimmed)}`;
    const res = await fetch(url);
    if (!res.ok) return;
    const data = await res.json();
    const translated = Array.isArray(data?.[0])
      ? data[0].map((part: any) => (Array.isArray(part) ? part[0] : '')).join('')
      : '';
    if (translated && translated.trim()) {
      enCache[trimmed] = translated.trim();
      persistEnCache();
      if (activeLangRef.current === 'en') {
        const nodes = pendingNodesByText.get(trimmed);
        if (nodes) {
          isApplying = true;
          nodes.forEach((n) => {
            const orig = originalTextMap.get(n);
            if (orig) {
              n.nodeValue = orig.replace(trimmed, enCache[trimmed]);
            }
          });
          isApplying = false;
        }
      }
    }
  } catch {
    // Repli silencieux si hors ligne ou bloqué
  } finally {
    inFlightEn.delete(trimmed);
    pendingNodesByText.delete(trimmed);
  }
};

const translateImmediate = (
  raw: string,
  lang: ResolvedLang,
  node?: Node,
  activeLangRef?: { current: ResolvedLang }
): string => {
  if (lang === 'fr') return raw;
  const trimmed = raw.trim();
  if (!isTranslatableText(trimmed)) return raw;

  if (lang === 'fon') {
    const exact = DICT_FR_FON[trimmed];
    if (exact) return raw.replace(trimmed, exact);
    const ruled = translateWithFonRules(trimmed);
    return ruled !== trimmed ? raw.replace(trimmed, ruled) : raw;
  }

  // Mode EN : 1) dictionnaire exact, 2) cache local, 3) traduction auto asynchrone
  const exactEn = DICT_FR_EN[trimmed];
  if (exactEn) return raw.replace(trimmed, exactEn);

  if (enCache[trimmed]) {
    return raw.replace(trimmed, enCache[trimmed]);
  }

  if (node && activeLangRef && typeof fetch !== 'undefined') {
    if (!pendingNodesByText.has(trimmed)) {
      pendingNodesByText.set(trimmed, new Set());
    }
    pendingNodesByText.get(trimmed)!.add(node);
    void fetchGoogleTranslateEn(trimmed, activeLangRef);
  }

  return raw;
};

const applyTranslationToTree = (
  root: Node,
  lang: ResolvedLang,
  activeLangRef: { current: ResolvedLang }
) => {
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
        const target = translateImmediate(orig, lang, node, activeLangRef);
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
            const nextVal = translateImmediate(saved[attr], lang);
            if (currentVal !== nextVal) el.setAttribute(attr, nextVal);
          }
        });
        originalAttrMap.set(el, saved);
      });
    }
  } finally {
    isApplying = false;
  }
};

export const LanguageProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [mode, setModeState] = useState<LangMode>(() => {
    if (typeof window === 'undefined') return 'fr';
    const saved = window.localStorage.getItem(STORAGE_KEY);
    if (saved === 'fr' || saved === 'en' || saved === 'fon') return saved;
    return detectBrowserLang();
  });

  const resolvedLang: ResolvedLang = mode;

  useEffect(() => {
    const activeLangRef = { current: resolvedLang };
    document.documentElement.lang = resolvedLang;
    if (typeof document === 'undefined' || !document.body) return;

    applyTranslationToTree(document.body, resolvedLang, activeLangRef);

    // Observer toute mutation React (changement de page, modals, onglets, ScolaBot)
    const observer = new MutationObserver((mutations) => {
      if (isApplying) return;
      for (const m of mutations) {
        if (m.type === 'childList') {
          m.addedNodes.forEach((added) => {
            if (added.nodeType === Node.ELEMENT_NODE || added.nodeType === Node.TEXT_NODE) {
              applyTranslationToTree(added, resolvedLang, activeLangRef);
            }
          });
        }
      }
    });

    observer.observe(document.body, { childList: true, subtree: true });
    return () => {
      activeLangRef.current = 'fr';
      observer.disconnect();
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
