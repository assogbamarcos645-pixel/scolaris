import React, { useState, useRef, useEffect } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import {
  Bot,
  Send,
  Plus,
  Trash2,
  MessageSquare,
  ShieldCheck,
  Sparkles,
  BarChart3,
  CreditCard,
  CalendarCheck,
  BookOpen,
  Calculator,
  Users,
  Award,
  Loader2,
} from 'lucide-react';
import {
  scolabotService,
  ScolaBotMessage,
  ScolaBotSuggestion,
} from '../services/scolabotService';
import { ScolaBotMessageBubble } from '../components/scolabot/ScolaBotMessageBubble';
import { cn } from '../utils/cn';

const getCategorieIcon = (categorie: string) => {
  switch (categorie) {
    case 'Resultats':
    case 'Academique':
      return <BarChart3 className="w-4 h-4 text-[#355CF5]" />;
    case 'Finances':
      return <CreditCard className="w-4 h-4 text-[#FF6624]" />;
    case 'Assiduite':
      return <CalendarCheck className="w-4 h-4 text-[#EE9B29]" />;
    case 'Simulation':
      return <Calculator className="w-4 h-4 text-[#2329A8]" />;
    case 'Pedagogie':
      return <BookOpen className="w-4 h-4 text-emerald-600" />;
    case 'Evaluations':
      return <Award className="w-4 h-4 text-[#355CF5]" />;
    default:
      return <Users className="w-4 h-4 text-[#2329A8]" />;
  }
};

