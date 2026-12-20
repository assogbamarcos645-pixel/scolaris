import { api } from '../lib/api';

export type TypeSeanceEdt = 'regulier' | 'rattrapage' | 'occasionnel';

export interface CreneauEdt {
  id: number;
  classe_id: number;
  classe_libelle: string;
  matiere_id: number;
  matiere_libelle: string;
  enseignant_id: number | null;
  enseignant_nom: string | null;
  jour_semaine: number;
  jour_libelle: string;
  heure_debut: string;
  heure_fin: string;
  salle: string | null;
  type_seance?: TypeSeanceEdt;
  date_specifique?: string | null;
  motif?: string | null;
  classe_edt_verrouille?: boolean;
}

export interface CahierTexteEntry {
  id: number;
  classe_id: number;
  classe_libelle: string;
  matiere_id: number;
  matiere_libelle: string;
  enseignant_id: number | null;
  enseignant_nom: string | null;
  date_seance: string;
  titre: string;
  contenu: string;
  devoirs: string | null;
  date_limite_devoir: string | null;
  publie: boolean;
}

export const viePedagogiqueService = {
  getEmploiDuTemps: async (params?: { classe_id?: number; enseignant_id?: number; eleve_id?: number }): Promise<CreneauEdt[]> => {
    const res = await api.get('/emploi-du-temps', { params });
    return res.data?.data || [];
  },

  createCreneau: async (payload: {
    classe_id: number;
    matiere_id: number;
    enseignant_id?: number | null;
    jour_semaine: number;
    heure_debut: string;
    heure_fin: string;
    salle?: string;
    type_seance?: TypeSeanceEdt;
    date_specifique?: string;
    motif?: string;
  }) => {
    const res = await api.post('/emploi-du-temps', payload);
    return res.data;
  },

  verrouillerEmploiDuTemps: async (classeId: number) => {
    const res = await api.post('/emploi-du-temps/verrouiller', { classe_id: classeId });
    return res.data;
  },

  deleteCreneau: async (id: number) => {
    const res = await api.delete(`/emploi-du-temps/${id}`);
    return res.data;
  },

  getCahierTexte: async (params?: { classe_id?: number; eleve_id?: number; devoirs_seulement?: boolean }): Promise<CahierTexteEntry[]> => {
    const res = await api.get('/cahier-texte', { params });
    return res.data?.data || [];
  },

  createCahierTexte: async (payload: {
    classe_id: number;
    matiere_id: number;
    date_seance: string;
    titre: string;
    contenu: string;
    devoirs?: string;
    date_limite_devoir?: string;
    publie?: boolean;
  }) => {
    const res = await api.post('/cahier-texte', payload);
    return res.data;
  },

  deleteCahierTexte: async (id: number) => {
    const res = await api.delete(`/cahier-texte/${id}`);
    return res.data;
  },
};
