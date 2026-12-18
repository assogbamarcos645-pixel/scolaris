import React from 'react';
import { cn } from '../../utils/cn';

interface PhoneMockupProps {
  children: React.ReactNode;
  time?: string;
  variant?: 'full' | 'peek';
  className?: string;
}

/**
 * Châssis iPhone 15/16 Pro photoréaliste (titane brossé, reflets spéculaires,
 * boutons latéraux métalliques, Dynamic Island avec optique saphir, barre d'état iOS
 * et indicateur Home).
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
        isPeek ? 'w-[186px]' : 'w-[258px] sm:w-[266px]',
        className
      )}
    >
      {/* Boutons latéraux métalliques réalistes (Action, Volume +/-, Power) */}
      {!isPeek && (
        <>
          <span
            aria-hidden="true"
            className="absolute -left-[3px] top-[86px] w-[3px] h-[22px] rounded-l-[2px] bg-gradient-to-b from-[#606780] via-[#2b3042] to-[#4b5168]"
          />
          <span
            aria-hidden="true"
            className="absolute -left-[3px] top-[124px] w-[3px] h-[42px] rounded-l-[2px] bg-gradient-to-b from-[#606780] via-[#2b3042] to-[#4b5168]"
          />
          <span
            aria-hidden="true"
            className="absolute -left-[3px] top-[176px] w-[3px] h-[42px] rounded-l-[2px] bg-gradient-to-b from-[#606780] via-[#2b3042] to-[#4b5168]"
          />
          <span
            aria-hidden="true"
            className="absolute -right-[3px] top-[138px] w-[3px] h-[62px] rounded-r-[2px] bg-gradient-to-b from-[#606780] via-[#2b3042] to-[#4b5168]"
          />
        </>
      )}

      {/* Châssis titane brossé avec reflets spéculaires */}
      <div
        className={cn(
          'scolaris-iphone-chassis p-[3.5px]',
          isPeek ? 'rounded-t-[34px] pb-0' : 'rounded-[48px]'
        )}
      >
        {/* Bezel OLED noir profond uniforme */}
        <div
          className={cn(
            'scolaris-iphone-bezel p-[7px] relative',
            isPeek ? 'rounded-t-[30.5px] pb-0' : 'rounded-[44.5px]'
          )}
        >
          {/* Micro haut-parleur discret sur la bordure supérieure */}
          <span
            aria-hidden="true"
            className="absolute top-[2.5px] left-1/2 -translate-x-1/2 w-10 h-[2px] rounded-full bg-white/15"
          />

          {/* Écran OLED blanc pur */}
          <div
            className={cn(
              'relative scolaris-iphone-screen !bg-white !text-[#181b2e] overflow-hidden flex flex-col',
              isPeek ? 'rounded-t-[24px]' : 'rounded-[38px] min-h-[492px]'
            )}
          >
            {/* Léger reflet verre en diagonale sur le haut de l'écran */}
            <div
              aria-hidden="true"
              className="pointer-events-none absolute inset-x-0 top-0 h-20 bg-gradient-to-br from-white/30 via-transparent to-transparent z-20"
            />

            {/* Barre d'état iOS authentique + Dynamic Island */}
            <div
              data-no-translate="true"
              className={cn(
                '!bg-white flex items-center justify-between flex-shrink-0 relative z-10',
                isPeek ? 'pt-2 pb-1.5 px-3.5' : 'pt-3 pb-2 px-5'
              )}
            >
              <span
                className={cn(
                  'font-semibold tracking-tight !text-[#0f1222] tabular-nums',
                  isPeek ? 'text-[9px]' : 'text-[11px]'
                )}
              >
                {time}
              </span>

              {/* Dynamic Island + lentille caméra saphir */}
              <div
                className={cn(
                  'bg-[#06070b] rounded-full flex items-center justify-end',
                  isPeek ? 'w-[54px] h-[15px] pr-1.5' : 'w-[80px] h-[22px] pr-2'
                )}
              >
                <span
                  className={cn(
                    'rounded-full block',
                    isPeek ? 'w-2 h-2' : 'w-2.5 h-2.5'
                  )}
                  style={{
                    background:
                      'radial-gradient(circle at 35% 35%, #60a5fa 0%, #1e3a8a 45%, #090d1f 100%)',
                  }}
                />
              </div>

              {/* Réseau + Wi-Fi + Batterie iOS */}
              <div className="flex items-center gap-1 !text-[#0f1222]">
                <svg
                  viewBox="0 0 15 10"
                  className={isPeek ? 'w-2.5 h-2' : 'w-3.5 h-2.5'}
                  aria-hidden="true"
                >
                  <rect x="0" y="6.8" width="2.3" height="3.2" rx="0.7" fill="currentColor" />
                  <rect x="3.8" y="4.8" width="2.3" height="5.2" rx="0.7" fill="currentColor" />
                  <rect x="7.6" y="2.4" width="2.3" height="7.6" rx="0.7" fill="currentColor" />
                  <rect x="11.4" y="0" width="2.3" height="10" rx="0.7" fill="currentColor" />
                </svg>
                {!isPeek && (
                  <svg viewBox="0 0 14 10" className="w-3 h-2.5" aria-hidden="true">
                    <path
                      d="M7 8.4a1.1 1.1 0 1 0 0 2.2 1.1 1.1 0 0 0 0-2.2Zm-3-2.1a4.4 4.4 0 0 1 6 0l1-1a5.8 5.8 0 0 0-8 0l1 1Zm-2.3-2.3a7.6 7.6 0 0 1 10.6 0l1-1a9 9 0 0 0-12.6 0l1 1Z"
                      fill="currentColor"
                    />
                  </svg>
                )}
                <svg
                  viewBox="0 0 24 12"
                  className={isPeek ? 'w-4 h-2' : 'w-5 h-2.5'}
                  aria-hidden="true"
                >
                  <rect
                    x="0.8"
                    y="0.8"
                    width="19.4"
                    height="10.4"
                    rx="2.8"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="1.2"
                    opacity="0.45"
                  />
                  <rect x="2.5" y="2.5" width="14" height="7" rx="1.4" fill="#16a34a" />
                  <path d="M21.4 4.2v3.6a1.4 1.4 0 0 0 0-3.6Z" fill="currentColor" opacity="0.5" />
                </svg>
              </div>
            </div>

            {/* Contenu de l'application mobile */}
            <div className="flex-1 !bg-white flex flex-col">{children}</div>

            {/* Indicateur Home iOS en bas */}
            {!isPeek && (
              <div className="pt-2.5 pb-2 flex justify-center !bg-white flex-shrink-0">
                <span className="w-[104px] h-[4px] rounded-full bg-[#0f1222]/85 block" />
              </div>
            )}
          </div>
        </div>
      </div>
    </div>
  );
};