export const ScolaBotPage: React.FC = () => {
  const queryClient = useQueryClient();
  const [activeConvId, setActiveConvId] = useState<number | null>(null);
  const [messages, setMessages] = useState<ScolaBotMessage[]>([]);
  const [input, setInput] = useState('');
  const [errorMsg, setErrorMsg] = useState<string | null>(null);
  const bottomRef = useRef<HTMLDivElement | null>(null);

  const { data: config } = useQuery({
    queryKey: ['scolabot', 'suggestions'],
    queryFn: () => scolabotService.getSuggestions(),
  });

  const { data: conversations = [] } = useQuery({
    queryKey: ['scolabot', 'conversations'],
    queryFn: () => scolabotService.getConversations(),
  });

  const { isLoading: loadingConv } = useQuery({
    queryKey: ['scolabot', 'conversation', activeConvId],
    queryFn: async () => {
      if (!activeConvId) return null;
      const res = await scolabotService.getConversation(activeConvId);
      setMessages(res.messages);
      return res;
    },
    enabled: activeConvId !== null,
  });

  const sendMutation = useMutation({
    mutationFn: (text: string) => scolabotService.sendMessage(text, activeConvId),
    onSuccess: (res) => {
      setErrorMsg(null);
      setActiveConvId(res.conversation.id);
      setMessages((prev) => {
        const cleaned = prev.filter((m) => m.id > 0);
        return [...cleaned, res.message_utilisateur, res.message_assistant];
      });
      queryClient.invalidateQueries({ queryKey: ['scolabot', 'conversations'] });
    },
    onError: (err: any) => {
      setMessages((prev) => prev.filter((m) => m.id > 0));
      setErrorMsg(err?.response?.data?.message || 'Impossible de contacter ScolaBot pour le moment.');
    },
  });

  const deleteMutation = useMutation({
    mutationFn: (id: number) => scolabotService.deleteConversation(id),
    onSuccess: (_data, deletedId) => {
      if (activeConvId === deletedId) {
        setActiveConvId(null);
        setMessages([]);
      }
      queryClient.invalidateQueries({ queryKey: ['scolabot', 'conversations'] });
    },
  });

  useEffect(() => {
    bottomRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages, sendMutation.isPending]);

  const handleSend = (textOverride?: string) => {
    const text = (textOverride ?? input).trim();
    if (!text || sendMutation.isPending) return;
    setErrorMsg(null);
    if (!textOverride) setInput('');

    // Ajout optimiste du message utilisateur
    const tempUserMsg: ScolaBotMessage = {
      id: -Date.now(),
      auteur: 'user',
      contenu: text,
    };
    setMessages((prev) => [...prev, tempUserMsg]);
    sendMutation.mutate(text);
  };

  const handleNewConversation = () => {
    setActiveConvId(null);
    setMessages([]);
    setErrorMsg(null);
  };

  return (
    <div className="h-[calc(100vh-7rem)] flex flex-col lg:flex-row gap-4 max-w-7xl mx-auto">
      {/* Colonne Historique des discussions */}
      <aside className="w-full lg:w-72 bg-white border border-[#e5d8d0] rounded-2xl flex flex-col overflow-hidden shadow-xs flex-shrink-0 max-h-52 lg:max-h-none">
        <div className="p-4 border-b border-[#F2E7E1] flex items-center justify-between gap-2">
          <div className="flex items-center gap-2">
            <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-[#2329A8] to-[#355CF5] text-white flex items-center justify-center">
              <Bot className="w-4 h-4" />
            </div>
            <div>
              <h2 className="font-display text-sm font-bold text-[#2329A8]">ScolaBot</h2>
              <p className="text-[10px] text-[#5a607a]">Historique</p>
            </div>
          </div>
          <button
            type="button"
            onClick={handleNewConversation}
            className="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#2329A8] text-white text-xs font-semibold hover:bg-[#355CF5] transition-colors"
          >
            <Plus className="w-3.5 h-3.5" />
            Nouveau
          </button>
        </div>

        <div className="flex-1 overflow-y-auto p-2.5 space-y-1">
          {conversations.length === 0 ? (
            <p className="text-xs text-[#848aa3] text-center py-6 px-3">
              Vos discussions avec ScolaBot apparaîtront ici.
            </p>
          ) : (
            conversations.map((conv) => (
              <div
                key={conv.id}
                className={cn(
                  'group flex items-center gap-2 px-3 py-2 rounded-xl cursor-pointer transition-colors border',
                  activeConvId === conv.id
                    ? 'bg-[#eef2ff] border-[#c7d2fe] text-[#2329A8]'
                    : 'bg-transparent border-transparent text-[#4e546d] hover:bg-[#faf6f3]'
                )}
                onClick={() => setActiveConvId(conv.id)}
              >
                <MessageSquare className="w-3.5 h-3.5 flex-shrink-0 text-[#355CF5]" />
                <span className="text-xs font-medium truncate flex-1">{conv.titre}</span>
                <button
                  type="button"
                  onClick={(e) => {
                    e.stopPropagation();
                    deleteMutation.mutate(conv.id);
                  }}
                  title="Supprimer cette discussion"
                  className="opacity-0 group-hover:opacity-100 text-[#848aa3] hover:text-[#FF6624] p-1 transition-opacity"
                >
                  <Trash2 className="w-3.5 h-3.5" />
                </button>
              </div>
            ))
          )}
        </div>

        <div className="p-3 border-t border-[#F2E7E1] bg-[#faf6f3]">
          <div className="flex items-center gap-2 text-[11px] text-[#2329A8] font-medium">
            <ShieldCheck className="w-4 h-4 text-emerald-600 flex-shrink-0" />
            <span className="truncate">
              Périmètre : {config?.role_label || 'Utilisateur connecté'}
            </span>
          </div>
          <p className="text-[10px] text-[#5a607a] mt-1">
            Accès strictement limité à vos données autorisées.
          </p>
        </div>
      </aside>

      {/* Zone de conversation centrale */}
      <section className="flex-1 bg-white border border-[#e5d8d0] rounded-2xl flex flex-col overflow-hidden shadow-xs min-h-0">
        {/* En-tête ScolaBot */}
        <div className="px-5 py-4 border-b border-[#F2E7E1] bg-gradient-to-r from-[#2329A8] via-[#2b3bc2] to-[#355CF5] text-white flex items-center justify-between gap-3">
          <div className="flex items-center gap-3 min-w-0">
            <div className="w-10 h-10 rounded-xl bg-white/15 backdrop-blur-sm border border-white/20 flex items-center justify-center flex-shrink-0">
              <Sparkles className="w-5 h-5 text-[#EE9B29]" />
            </div>
            <div className="min-w-0">
              <h1 className="font-display text-base font-bold truncate">
                ScolaBot — Assistant Scolaris
              </h1>
              <p className="text-xs text-white/80 truncate">
                Connecté en direct à vos données scolaires autorisées
              </p>
            </div>
          </div>
          <span className="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 border border-white/25 text-[11px] font-semibold">
            <span className="w-2 h-2 rounded-full bg-emerald-400 animate-pulse" />
            {config?.mode_ia === 'hybride_gemini' ? 'IA Hybride + Données' : 'Moteur Données + Pédagogie'}
          </span>
        </div>

        {/* Fil des messages ou écran d'accueil */}
        <div className="flex-1 overflow-y-auto p-4 sm:p-6 space-y-5 bg-[#faf6f3]/50">
          {loadingConv ? (
            <div className="h-full flex items-center justify-center text-[#5a607a] text-sm gap-2">
              <Loader2 className="w-4 h-4 animate-spin text-[#355CF5]" />
              Chargement de la conversation...
            </div>
          ) : messages.length === 0 ? (
            <div className="max-w-2xl mx-auto py-6 sm:py-10 text-center space-y-6">
              <div className="w-14 h-14 mx-auto rounded-2xl bg-gradient-to-br from-[#2329A8] to-[#355CF5] text-white flex items-center justify-center shadow-md">
                <Bot className="w-7 h-7" />
              </div>
              <div>
                <h2 className="font-display text-2xl font-extrabold text-[#2329A8]">
                  {config?.salutation || 'Bonjour'}
                </h2>
                <p className="text-sm text-[#5a607a] mt-1.5 max-w-lg mx-auto">
                  {config?.sous_titre || 'Je suis votre assistant scolaire. Que souhaitez-vous savoir ?'}
                </p>
              </div>

              {/* Cartes de suggestions par rôle */}
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-left">
                {(config?.suggestions ?? []).map((s: ScolaBotSuggestion, idx: number) => (
                  <button
                    key={idx}
                    type="button"
                    onClick={() => handleSend(s.prompt)}
                    className="group p-3.5 rounded-xl bg-white border border-[#e5d8d0] hover:border-[#355CF5] hover:shadow-sm transition-all flex items-start gap-3"
                  >
                    <div className="w-8 h-8 rounded-lg bg-[#faf6f3] border border-[#F2E7E1] flex items-center justify-center flex-shrink-0 group-hover:bg-[#eef2ff] transition-colors">
                      {getCategorieIcon(s.categorie)}
                    </div>
                    <div className="min-w-0">
                      <p className="text-xs font-bold text-[#2329A8] group-hover:text-[#355CF5]">
                        {s.label}
                      </p>
                      <p className="text-xs text-[#5a607a] mt-0.5 line-clamp-2">{s.prompt}</p>
                    </div>
                  </button>
                ))}
              </div>
            </div>
          ) : (
            <>
              {messages.map((msg) => (
                <ScolaBotMessageBubble
                  key={msg.id}
                  message={msg}
                  onSelectSuggestion={(prompt) => handleSend(prompt)}
                />
              ))}
              {sendMutation.isPending && (
                <div className="flex items-center gap-2.5 text-xs text-[#5a607a]">
                  <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-[#2329A8] to-[#355CF5] text-white flex items-center justify-center">
                    <Loader2 className="w-4 h-4 animate-spin" />
                  </div>
                  <span>ScolaBot analyse vos données autorisées...</span>
                </div>
              )}
              <div ref={bottomRef} />
            </>
          )}
        </div>

        {/* Message d'erreur éventuel */}
        {errorMsg && (
          <div className="px-4 py-2 bg-[#fff1eb] border-t border-[#ffd4c2] text-xs font-medium text-[#FF6624]">
            {errorMsg}
          </div>
        )}

        {/* Barre de saisie */}
        <form
          onSubmit={(e) => {
            e.preventDefault();
            handleSend();
          }}
          className="p-3 sm:p-4 border-t border-[#e5d8d0] bg-white flex items-end gap-2.5"
        >
          <textarea
            rows={1}
            value={input}
            onChange={(e) => setInput(e.target.value)}
            onKeyDown={(e) => {
              if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                handleSend();
              }
            }}
            placeholder="Posez une question à ScolaBot (moyennes, absences, paiements, effectifs, révisions)..."
            className="flex-1 resize-none rounded-xl border border-[#d6c8bf] bg-[#faf6f3]/60 px-3.5 py-2.5 text-sm text-[#181b2e] placeholder:text-[#848aa3] focus:outline-none focus:border-[#355CF5] focus:bg-white transition-colors"
          />
          <button
            type="submit"
            disabled={!input.trim() || sendMutation.isPending}
            className="h-10 px-4 rounded-xl bg-[#FF6624] hover:bg-[#e55517] disabled:opacity-50 text-white font-semibold text-sm inline-flex items-center gap-2 transition-colors flex-shrink-0"
          >
            <Send className="w-4 h-4" />
            <span className="hidden sm:inline">Envoyer</span>
          </button>
        </form>
      </section>
    </div>
  );
};
