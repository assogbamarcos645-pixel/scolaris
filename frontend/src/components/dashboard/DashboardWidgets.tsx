import React from 'react';
import { Link, useInRouterContext } from 'react-router-dom';
import { ArrowRight, CheckCircle2, AlertTriangle, Info, AlertCircle } from 'lucide-react';
import { cn } from '../../utils/cn';
import { useOptionalTheme } from '../../context/ThemeContext';

/* ============================================================================
   1. EN-TÊTE ÉDITORIAL EXÉCUTIF (HeroBanner)
   Sobre, lisible en clair comme en sombre, avec filet supérieur de marque.
   ============================================================================ */
interface HeroBannerProps {
  badge?: string;
  title: string;
  subtitle?: React.ReactNode;
  meta?: React.ReactNode;
  actions?: React.ReactNode;
  footer?: React.ReactNode;
  className?: string;
}

export const HeroBanner: React.FC<HeroBannerProps> = ({
  badge,
  title,
  subtitle,
  meta,
  actions,
  footer,
  className,
}) => {
  return (
    <section
      className={cn(
        'relative rounded-2xl overflow-hidden bg-white dark:bg-[#121733] border border-[#e5d8d0] dark:border-[#252d5c] transition-colors',
        className
      )}
    >
      {/* Filet supérieur de marque Scolaris */}
      <div className="h-1 w-full bg-gradient-to-r from-[#2329A8] via-[#355CF5] to-[#FF6624]" />

      <div className="p-5 sm:p-6">
        <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <div className="space-y-1.5 max-w-2xl">
            {badge && (
              <div className="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-[#eef2ff] dark:bg-[#1a2147] border border-[#c7d2fe] dark:border-[#2c366e] text-[11px] font-semibold tracking-wide text-[#2329A8] dark:text-[#8aa4ff]">
                <span className="w-1.5 h-1.5 rounded-full bg-[#FF6624]" />
                <span>{badge}</span>
              </div>
            )}
            <h2 className="font-display text-xl sm:text-2xl font-extrabold tracking-tight text-[#181b2e] dark:text-white leading-tight">
              {title}
            </h2>
            {subtitle && (
              <div className="text-xs sm:text-[13px] text-[#5a607a] dark:text-[#9aa3c7] leading-relaxed">
                {subtitle}
              </div>
            )}
            {meta && (
              <div className="text-[11px] text-[#848aa3] dark:text-[#7c85ab] pt-0.5">{meta}</div>
            )}
          </div>

          {actions && (
            <div className="flex flex-wrap items-center gap-2 shrink-0">{actions}</div>
          )}
        </div>

        {footer && (
          <div className="mt-4 pt-4 border-t border-[#f2e7e1] dark:border-[#1e254d]">{footer}</div>
        )}
      </div>
    </section>
  );
};

/* ============================================================================
   2. TUILE KPI BENTO + BANDEAU LATÉRAL MÉTIER (FuturisticKpiTile)
   Chiffres en tabular-nums, bandeau latéral fin par domaine, variation, jauge.
   ============================================================================ */
interface FuturisticKpiTileProps {
  label: string;
  value: React.ReactNode;
  subtext?: React.ReactNode;
  icon: React.ReactNode;
  accent?: 'blue' | 'indigo' | 'orange' | 'gold' | 'emerald';
  progress?: number | null;
  trend?: string | null;
  action?: React.ReactNode;
  featured?: boolean;
}

