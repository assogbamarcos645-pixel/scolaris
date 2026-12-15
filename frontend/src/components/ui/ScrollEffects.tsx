import React, { useEffect, useRef, useState } from 'react';
import { useLocation } from 'react-router-dom';
import { ArrowUp } from 'lucide-react';
import { cn } from '../../utils/cn';

const prefersReducedMotion = (): boolean =>
  typeof window !== 'undefined' &&
  Boolean(window.matchMedia?.('(prefers-reduced-motion: reduce)').matches);

/**
 * Remonte automatiquement en haut de la page lors des changements de route.
 */
export const ScrollToTopOnNavigate: React.FC = () => {
  const { pathname } = useLocation();
  useEffect(() => {
    window.scrollTo({ top: 0, behavior: 'auto' });
  }, [pathname]);
  return null;
};

/**
 * Barre de progression de lecture bien visible (4px) fixée tout en haut du navigateur.
 */
export const ScrollProgressBar: React.FC = () => {
  const [progress, setProgress] = useState(0);

  useEffect(() => {
    let rafId = 0;
    const update = () => {
      rafId = 0;
      const scrollTop = window.scrollY || document.documentElement.scrollTop;
      const maxScroll = document.documentElement.scrollHeight - window.innerHeight;
      const pct = maxScroll > 0 ? Math.min(1, Math.max(0, scrollTop / maxScroll)) : 0;
      setProgress(pct);
    };
    const onScroll = () => {
      if (!rafId) rafId = window.requestAnimationFrame(update);
    };
    update();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    return () => {
      if (rafId) window.cancelAnimationFrame(rafId);
      window.removeEventListener('scroll', onScroll);
      window.removeEventListener('resize', onScroll);
    };
  }, []);

  return (
    <div
      aria-hidden="true"
      className="fixed top-0 left-0 right-0 h-1 z-50 pointer-events-none bg-black/5 dark:bg-white/10"
    >
      <div
        className="h-full origin-left bg-gradient-to-r from-[#FF6624] via-[#EE9B29] to-[#355CF5]"
        style={{ transform: `scaleX(${progress})` }}
      />
    </div>
  );
};

/**
 * Bouton flottant "Retour en haut" avec anneau de progression visible après 300px.
 */
export const BackToTopButton: React.FC = () => {
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    const onScroll = () => setVisible(window.scrollY > 300);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  return (
    <button
      type="button"
      onClick={() =>
        window.scrollTo({ top: 0, behavior: prefersReducedMotion() ? 'auto' : 'smooth' })
      }
      aria-label="Retour en haut de la page"
      title="Retour en haut"
      data-no-translate="true"
      className={cn(
        'fixed bottom-24 right-6 z-30 w-11 h-11 rounded-full bg-[#2329A8] hover:bg-[#FF6624] text-white border border-white/25 flex items-center justify-center transition-all duration-300 scolaris-elev-pill',
        visible
          ? 'opacity-100 translate-y-0 pointer-events-auto'
          : 'opacity-0 translate-y-6 pointer-events-none'
      )}
    >
      <ArrowUp className="w-5 h-5" />
    </button>
  );
};

/**
 * Révélation franche et fluide au scroll (glissement 44px + scale 0.96 -> 1 + fondu).
 */
