import React from 'react';
import { cn } from '../../utils/cn';

interface PhoneMockupProps {
  children: React.ReactNode;
  time?: string;
  variant?: 'full' | 'peek';
  className?: string;
}

/**
 * Châssis iPhone réaliste (bordure titane/graphite, boutons latéraux, Dynamic Island avec lentille,
 * barre d'état iOS SVG et barre Home) — utilisé sur le Hero, les Espaces et la section Enseignants.
 */
export const PhoneMockup: React.FC<PhoneMockupProps> = ({
  children,
  time = '09:30',
  variant = 'full',
  className,
}) => {
  const isPeek = variant === 'peek';

  return (
    <div
      className={cn(
        'relative select-none',
        isPeek ? 'w-[178px]' : 'w-[248px] sm:w-[258px]',
        className
      )}
    >
      {/* Boutons physiques latéraux (visibles en mode complet) */}
      {!isPeek && (
        <>
          <span
            aria-hidden="true"
            className="absolute -left-[3px] top-[76px] w-[3px] h-6 rounded-l bg-[#2d3247]"
          />
          <span
            aria-hidden="true"
            className="absolute -left-[3px] top-[112px] w-[3px] h-10 rounded-l bg-[#2d3247]"
          />
          <span
            aria-hidden="true"
            className="absolute -left-[3px] top-[160px] w-[3px] h-10 rounded-l bg-[#2d3247]"
          />
          <span
            aria-hidden="true"
            className="absolute -right-[3px] top-[122px] w-[3px] h-14 rounded-r bg-[#2d3247]"
          />
        </>
      )}

      {/* Châssis externe titane foncé + bezel écran noir */}
      <div
        className={cn(
          'p-[3px] bg-gradient-to-b from-[#3c4259] via-[#1c2033] to-[#2c3147] scolaris-elev-mockup',
          isPeek ? 'rounded-t-[30px] pb-0' : 'rounded-[42px]'
        )}
      >
        <div
          className={cn(
            'p-[6px] bg-[#0b0d17]',
            isPeek ? 'rounded-t-[27px] pb-0' : 'rounded-[39px]'
          )}
        >
          {/* Écran LCD/OLED blanc net */}
          <div
            className={cn(
              '!bg-white !text-[#181b2e] overflow-hidden flex flex-col',
              isPeek ? 'rounded-t-[21px]' : 'rounded-[33px]'
            )}
          >
            {/* Barre d'état iOS + Dynamic Island */}
            <div
              className={cn(
                '!bg-white flex items-center justify-between flex-shrink-0',
                isPeek ? 'pt-2 pb-1.5 px-3' : 'pt-2.5 pb-2 px-4'
              )}
            >
              <span
                className={cn(
                  'font-semibold tracking-tight !text-[#111428] tabular-nums',
                  isPeek ? 'text-[8.5px]' : 'text-[10.5px]'
                )}
              >
                {time}
              </span>

              {/* Dynamic Island avec reflet de lentille caméra */}
              <div
                className={cn(
                  'bg-[#0b0d17] rounded-full flex items-center justify-end px-1.5',
                  isPeek ? 'w-12 h-3' : 'w-[74px] h-[18px]'
                )}
              >
                <span
                  className={cn(
                    'rounded-full bg-[#1a2b5c] ring-1 ring-[#355CF5]/40 block',
                    isPeek ? 'w-1.5 h-1.5' : 'w-2 h-2'
                  )}
                />
              </div>

              {/* Signal + 4G + Batterie SVG */}
              <div className="flex items-center gap-1 !text-[#111428]">
                <svg
                  viewBox="0 0 14 10"
                  className={isPeek ? 'w-2.5 h-2' : 'w-3 h-2.5'}
                  aria-hidden="true"
                >
                  <rect x="0" y="7" width="2.2" height="3" rx="0.5" fill="currentColor" />
                  <rect x="3.5" y="5" width="2.2" height="5" rx="0.5" fill="currentColor" />
                  <rect x="7" y="2.5" width="2.2" height="7.5" rx="0.5" fill="currentColor" />
                  <rect x="10.5" y="0" width="2.2" height="10" rx="0.5" fill="currentColor" />
                </svg>
                {!isPeek && (
                  <span className="text-[9px] font-bold tracking-tight">4G</span>
                )}
                <svg
                  viewBox="0 0 22 11"
                  className={isPeek ? 'w-3.5 h-2' : 'w-4.5 h-2.5'}
                  aria-hidden="true"
                >
                  <rect
                    x="0.7"
                    y="0.7"
                    width="17.6"
                    height="9.6"
                    rx="2.3"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="1.2"
                  />
                  <rect x="2.4" y="2.4" width="12.5" height="6.2" rx="1.1" fill="#16a34a" />
                  <rect x="19.3" y="3.5" width="1.8" height="4" rx="0.7" fill="currentColor" />
                </svg>
              </div>
            </div>

            {/* Contenu de l'écran */}
            <div className="flex-1 !bg-white">{children}</div>

            {/* Barre Home iOS en bas */}
            {!isPeek && (
              <div className="py-2 flex justify-center !bg-white">
                <span className="w-24 h-1 rounded-full bg-[#111428]/20 block" />
              </div>
            )}
          </div>
        </div>
      </div>
    </div>
  );
};