const ACCENT_MAP = {
  blue: {
    borderLeft: 'border-l-[#355CF5]',
    iconBg: 'bg-[#eef2ff] text-[#355CF5] border-[#c7d2fe] dark:bg-[#1a2456] dark:text-[#8aa4ff] dark:border-[#2c3a7d]',
    progressBar: 'bg-[#355CF5]',
    trendBg: 'bg-[#eef2ff] text-[#2329A8] dark:bg-[#1a2456] dark:text-[#8aa4ff]',
  },
  indigo: {
    borderLeft: 'border-l-[#2329A8]',
    iconBg: 'bg-[#eef2ff] text-[#2329A8] border-[#c7d2fe] dark:bg-[#1a2147] dark:text-[#a5b4fc] dark:border-[#2c366e]',
    progressBar: 'bg-[#2329A8] dark:bg-[#5b7cff]',
    trendBg: 'bg-[#eef2ff] text-[#2329A8] dark:bg-[#1a2147] dark:text-[#a5b4fc]',
  },
  orange: {
    borderLeft: 'border-l-[#FF6624]',
    iconBg: 'bg-[#fff1eb] text-[#FF6624] border-[#FF6624]/30 dark:bg-[#2a1814] dark:text-[#ff9b73] dark:border-[#FF6624]/35',
    progressBar: 'bg-[#FF6624]',
    trendBg: 'bg-[#fff1eb] text-[#d94e12] dark:bg-[#2a1814] dark:text-[#ff9b73]',
  },
  gold: {
    borderLeft: 'border-l-[#EE9B29]',
    iconBg: 'bg-[#fef7ec] text-[#b4690e] border-[#EE9B29]/40 dark:bg-[#2a2112] dark:text-[#EE9B29] dark:border-[#EE9B29]/35',
    progressBar: 'bg-[#EE9B29]',
    trendBg: 'bg-[#fef7ec] text-[#b4690e] dark:bg-[#2a2112] dark:text-[#EE9B29]',
  },
  emerald: {
    borderLeft: 'border-l-[#059669]',
    iconBg: 'bg-[#ecfdf5] text-[#059669] border-[#a7f3d0] dark:bg-[#0f2922] dark:text-[#34d399] dark:border-[#059669]/35',
    progressBar: 'bg-[#059669]',
    trendBg: 'bg-[#ecfdf5] text-[#047857] dark:bg-[#0f2922] dark:text-[#34d399]',
  },
};

export const FuturisticKpiTile: React.FC<FuturisticKpiTileProps> = ({
  label,
  value,
  subtext,
  icon,
  accent = 'blue',
  progress = null,
  trend = null,
  action,
  featured = false,
}) => {
  const palette = ACCENT_MAP[accent];
  const clamped =
    progress !== null && Number.isFinite(progress)
      ? Math.max(0, Math.min(100, progress))
      : null;

  return (
    <div
      className={cn(
        'relative rounded-2xl border border-[#e5d8d0] dark:border-[#252d5c] border-l-[3px] transition-colors',
        palette.borderLeft,
        featured
          ? 'bg-[#f4f6ff] dark:bg-[#171e45]'
          : 'bg-white dark:bg-[#121733] hover:border-[#355CF5]/50 dark:hover:border-[#355CF5]/60'
      )}
    >
      <div className="p-4 sm:p-5 space-y-3">
        <div className="flex items-start justify-between gap-3">
          <div className="min-w-0">
            <div className="flex items-center gap-2 flex-wrap">
              <p className="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#5a607a] dark:text-[#9aa3c7] truncate">
                {label}
              </p>
              {trend && (
                <span className={cn('text-[10px] font-bold px-1.5 py-0.5 rounded', palette.trendBg)}>
                  {trend}
                </span>
              )}
            </div>
            <div className="font-display text-2xl sm:text-[26px] font-extrabold tracking-tight text-[#181b2e] dark:text-white mt-1.5 leading-none tabular-nums">
              {value}
            </div>
          </div>
          <div
            className={cn(
              'w-10 h-10 rounded-xl border flex items-center justify-center shrink-0',
              palette.iconBg
            )}
          >
            {icon}
          </div>
        </div>

        {clamped !== null && (
          <div className="w-full h-1.5 rounded-full bg-[#F2E7E1] dark:bg-[#1e254d] overflow-hidden">
            <div
              className={cn('h-full rounded-full transition-all duration-500', palette.progressBar)}
              style={{ width: `${clamped}%` }}
            />
          </div>
        )}

        {(subtext || action) && (
          <div className="flex items-center justify-between gap-2 text-[11px] text-[#5a607a] dark:text-[#9aa3c7] pt-2 border-t border-[#f2e7e1] dark:border-[#1e254d]">
            <div className="truncate">{subtext}</div>
            {action && <div className="shrink-0">{action}</div>}
          </div>
        )}
      </div>
    </div>
  );
};

/* ============================================================================
   3. BANDEAU « À TRAITER AUJOURD'HUI » (PriorityActionBar)
   Cockpit opérationnel : signale les priorités et ouvre le bon écran en 1 clic.
   ============================================================================ */
