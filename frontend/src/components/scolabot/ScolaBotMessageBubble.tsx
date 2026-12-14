import React, { useState } from 'react';
import { Bot, User as UserIcon, ShieldAlert, Database, Copy, Check } from 'lucide-react';
import { ScolaBotMessage } from '../../services/scolabotService';
import { cn } from '../../utils/cn';

interface Props {
  message: ScolaBotMessage;
  onSelectSuggestion?: (prompt: string) => void;
  compact?: boolean;
}

export const ScolaBotMessageBubble: React.FC<Props> = ({
  message,
  onSelectSuggestion,
  compact = false,
}) => {
  const [copied, setCopied] = useState(false);
  const isUser = message.auteur === 'user';
  const donnees = message.donnees ?? null;
  const isRefused = Boolean(donnees?.acces_refuse || message.intention === 'acces_refuse');

  const handleCopy = () => {
    if (navigator.clipboard) {
      navigator.clipboard.writeText(message.contenu);
      setCopied(true);
      setTimeout(() => setCopied(false), 1800);
    }
  };

  if (isUser) {
    return (
      <div className="flex items-start justify-end gap-2.5">
        <div className="max-w-[82%] rounded-2xl rounded-tr-sm bg-gradient-to-br from-[#2329A8] to-[#355CF5] text-white px-4 py-3 shadow-sm">
          <p className="text-sm whitespace-pre-wrap leading-relaxed">{message.contenu}</p>
        </div>
        <div className="w-8 h-8 rounded-full bg-[#F2E7E1] border border-[#e5d4cb] text-[#2329A8] flex items-center justify-center flex-shrink-0">
          <UserIcon className="w-4 h-4" />
        </div>
      </div>
    );
  }

  return (
    <div className="flex items-start gap-2.5">
      <div
        className={cn(
          'w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0 shadow-sm',
          isRefused
            ? 'bg-[#fff1eb] text-[#FF6624] border border-[#ffd4c2]'
            : 'bg-gradient-to-br from-[#2329A8] to-[#355CF5] text-white'
        )}
      >
        {isRefused ? <ShieldAlert className="w-4 h-4" /> : <Bot className="w-4 h-4" />}
      </div>

      <div className="flex-1 min-w-0 max-w-[90%] space-y-2.5">
        <div
          className={cn(
            'rounded-2xl rounded-tl-sm px-4 py-3.5 border shadow-xs',
            isRefused
              ? 'bg-[#fff6f2] border-[#ffd4c2] text-[#7c2d12]'
              : 'bg-white border-[#e5d8d0] text-[#181b2e]'
          )}
        >
          {/* En-tête source vérifiée */}
          <div className="flex items-center justify-between gap-2 mb-2">
            <span
              className={cn(
                'inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide',
                isRefused ? 'text-[#FF6624]' : 'text-[#355CF5]'
              )}
            >
              {isRefused ? <ShieldAlert className="w-3.5 h-3.5" /> : <Database className="w-3.5 h-3.5" />}
              {donnees?.source || 'ScolaBot'}
            </span>
            <button
              type="button"
              onClick={handleCopy}
              title="Copier la réponse"
              className="text-[#848aa3] hover:text-[#2329A8] p-1 rounded transition-colors"
            >
              {copied ? <Check className="w-3.5 h-3.5 text-emerald-600" /> : <Copy className="w-3.5 h-3.5" />}
            </button>
          </div>

          {/* Contenu principal */}
          <p className="text-sm whitespace-pre-wrap leading-relaxed">{message.contenu}</p>

          {/* Cartes KPI intégrées */}
          {donnees?.kpis && donnees.kpis.length > 0 && (
            <div
              className={cn(
                'grid gap-2 mt-3',
                compact ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-1 sm:grid-cols-3'
              )}
            >
              {donnees.kpis.map((kpi, idx) => (
                <div
                  key={idx}
                  className={cn(
                    'rounded-xl px-3 py-2 border',
                    kpi.tonalite === 'alerte'
                      ? 'bg-[#fff5f0] border-[#ffd4c2]'
                      : kpi.tonalite === 'succes'
                      ? 'bg-emerald-50/70 border-emerald-200'
                      : 'bg-[#f4f6ff] border-[#dbe3ff]'
                  )}
                >
                  <p className="text-[11px] font-medium text-[#5a607a] truncate">{kpi.label}</p>
                  <p
                    className={cn(
                      'text-sm font-bold mt-0.5 truncate',
                      kpi.tonalite === 'alerte'
                        ? 'text-[#FF6624]'
                        : kpi.tonalite === 'succes'
                        ? 'text-emerald-700'
                        : 'text-[#2329A8]'
                    )}
                  >
                    {kpi.valeur}
                  </p>
                </div>
              ))}
            </div>
          )}

          {/* Tableau de données structuré */}
          {donnees?.tableau && donnees.tableau.lignes.length > 0 && (
            <div className="mt-3 overflow-x-auto rounded-xl border border-[#e5d8d0]">
              <table className="min-w-full text-left text-xs">
                <thead className="bg-[#F2E7E1]/70 text-[#2329A8] font-semibold">
                  <tr>
                    {donnees.tableau.colonnes.map((col, idx) => (
                      <th key={idx} className="px-3 py-2 whitespace-nowrap">
                        {col}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody className="divide-y divide-[#F2E7E1] bg-white">
                  {donnees.tableau.lignes.map((ligne, rIdx) => (
                    <tr key={rIdx} className="hover:bg-[#faf6f3]">
                      {ligne.map((cell, cIdx) => (
                        <td key={cIdx} className="px-3 py-2 text-[#181b2e] whitespace-nowrap">
                          {cell}
                        </td>
                      ))}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>

        {/* Suggestions de suivi */}
        {onSelectSuggestion && donnees?.suggestions_suivi && donnees.suggestions_suivi.length > 0 && (
          <div className="flex flex-wrap gap-1.5">
            {donnees.suggestions_suivi.slice(0, 3).map((prompt, idx) => (
              <button
                key={idx}
                type="button"
                onClick={() => onSelectSuggestion(prompt)}
                className="text-xs px-3 py-1.5 rounded-full bg-white border border-[#dbe3ff] text-[#2329A8] hover:bg-[#eef2ff] hover:border-[#355CF5] transition-colors"
              >
                {prompt}
              </button>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};
