import { api } from '../lib/api';

export interface ScolaBotKpi {
  label: string;
  valeur: string;
  tonalite?: 'succes' | 'alerte' | 'info';
}

export interface ScolaBotTableau {
  colonnes: string[];
  lignes: string[][];
}

export interface ScolaBotMessageDonnees {
  source?: string;
  acces_refuse?: boolean;
  kpis?: ScolaBotKpi[];
  tableau?: ScolaBotTableau | null;
  suggestions_suivi?: string[];
}

export interface ScolaBotMessage {
  id: number;
  auteur: 'user' | 'assistant';
  contenu: string;
  intention?: string | null;
  donnees?: ScolaBotMessageDonnees | null;
  created_at?: string | null;
}

export interface ScolaBotConversationSummary {
  id: number;
  titre: string;
  dernier_message_le?: string | null;
  created_at?: string | null;
}

export interface ScolaBotSuggestion {
  label: string;
  categorie: string;
  prompt: string;
}

export interface ScolaBotSuggestionsResponse {
  nom_assistant: string;
  salutation: string;
  sous_titre: string;
  role: string;
  role_label: string;
  mode_ia: 'hybride_gemini' | 'autonome_scolaris';
  suggestions: ScolaBotSuggestion[];
}

export interface ScolaBotSendResponse {
  conversation: ScolaBotConversationSummary;
  message_utilisateur: ScolaBotMessage;
  message_assistant: ScolaBotMessage;
}

export const scolabotService = {
  async getSuggestions(): Promise<ScolaBotSuggestionsResponse> {
    const res = await api.get('/scolabot/suggestions');
    return res.data;
  },

  async getConversations(): Promise<ScolaBotConversationSummary[]> {
    const res = await api.get('/scolabot/conversations');
    return res.data?.data ?? [];
  },

  async getConversation(id: number): Promise<{
    conversation: ScolaBotConversationSummary;
    messages: ScolaBotMessage[];
  }> {
    const res = await api.get(`/scolabot/conversations/${id}`);
    return res.data;
  },

  async sendMessage(message: string, conversationId?: number | null): Promise<ScolaBotSendResponse> {
    const res = await api.post('/scolabot/messages', {
      message,
      conversation_id: conversationId ?? undefined,
    });
    return res.data;
  },

  async deleteConversation(id: number): Promise<void> {
    await api.delete(`/scolabot/conversations/${id}`);
  },
};