export interface PriorityActionItem {
  id: string;
  label: string;
  detail?: string;
  count?: number | string;
  tone: 'danger' | 'warning' | 'info' | 'success';
  to?: string;
  onClick?: () => void;
}

const TONE_MAP = {
  danger: {
    wrap: 'bg-[#fff1eb] dark:bg-[#2a1814] border-[#FF6624]/35 hover:border-[#FF6624]',
    icon: <AlertCircle className="w-4 h-4 text-[#FF6624] shrink-0" />,
    badge: 'bg-[#FF6624] text-white',
    text: 'text-[#8c2d08] dark:text-[#ffb494]',
  },
  warning: {
    wrap: 'bg-[#fef7ec] dark:bg-[#2a2112] border-[#EE9B29]/45 hover:border-[#EE9B29]',
    icon: <AlertTriangle className="w-4 h-4 text-[#b4690e] dark:text-[#EE9B29] shrink-0" />,
    badge: 'bg-[#EE9B29] text-[#181b2e]',
    text: 'text-[#7c4808] dark:text-[#f8cf86]',
  },
  info: {
    wrap: 'bg-[#eef2ff] dark:bg-[#1a2147] border-[#c7d2fe] dark:border-[#2c366e] hover:border-[#355CF5]',
    icon: <Info className="w-4 h-4 text-[#355CF5] dark:text-[#8aa4ff] shrink-0" />,
    badge: 'bg-[#355CF5] text-white',
    text: 'text-[#2329A8] dark:text-[#c7d0f0]',
  },
  success: {
    wrap: 'bg-[#ecfdf5] dark:bg-[#0f2922] border-[#a7f3d0] dark:border-[#059669]/40 hover:border-[#059669]',
    icon: <CheckCircle2 className="w-4 h-4 text-[#059669] dark:text-[#34d399] shrink-0" />,
    badge: 'bg-[#059669] text-white',
    text: 'text-[#065f46] dark:text-[#6ee7b7]',
  },
};

export const PriorityActionBar: React.FC<{
  title?: string;
  items: PriorityActionItem[];
}> = ({ title = "À traiter aujourd'hui", items }) => {
  const inRouter = useInRouterContext();

  if (items.length === 0) {
    return (
      <div className="rounded-xl bg-[#ecfdf5] dark:bg-[#0f2922] border border-[#a7f3d0] dark:border-[#059669]/40 px-4 py-2.5 flex items-center gap-2.5 text-xs font-medium text-[#065f46] dark:text-[#6ee7b7]">
        <CheckCircle2 className="w-4 h-4 text-[#059669] dark:text-[#34d399] shrink-0" />
        <span>Aucune alerte prioritaire en attente — tout est à jour aujourd&apos;hui.</span>
      </div>
    );
  }

  return (
    <section aria-label={title} className="space-y-2">
      <div className="flex items-center justify-between">
        <p className="text-[11px] font-bold uppercase tracking-[0.12em] text-[#5a607a] dark:text-[#9aa3c7]">
          {title}
        </p>
      </div>
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
        {items.map((item) => {
          const style = TONE_MAP[item.tone];
          const inner = (
            <div
              className={cn(
                'flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl border transition-colors',
                style.wrap
              )}
            >
              <div className="flex items-center gap-2.5 min-w-0">
                {style.icon}
                <div className="min-w-0">
                  <p className={cn('text-xs font-semibold truncate', style.text)}>{item.label}</p>
                  {item.detail && (
                    <p className="text-[11px] text-[#5a607a] dark:text-[#9aa3c7] truncate">
                      {item.detail}
                    </p>
                  )}
                </div>
              </div>
              <div className="flex items-center gap-2 shrink-0">
                {item.count !== undefined && (
                  <span
                    className={cn(
                      'px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums',
                      style.badge
                    )}
                  >
                    {item.count}
                  </span>
                )}
                {(item.to || item.onClick) && (
                  <ArrowRight className="w-3.5 h-3.5 text-[#5a607a] dark:text-[#9aa3c7]" />
                )}
              </div>
            </div>
          );

          if (item.to) {
            return inRouter ? (
              <Link key={item.id} to={item.to} className="block">
                {inner}
              </Link>
            ) : (
              <a key={item.id} href={item.to} className="block">
                {inner}
              </a>
            );
          }
          if (item.onClick) {
            return (
              <button key={item.id} type="button" onClick={item.onClick} className="block w-full text-left">
                {inner}
              </button>
            );
          }
          return <div key={item.id}>{inner}</div>;
        })}
      </div>
    </section>
  );
};

