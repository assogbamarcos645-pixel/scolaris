import { api } from '../lib/api';

export type MesAffectationsResponse = {
  data: Affectation[];
};

export type Affectation = {
  id: number;
  etablissement_id: number;
  annee_scolaire_id: number;
  enseignant_id: number;
  classe_id: number;
  matiere_id: number;
  est_professeur_principal: boolean;
  classe?: {
    id: number;
    libelle: string;
    niveau_id: number;
    est_classe_examen?: boolean;
    professeur_principal_id?: number | null;
  };
  matiere?: {
    id: number;
    libelle: string;
    code: string;
  };
  enseignant?: {
    id: number;
    nom: string;
    prenoms: string;
    specialite?: string;
  };
  annee_scolaire?: {
    id: number;
    libelle: string;
    est_courante: boolean;
  };
};

export type TypeEvaluation = 'interrogation' | 'devoir' | 'examen_blanc';
export type StatutEvaluation = 'brouillon' | 'validee' | 'publiee';

export type Evaluation = {
  id: number;
  etablissement_id: number;
  annee_scolaire_id: number;
  periode_id?: number | null;
  session_examen_blanc_id?: number | null;
  classe_id: number;
  matiere_id: number;
  enseignant_id: number;
  type: TypeEvaluation;
  titre?: string | null;
  date_evaluation: string;
  bareme: number;
  statut: StatutEvaluation;
  classe?: {
    id: number;
    libelle: string;
    niveau_id: number;
  };
  matiere?: {
    id: number;
    libelle: string;
    code: string;
  };
  periode?: {
    id: number;
    numero: number;
    libelle: string;
  };
  session_examen_blanc?: {
    id: number;
    libelle: string;
  };
};

export type GrilleNoteItem = {
  eleve_id: number;
  eleve: {
    id: number;
    matricule: string;
    nom: string;
    prenoms: string;
  };
  note: {
    id: number;
    evaluation_id: number;
    eleve_id: number;
    valeur: number | null;
    absent: boolean;
    observation?: string | null;
  } | null;
};

export type GrilleNotesResponse = {
  evaluation_id: number;
  bareme: number;
  statut: StatutEvaluation;
  data: GrilleNoteItem[];
};

export type LigneSaisieNote = {
  eleve_id: number;
  valeur: number | null;
  absent?: boolean;
  observation?: string | null;
};

export type SaisieNotesPayload = {
  motif?: string | null;
  notes: LigneSaisieNote[];
};

export type AppelAbsenceItem = {
  eleve_id: number;
  type: 'absence' | 'retard';
  duree_minutes?: number | null;
  motif?: string | null;
};

export type AppelAbsencePayload = {
  date: string;
  matiere_id?: number | null;
  absences: AppelAbsenceItem[];
};

export type ExamenBlancResultatsClasse = {
  classe: {
    id: number;
    libelle: string;
  };
  session: {
    id: number;
    libelle: string;
  };
  matieres: {
    id: number;
    code: string;
    libelle: string;
    coefficient: number;
  }[];
  statistiques: {
    effectif: number;
    admis: number;
    ajournes: number;
    moyenne_generale: number;
    taux_reussite: number;
    meilleure_moyenne: number;
    plus_faible_moyenne: number;
  };
  eleves: {
    eleve_id: number;
    matricule: string;
    nom: string;
    prenoms: string;
    notes: Record<string, { note: number | null; absent: boolean; totale?: number }>;
    total_points: number;
    total_coefficients: number;
    moyenne: number;
    rang: number;
    mention: string;
    statut: 'admis' | 'ajourne';
  }[];
};

