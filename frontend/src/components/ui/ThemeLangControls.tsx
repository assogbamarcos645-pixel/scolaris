import React from 'react';
import { Sun, Moon, Monitor } from 'lucide-react';
import { useTheme } from '../../context/ThemeContext';
import { useLanguage, LangMode } from '../../context/LanguageContext';
import { cn } from '../../utils/cn';

const LANGS: Array<{ id: LangMode; label: string; title: string }> = [
  { id: 'fr', label: 'FR', title: 'Français' },
  { id: 'en', label: 'EN', title: 'English' },
  { id: 'fon', label: 'FON', title: 'Fongbé' },
  { id: 'yo', label: 'YO', title: 'Yorùbá' },
];

export const ThemeLangControls: React.FC = () => {
  const { mode: themeMode, resolvedTheme, cycleMode: cycleTheme } = useTheme();
  const { mode: langMode, setMode: setLangMode } = useLanguage();

  const themeLabel =
    themeMode === 'auto'
      ? `Thème auto (${resolvedTheme === 'dark' ? 'sombre' : 'clair'})`
      : themeMode === 'dark'
      ? 'Mode sombre'
      : 'Mode clair';

  return (
    <div className="flex items-center gap-1.5" data-no-translate="true">
      {/* Sélecteur direct FR / EN / FON */}
      <div
        role="group"
        aria-label="Choisir la langue"
        className="inline-flex items-center rounded-lg border border-[#e5d8d0] bg-white p-0.5"
      >
        {LANGS.map((l) => (
          <button
            key={l.id}
            type="button"
            onClick={() => setLangMode(l.id)}
            title={l.title}
            className={cn(
              'px-2 py-1 rounded-md text-[11px] font-bold transition-colors',
              langMode === l.id
                ? 'bg-[#2329A8] text-white'
                : 'text-[#5a607a] hover:text-[#181b2e]'
            )}
          >
            {l.label}
          </button>
        ))}
      </div>

      {/* Bouton Dark Mode Auto / Sombre / Clair */}
      <button
        type="button"
        onClick={cycleTheme}
        title={`${themeLabel} (cliquer pour basculer Auto / Sombre / Clair)`}
        aria-label="Changer le thème"
        className="inline-flex items-center justify-center p-1.5 rounded-lg border border-[#e5d8d0] bg-white hover:bg-[#faf6f3] text-[#2329A8] transition-colors"
      >
        {themeMode === 'auto' ? (
          <Monitor className="w-4 h-4 text-[#EE9B29]" />
        ) : themeMode === 'dark' ? (
          <Moon className="w-4 h-4 text-[#355CF5]" />
        ) : (
          <Sun className="w-4 h-4 text-[#FF6624]" />
        )}
      </button>
    </div>
  );
};