/* ============================================================================
   4. SQUELETTE DE CHARGEMENT (DashboardSkeleton)
   Affichage instantané structuré pendant le chargement des données.
   ============================================================================ */
export const DashboardSkeleton: React.FC<{ label?: string }> = ({
  label = 'Chargement du tableau de bord...',
}) => {
  return (
    <div className="space-y-6 animate-pulse" role="status" aria-label={label}>
      <span className="sr-only">{label}</span>
      <div className="h-28 rounded-2xl bg-white dark:bg-[#121733] border border-[#e5d8d0] dark:border-[#252d5c]" />
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {[1, 2, 3, 4].map((i) => (
          <div
            key={i}
            className="h-32 rounded-2xl bg-white dark:bg-[#121733] border border-[#e5d8d0] dark:border-[#252d5c]"
          />
        ))}
      </div>
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div className="lg:col-span-8 h-72 rounded-2xl bg-white dark:bg-[#121733] border border-[#e5d8d0] dark:border-[#252d5c]" />
        <div className="lg:col-span-4 h-72 rounded-2xl bg-white dark:bg-[#121733] border border-[#e5d8d0] dark:border-[#252d5c]" />
      </div>
    </div>
  );
};

/* ============================================================================
   5. JAUGE RADIALE (RadialGauge) — compatible mode clair / sombre
   ============================================================================ */
interface RadialGaugeProps {
  percentage: number;
  size?: number;
  strokeWidth?: number;
  color?: string;
  label?: string;
  valueText?: string;
}

export const RadialGauge: React.FC<RadialGaugeProps> = ({
  percentage,
  size = 84,
  strokeWidth = 7,
  color = '#355CF5',
  label,
  valueText,
}) => {
  const { resolvedTheme } = useOptionalTheme();
  const clamped = Math.max(0, Math.min(100, Number.isFinite(percentage) ? percentage : 0));
  const radius = (size - strokeWidth) / 2;
  const circumference = 2 * Math.PI * radius;
  const offset = circumference - (clamped / 100) * circumference;

  return (
    <div className="inline-flex flex-col items-center">
      <div className="relative" style={{ width: size, height: size }}>
        <svg width={size} height={size} className="-rotate-90">
          <circle
            cx={size / 2}
            cy={size / 2}
            r={radius}
            fill="none"
            stroke={resolvedTheme === 'dark' ? '#1e254d' : '#F2E7E1'}
            strokeWidth={strokeWidth}
          />
          <circle
            cx={size / 2}
            cy={size / 2}
            r={radius}
            fill="none"
            stroke={color}
            strokeWidth={strokeWidth}
            strokeDasharray={circumference}
            strokeDashoffset={offset}
            strokeLinecap="round"
            style={{ transition: 'stroke-dashoffset 500ms ease' }}
          />
        </svg>
        <div className="absolute inset-0 flex items-center justify-center">
          <span className="font-display text-sm font-extrabold text-[#2329A8] dark:text-white tabular-nums">
            {valueText ?? `${Math.round(clamped)}%`}
          </span>
        </div>
      </div>
      {label && (
        <span className="text-[11px] font-medium text-[#5a607a] dark:text-[#9aa3c7] mt-1.5">
          {label}
        </span>
      )}
    </div>
  );
};

/* ============================================================================
   6. HELPER THÈME GRAPHIQUES RECHARTS (useChartTheme)
   ============================================================================ */
export const useChartTheme = () => {
  const { resolvedTheme } = useOptionalTheme();
  const isDark = resolvedTheme === 'dark';

  return {
    isDark,
    gridStroke: isDark ? '#252d5c' : '#ece3dd',
    axisTick: isDark ? '#9aa3c7' : '#5a607a',
    tooltipStyle: {
      backgroundColor: isDark ? '#121733' : '#ffffff',
      borderColor: isDark ? '#2c366e' : '#e5d8d0',
      borderRadius: '10px',
      color: isDark ? '#eef1fb' : '#181b2e',
      fontSize: '12px',
    },
  };
};
