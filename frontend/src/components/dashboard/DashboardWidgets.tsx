import React from 'react';
import { cn } from '../../utils/cn';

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
        'scolaris-brand-panel rounded-2xl p-6 sm:p-7 text-white border border-[#2329A8]',
        className
      )}
    >
      <div className="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
        <div className="space-y-2 max-w-2xl">
          {badge && (
            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-[11px] font-semibold tracking-wide text-white/95">
              <span className="w-2 h-2 rounded-full bg-[#FF6624] animate-pulse" />
              <span>{badge}</span>
            </div>
          )}
          <h2 className="font-display text-2xl sm:text-[26px] font-extrabold tracking-tight text-white leading-tight">
            {title}
          </h2>
          {subtitle && (
            <div className="text-xs sm:text-[13px] text-white/80 leading-relaxed">{subtitle}</div>
          )}
          {meta && <div className="text-[11px] text-[#F2E7E1]/85 pt-0.5">{meta}</div>}
        </div>
        {actions && (
          <div className="flex flex-wrap items-center gap-2.5 shrink-0">{actions}</div>
        )}
      </div>
      {footer && (
        <div className="relative z-10 mt-5 pt-4 border-t border-white/15">{footer}</div>
      )}
    </section>
  );
};

interface FuturisticKpiTileProps {
  label: string;
  value: React.ReactNode;
  subtext?: React.ReactNode;
  icon: React.ReactNode;
  accent?: 'blue' | 'indigo' | 'orange' | 'gold' | 'emerald';
  progress?: number | null;
  action?: React.ReactNode;
}

const ACCENT_MAP = {
  blue: {
    bar: 'bg-[#355CF5]',
    iconBg: 'bg-[#eef2ff] text-[#355CF5] border-[#c7d2fe]',
    progressBar: 'bg-[#355CF5]',
  },
  indigo: {
    bar: 'bg-[#2329A8]',
    iconBg: 'bg-[#eef2ff] text-[#2329A8] border-[#c7d2fe]',
    progressBar: 'bg-[#2329A8]',
  },
  orange: {
    bar: 'bg-[#FF6624]',
    iconBg: 'bg-[#fff1eb] text-[#FF6624] border-[#FF6624]/30',
    progressBar: 'bg-[#FF6624]',
  },
  gold: {
    bar: 'bg-[#EE9B29]',
    iconBg: 'bg-[#fff6e5] text-[#c77908] border-[#EE9B29]/40',
    progressBar: 'bg-[#EE9B29]',
  },
  emerald: {
    bar: 'bg-[#0f8a5f]',
    iconBg: 'bg-[#e8f6ef] text-[#0f8a5f] border-[#bfe3d2]',
    progressBar: 'bg-[#0f8a5f]',
  },
};

export const FuturisticKpiTile: React.FC<FuturisticKpiTileProps> = ({
  label,
  value,
  subtext,
  icon,
  accent = 'blue',
  progress,
  action,
}) => {
  const palette = ACCENT_MAP[accent];
  const clamped = progress !== undefined && progress !== null ? Math.max(0, Math.min(100, progress)) : null;

  return (
    <div className="group relative bg-white border border-[#e5d8d0] hover:border-[#355CF5]/50 rounded-2xl overflow-hidden transition-colors duration-150 flex flex-col justify-between">
      <div className={cn('h-1 w-full', palette.bar)} />
      <div className="p-5 flex-1 flex flex-col justify-between gap-3">
        <div className="flex items-start justify-between gap-3">
          <div className="min-w-0">
            <p className="text-[11px] font-semibold uppercase tracking-wider text-[#5a607a]">
              {label}
            </p>
            <div className="font-display text-2xl font-extrabold text-[#181b2e] mt-1 tracking-tight">
              {value}
            </div>
          </div>
          <div
            className={cn(
              'w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 transition-transform duration-150 group-hover:scale-105',
              palette.iconBg
            )}
          >
            {icon}
          </div>
        </div>

        {clamped !== null && (
          <div className="w-full h-1.5 rounded-full bg-[#F2E7E1] overflow-hidden">
            <div
              className={cn('h-full rounded-full transition-all duration-500', palette.progressBar)}
              style={{ width: `${clamped}%` }}
            />
          </div>
        )}

        {(subtext || action) && (
          <div className="flex items-center justify-between gap-2 text-[11px] text-[#5a607a] pt-1 border-t border-[#F2E7E1]">
            <div className="truncate">{subtext}</div>
            {action && <div className="shrink-0">{action}</div>}
          </div>
        )}
      </div>
    </div>
  );
};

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
            stroke="#F2E7E1"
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
          <span className="font-display text-sm font-extrabold text-[#2329A8]">
            {valueText ?? `${Math.round(clamped)}%`}
          </span>
        </div>
      </div>
      {label && <span className="text-[11px] font-medium text-[#5a607a] mt-1.5">{label}</span>}
    </div>
  );
};
