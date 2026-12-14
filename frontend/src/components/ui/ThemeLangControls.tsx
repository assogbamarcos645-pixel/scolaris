import React from 'react';
import { Sun, Moon, Monitor, Globe } from 'lucide-react';
import { useTheme } from '../../context/ThemeContext';
import { useLanguage } from '../../context/LanguageContext';

export const ThemeLangControls: React.FC = () => {
  const { mode: themeMode, resolvedTheme, cycleMode: cycleTheme } = useTheme();
  const { mode: langMode, resolvedLang, cycleMode: cycleLang } = useLanguage();

  const themeLabel =
    themeMode === 'auto'
      ? `Thème auto (${resolvedTheme === 'dark' ? 'sombre' : 'clair'})`
      : themeMode === 'dark'
      ? 'Mode sombre'
      : 'Mode clair';

  const langBadge =
    langMode === 'auto' ? `AUTO·${resolvedLang.toUpperCase()}` : langMode.toUpperCase();

  return (
    <div className="flex items-center gap-1.5" data-no-translate="true">
      <button
        type="button"
        onClick={cycleLang}
        title={`Langue : ${langBadge} (cliquer pour basculer Auto / FR / EN / FON)`}
        aria-label="Changer la langue"
        className="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-[#e5d8d0] bg-white hover:bg-[#faf6f3] text-[11px] font-bold text-[#2329A8] transition-colors"
      >
        <Globe className="w-3.5 h-3.5 text-[#355CF5]" />
        <span>{langBadge}</span>
      </button>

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
