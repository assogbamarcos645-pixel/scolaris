import { api } from '../lib/api';

export type EnfantSummary = {
  eleve_id: number;
  matricule: string;
  nom: string;
  prenoms: string;
  sexe: 'M' | 'F';
  date_naissance?: string;
  photo_url?: string | null;
  classe?: {
    id: number;
    libelle: string;
    niveau?: string;
  } | null;
  dernier_bulletin?: {
    bulletin_id: number;
    periode: string;
    moyenne_generale: number | null;
    rang: number | null;
    effectif: number | null;
    decision?: string | null;
    lien_pdf: string;
    publie_le?: string;
  } | null;
  absences?: {
    nb_absences: number;
    nb_absences_justifiees: number;
    nb_absences_non_justifiees: number;
    nb_retards: number;
    total_heures_minutes_retard: string;
  };
  finances?: {
    total_du: number;
    total_paye: number;
    total_solde: number;
    statut: string;
    prochaine_echeance?: {
      date: string;
      montant_fcfa: number;
      label?: string;
    } | null;
  };
  evolution_moyennes?: {
    periode: string;
    moyenne: number;
    rang?: number | null;
  }[];
  notifications?: {
    id: string;
    type: string;
    message: string;
    lu: boolean;
    created_at: string;
  }[];
};

export type ParentDashboardData = {
  parent: {
    id: number;
    nom: string;
    prenoms: string;
    telephone?: string;
    email?: string;
  };
  annee_scolaire?: {
    id: number;
    libelle: string;
  } | null;
  periode_courante?: {
    id: number;
    libelle: string;
  } | null;
  notifications_non_lues: number;
  enfants: EnfantSummary[];
};

export type AbsenceItem = {
  id: number;
  date: string;
  type: 'absence' | 'retard';
  duree_minutes?: number | null;
  justifiee: boolean;
  motif?: string | null;
  periode?: {
    id: number;
    libelle: string;
  };
  matiere?: {
    id: number;
    libelle: string;
    code: string;
  };
};

export type BulletinItem = {
  id: number;
  eleve_id: number;
  classe_id: number;
  periode_id?: number | null;
  type: 'intermediaire' | 'annuel';
  statut: 'brouillon' | 'valide' | 'publie';
  publie_le?: string | null;
  periode?: {
    id: number;
    libelle: string;
  };
  snapshot?: {
    moyenne_generale?: number;
    rang?: number;
    effectif?: number;
    decision?: string;
  };
};

export type PaiementItem = {
  id: number;
  numero_recu: string;
  montant: number;
  mode_paiement: string;
  reference_paiement?: string | null;
  date_paiement: string;
  statut: 'valide' | 'annule';
  cree_par?: string;
};

export type SituationFinanciereEleve = {
  eleve: {
    id: number;
    nom: string;
    prenoms: string;
    matricule: string;
  };
  classe: {
    id: number;
    libelle: string;
  };
  totaux: {
    total_du: number;
    total_paye: number;
    total_solde: number;
    statut: 'a_jour' | 'partiel' | 'en_retard';
  };
  tranches: {
    id: number;
    nom: string;
    date_limite: string;
    montant_attendu: number;
    montant_paye: number;
    solde: number;
    statut: 'payee' | 'partielle' | 'en_retard';
  }[];
  paiements: PaiementItem[];
};

export type DocumentVerificationData = {
  valide: boolean;
  type?: string;
  reference?: string;
  date_emission?: string;
  etablissement?: {
    nom: string;
    ville?: string;
    telephone?: string;
    email?: string;
  };
  eleve?: {
    nom: string;
    prenoms: string;
    matricule: string;
    classe?: string;
    date_naissance?: string;
    photo_url?: string | null;
  };
  meta?: Record<string, any>;
  message?: string;
};

export const parentService = {
  // Tableau de bord parent complet
  getDashboard: async (): Promise<ParentDashboardData> => {
    const res = await api.get('/dashboard/parent');
    return res.data.data;
  },

  // Détail d'un enfant spécifique
  getEnfant: async (eleveId: number): Promise<EnfantSummary> => {
    const res = await api.get(`/dashboard/parent/enfants/${eleveId}`);
    return res.data.data;
  },

  // Bulletins publiés de l'enfant
  getBulletinsEleve: async (eleveId: number): Promise<BulletinItem[]> => {
    const res = await api.get(`/eleves/${eleveId}/bulletins`);
    return res.data.data || res.data;
  },

  // Télécharger le bulletin PDF
  telechargerBulletinPdf: async (bulletinId: number) => {
    return api.get(`/bulletins/${bulletinId}/pdf`, {
      responseType: 'blob',
    });
  },

  // Absences et retards de l'enfant
  getAbsencesEleve: async (eleveId: number): Promise<AbsenceItem[]> => {
    const res = await api.get(`/eleves/${eleveId}/absences`);
    return res.data.data || res.data;
  },

  // Situation financière & échéances de l'enfant
  getSituationFinanciereEleve: async (eleveId: number): Promise<SituationFinanciereEleve> => {
    const res = await api.get(`/eleves/${eleveId}/situation-financiere`);
    return res.data;
  },

  // Télécharger le reçu de paiement PDF
  telechargerRecuPaiementPdf: async (paiementId: number) => {
    return api.get(`/paiements/${paiementId}/recu`, {
      responseType: 'blob',
    });
  },

  // Notifications de l'utilisateur connecté
  getNotifications: async (page = 1) => {
    const res = await api.get('/notifications', { params: { page } });
    return res.data;
  },

  marquerNotificationLue: async (id: string) => {
    const res = await api.post(`/notifications/${id}/lue`);
    return res.data;
  },

  marquerToutesNotificationsLues: async () => {
    const res = await api.post('/notifications/tout-lire');
    return res.data;
  },

  // Vérification publique d'un document (sans authentification)
  verifierDocument: async (token: string): Promise<DocumentVerificationData> => {
    const res = await api.get(`/verification/${token}`);
    return res.data.data || res.data;
  },
};