export const ScrollReveal: React.FC<{
  children: React.ReactNode;
  delay?: number;
  direction?: 'up' | 'left' | 'right';
  className?: string;
}> = ({ children, delay = 0, direction = 'up', className }) => {
  const ref = useRef<HTMLDivElement | null>(null);
  const [shown, setShown] = useState(() => prefersReducedMotion());

  useEffect(() => {
    if (shown || !ref.current || typeof IntersectionObserver === 'undefined') {
      setShown(true);
      return;
    }
    const observer = new IntersectionObserver(
      (entries) => {
        if (entries.some((e) => e.isIntersecting)) {
          setShown(true);
          observer.disconnect();
        }
      },
      { threshold: 0.04, rootMargin: '0px 0px 40px 0px' }
    );
    observer.observe(ref.current);
    return () => observer.disconnect();
  }, [shown]);

  const hiddenTransform =
    direction === 'left'
      ? '-translate-x-10 scale-[0.97]'
      : direction === 'right'
      ? 'translate-x-10 scale-[0.97]'
      : 'translate-y-11 scale-[0.97]';

  return (
    <div
      ref={ref}
      style={{
        transitionDelay: shown ? `${delay}ms` : '0ms',
        transitionTimingFunction: 'cubic-bezier(0.22, 1, 0.36, 1)',
      }}
      className={cn(
        'transition-all duration-700 will-change-transform',
        shown ? 'opacity-100 translate-y-0 translate-x-0 scale-100' : `opacity-0 ${hiddenTransform}`,
        className
      )}
    >
      {children}
    </div>
  );
};

/**
 * Parallaxe marquée et fluide GPU sur les photos et cartes (amplitude jusqu'à ±64px).
 */
export const ParallaxBox: React.FC<{
  children: React.ReactNode;
  speed?: number;
  className?: string;
}> = ({ children, speed = 0.18, className }) => {
  const ref = useRef<HTMLDivElement | null>(null);
  const [offset, setOffset] = useState(0);

  useEffect(() => {
    if (prefersReducedMotion()) return;
    let rafId = 0;

    const update = () => {
      rafId = 0;
      if (!ref.current) return;
      const rect = ref.current.getBoundingClientRect();
      const viewportCenter = window.innerHeight / 2;
      const elemCenter = rect.top + rect.height / 2;
      const delta = (elemCenter - viewportCenter) * speed;
      const clamped = Math.max(-64, Math.min(64, delta));
      setOffset(clamped);
    };

    const onScroll = () => {
      if (!rafId) rafId = window.requestAnimationFrame(update);
    };

    update();
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => {
      if (rafId) window.cancelAnimationFrame(rafId);
      window.removeEventListener('scroll', onScroll);
    };
  }, [speed]);

  return (
    <div
      ref={ref}
      className={cn('will-change-transform', className)}
      style={{ transform: `translate3d(0, ${offset.toFixed(1)}px, 0)` }}
    >
      {children}
    </div>
  );
};

/**
 * Effet de redressement 3D + zoom progressif au scroll (style vitrine SaaS).
 */
export const ScrollScaleFrame: React.FC<{
  children: React.ReactNode;
  className?: string;
}> = ({ children, className }) => {
  const ref = useRef<HTMLDivElement | null>(null);
  const [styleState, setStyleState] = useState({ scale: 1, rotateX: 0 });

  useEffect(() => {
    if (prefersReducedMotion()) return;
    let rafId = 0;

    const update = () => {
      rafId = 0;
      if (!ref.current) return;
      const rect = ref.current.getBoundingClientRect();
      const vh = window.innerHeight;
      // 0 quand le haut arrive en bas de l'écran, 1 quand il atteint le tiers supérieur
      const raw = (vh - rect.top) / (vh * 0.72);
      const t = Math.max(0, Math.min(1, raw));
      const scale = 0.93 + t * 0.07; // 0.93 -> 1.00
      const rotateX = (1 - t) * 7; // 7deg -> 0deg
      setStyleState({ scale, rotateX });
    };

    const onScroll = () => {
      if (!rafId) rafId = window.requestAnimationFrame(update);
    };

    update();
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => {
      if (rafId) window.cancelAnimationFrame(rafId);
      window.removeEventListener('scroll', onScroll);
    };
  }, []);

  return (
    <div ref={ref} style={{ perspective: '1200px' }} className={className}>
      <div
        className="will-change-transform transition-transform duration-100 ease-out"
        style={{
          transform: `rotateX(${styleState.rotateX.toFixed(2)}deg) scale(${styleState.scale.toFixed(3)})`,
          transformOrigin: 'center top',
        }}
      >
        {children}
      </div>
    </div>
  );
};
