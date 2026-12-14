import React, { useState, useRef, useEffect } from 'react';
import { useLocation, useNavigate } from 'react-router-dom';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { Bot, X, Send, Maximize2, Sparkles, Loader2, ShieldCheck } from 'lucide-react';
import { scolabotService, ScolaBotMessage } from '../../services/scolabotService';
import { ScolaBotMessageBubble } from './ScolaBotMessageBubble';

interface Props {
  fullPagePath: string;
}

export const ScolaBotDrawer: React.FC<Props> = ({ fullPagePath }) => {
  const location = useLocation();
  const navigate = useNavigate();
  const queryClient = useQueryClient();

  const [open, setOpen] = useState(false);
  const [conversationId, setConversationId] = useState<number | null>(null);
  const [messages, setMessages] = useState<ScolaBotMessage[]>([]);
  const [input, setInput] = useState('');
  const bottomRef = useRef<HTMLDivElement | null>(null);

  const isOnFullPage = location.pathname === fullPagePath;

  const { data: config } = useQuery({
    queryKey: ['scolabot', 'suggestions'],
    queryFn: () => scolabotService.getSuggestions(),
    enabled: open,
  });

  const sendMutation = useMutation({
    mutationFn: (text: string) => scolabotService.sendMessage(text, conversationId),
    onSuccess: (res) => {
      setConversationId(res.conversation.id);
      setMessages((prev) => [
        ...prev.filter((m) => m.id > 0),
        res.message_utilisateur,
        res.message_assistant,
      ]);
      queryClient.invalidateQueries({ queryKey: ['scolabot', 'conversations'] });
    },
    onError: () => {
      setMessages((prev) => prev.filter((m) => m.id > 0));
    },
  });

  useEffect(() => {
    bottomRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages, sendMutation.isPending]);

  if (isOnFullPage) return null;

  const handleSend = (textOverride?: string) => {
    const text = (textOverride ?? input).trim();
    if (!text || sendMutation.isPending) return;
    if (!textOverride) setInput('');
    setMessages((prev) => [...prev, { id: -Date.now(), auteur: 'user', contenu: text }]);
    sendMutation.mutate(text);
  };

  return (
    <>
      {/* Bouton flottant ScolaBot */}
      {!open && (
        <button
          type="button"
          onClick={() => setOpen(true)}
          aria-label="Ouvrir ScolaBot"
          className="fixed bottom-5 right-5 z-40 inline-flex items-center gap-2.5 px-4 py-3 rounded-full bg-gradient-to-r from-[#2329A8] to-[#355CF5] hover:from-[#1b2085] hover:to-[#294ee0] text-white shadow-lg shadow-[#2329A8]/30 transition-all hover:scale-[1.03]"
        >
          <span className="w-7 h-7 rounded-full bg-[#FF6624] flex items-center justify-center">
            <Bot className="w-4 h-4 text-white" />
          </span>
          <span className="font-display text-sm font-bold tracking-tight">ScolaBot</span>
        </button>
      )}

      {/* Panneau latéral rapide */}
      {open && (
        <div className="fixed bottom-4 right-4 z-50 w-[calc(100vw-2rem)] sm:w-[420px] h-[560px] max-h-[82vh] bg-white rounded-2xl border border-[#d6c8bf] shadow-2xl flex flex-col overflow-hidden">
          {/* Header */}
          <div className="px-4 py-3 bg-gradient-to-r from-[#2329A8] to-[#355CF5] text-white flex items-center justify-between gap-2">
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-8 h-8 rounded-xl bg-white/15 flex items-center justify-center">
                <Sparkles className="w-4 h-4 text-[#EE9B29]" />
              </div>
              <div className="min-w-0">
                <p className="font-display text-sm font-bold leading-tight">ScolaBot</p>
                <p className="text-[10px] text-white/80 truncate">Assistant Scolaris connecté</p>
              </div>
            </div>
            <div className="flex items-center gap-1">
              <button
                type="button"
                onClick={() => {
                  setOpen(false);
                  navigate(fullPagePath);
                }}
                title="Ouvrir en plein écran"
                className="p-1.5 rounded-lg hover:bg-white/15 transition-colors"
              >
                <Maximize2 className="w-4 h-4" />
              </button>
              <button
                type="button"
                onClick={() => setOpen(false)}
                title="Fermer"
                className="p-1.5 rounded-lg hover:bg-white/15 transition-colors"
              >
                <X className="w-4 h-4" />
              </button>
            </div>
          </div>

          {/* Messages */}
          <div className="flex-1 overflow-y-auto p-3.5 space-y-3.5 bg-[#faf6f3]/60">
            {messages.length === 0 ? (
              <div className="space-y-3 py-3">
                <div className="p-3.5 rounded-xl bg-white border border-[#e5d8d0]">
                  <p className="font-display text-sm font-bold text-[#2329A8]">
                    {config?.salutation || 'Bonjour'}
                  </p>
                  <p className="text-xs text-[#5a607a] mt-1">
                    Je suis votre assistant scolaire. Que souhaitez-vous savoir ?
                  </p>
                </div>
                <div className="space-y-1.5">
                  {(config?.suggestions ?? []).slice(0, 4).map((s, idx) => (
                    <button
                      key={idx}
                      type="button"
                      onClick={() => handleSend(s.prompt)}
                      className="w-full text-left px-3 py-2 rounded-xl bg-white border border-[#e5d8d0] hover:border-[#355CF5] hover:bg-[#eef2ff]/50 transition-colors"
                    >
                      <p className="text-xs font-semibold text-[#2329A8]">{s.label}</p>
                      <p className="text-[11px] text-[#5a607a] truncate">{s.prompt}</p>
                    </button>
                  ))}
                </div>
              </div>
            ) : (
              <>
                {messages.map((m) => (
                  <ScolaBotMessageBubble
                    key={m.id}
                    message={m}
                    compact
                    onSelectSuggestion={(p) => handleSend(p)}
                  />
                ))}
                {sendMutation.isPending && (
                  <div className="flex items-center gap-2 text-xs text-[#5a607a]">
                    <Loader2 className="w-3.5 h-3.5 animate-spin text-[#355CF5]" />
                    <span>ScolaBot réfléchit...</span>
                  </div>
                )}
                <div ref={bottomRef} />
              </>
            )}
          </div>

          {/* Barre de sécurité + input */}
          <div className="px-3 py-1.5 bg-[#faf6f3] border-t border-[#F2E7E1] flex items-center gap-1.5 text-[10px] text-[#5a607a]">
            <ShieldCheck className="w-3.5 h-3.5 text-emerald-600" />
            <span>Données strictement limitées à vos permissions.</span>
          </div>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              handleSend();
            }}
            className="p-2.5 border-t border-[#e5d8d0] bg-white flex items-center gap-2"
          >
            <input
              type="text"
              value={input}
              onChange={(e) => setInput(e.target.value)}
              placeholder="Votre question..."
              className="flex-1 rounded-xl border border-[#d6c8bf] bg-[#faf6f3]/60 px-3 py-2 text-xs text-[#181b2e] focus:outline-none focus:border-[#355CF5] focus:bg-white"
            />
            <button
              type="submit"
              disabled={!input.trim() || sendMutation.isPending}
              className="p-2 rounded-xl bg-[#FF6624] hover:bg-[#e55517] disabled:opacity-50 text-white transition-colors"
              aria-label="Envoyer"
            >
              <Send className="w-4 h-4" />
            </button>
          </form>
        </div>
      )}
    </>
  );
};