export const enseignantService = {
  // 1. Affectations de l'enseignant connecté
  getMesAffectations: async (): Promise<Affectation[]> => {
    const res = await api.get<MesAffectationsResponse>('/mes-affectations');
    return res.data.data;
  },

  // 2. Tableau de bord enseignant (Phase 9b)
  getDashboard: async (anneeScolaireId?: number, periodeId?: number): Promise<any> => {
    const params: Record<string, any> = {};
    if (anneeScolaireId) params.annee_scolaire_id = anneeScolaireId;
    if (periodeId) params.periode_id = periodeId;
    const res = await api.get('/dashboard/enseignant', { params });
    return res.data.data;
  },

  // 3. Évaluations
  getEvaluations: async (filters: {
    classe_id?: number;
    matiere_id?: number;
    periode_id?: number;
    session_examen_blanc_id?: number;
    type?: TypeEvaluation;
    statut?: StatutEvaluation;
    page?: number;
  } = {}): Promise<{ data: Evaluation[]; meta?: any; current_page?: number; last_page?: number }> => {
    const res = await api.get('/evaluations', { params: filters });
    return res.data;
  },

  getEvaluation: async (id: number): Promise<Evaluation> => {
    const res = await api.get(`/evaluations/${id}`);
    return res.data.data || res.data;
  },

  createEvaluation: async (payload: {
    type: TypeEvaluation;
    classe_id: number;
    matiere_id: number;
    periode_id?: number | null;
    session_examen_blanc_id?: number | null;
    titre?: string | null;
    date_evaluation: string;
    bareme?: number;
  }): Promise<Evaluation> => {
    const res = await api.post('/evaluations', payload);
    return res.data.data || res.data;
  },

  validerEvaluation: async (id: number): Promise<Evaluation> => {
    const res = await api.post(`/evaluations/${id}/valider`);
    return res.data.data || res.data;
  },

  supprimerEvaluation: async (id: number): Promise<void> => {
    await api.delete(`/evaluations/${id}`);
  },

  // 4. Grille & Saisie des notes
  getGrilleNotes: async (evaluationId: number): Promise<GrilleNotesResponse> => {
    const res = await api.get<GrilleNotesResponse>(`/evaluations/${evaluationId}/notes`);
    return res.data;
  },

  saisirNotesEnMasse: async (evaluationId: number, payload: SaisieNotesPayload): Promise<any> => {
    const res = await api.put(`/evaluations/${evaluationId}/notes`, payload);
    return res.data;
  },

  // 5. Élèves d'une classe (pour l'appel et listes)
  getElevesClasse: async (classeId: number): Promise<any[]> => {
    const res = await api.get(`/classes/${classeId}/eleves`);
    return res.data.data || res.data;
  },

  // 6. Appel de classe
  enregistrerAppel: async (classeId: number, payload: AppelAbsencePayload): Promise<any> => {
    const res = await api.post(`/classes/${classeId}/absences/appel`, payload);
    return res.data;
  },

  // Historique des absences d'une classe
  getAbsencesClasse: async (classeId: number, params?: { date?: string }): Promise<any[]> => {
    const res = await api.get(`/classes/${classeId}/absences`, { params });
    const payload = res.data;
    if (Array.isArray(payload)) return payload;
    if (Array.isArray(payload?.absences)) return payload.absences;
    if (Array.isArray(payload?.data)) return payload.data;
    return [];
  },

  // 7. Examens blancs
  getResultatsExamenBlancClasse: async (classeId: number, sessionId: number): Promise<ExamenBlancResultatsClasse> => {
    const res = await api.get<ExamenBlancResultatsClasse>(`/classes/${classeId}/examens-blancs/${sessionId}/resultats`);
    return res.data;
  },

  // Sessions d'examens blancs pour sélecteur
  getSessionsExamensBlancs: async (): Promise<any[]> => {
    const res = await api.get('/sessions-examens-blancs');
    return res.data.data || res.data;
  },

  // Périodes d'une année scolaire
  getPeriodesAnneeCourante: async (): Promise<any[]> => {
    const res = await api.get('/annees-scolaires');
    const annees = res.data.data || res.data;
    const courante = annees.find((a: any) => a.est_courante);
    return courante?.periodes || [];
  },
};
