import { api } from '../lib/api';
import { downloadBlob } from '../utils/download';

export interface DashboardMeta {
  genere_le: string;
}

export interface SyntheseDirecteurResponse {
  message: string;
  data: {
    effectifs: {
      total_actifs: number;
      par_sexe: {
        masculin: number;
        feminin: number;
        taux_feminin: number | null;
      };
      par_niveau: Array<{ niveau_id: number; libelle: string; total: number; pourcentage: number }>;
      par_classe: Array<{ classe_id: number; libelle: string; total: number }>;
      evolution_annee_precedente: any;
    };
    academique: {
      moyenne_generale_etablissement: number | null;
      taux_reussite_global: number | null;
      par_classe: Array<{
        classe_id: number;
        libelle: string;
        effectif: number;
        effectif_evalue: number;
        moyenne_generale: number | null;
        taux_reussite: number | null;
      }>;
      par_matiere: Array<{ matiere_id: number; libelle: string; code: string; moyenne: number | null }>;
      top_5_classes: any[];
      bas_5_classes: any[];
    };
    assiduite: {
      total_absences: number;
      total_absences_non_justifiees: number;
      taux_absenteisme: number | null;
      eleves_seuil_franchi_count: number;
      seuil_etablissement: number;
      cumul_par_classe: Array<{
        classe_id: number;
        libelle: string;
        total_absences: number;
        absences_non_justifiees: number;
        retards: number;
      }>;
      top_10_eleves_absents: any[];
    };
    finances: {
      total_attendu: number;
      total_encaisse: number;
      reste_a_recouvrer: number;
      taux_recouvrement: number;
      eleves_en_impaye_count: number;
      par_classe: Array<{
        classe_id: number;
        libelle: string;
        effectif: number;
        total_attendu: number;
        total_encaisse: number;
        reste_a_recouvrer: number;
        taux_recouvrement: number;
      }>;
      encaissements_30_derniers_jours: Array<{ date: string; montant: number }>;
    };
    bulletins: {
      total_bulletins: number;
      total_brouillon: number;
      total_valide: number;
      total_publie: number;
      taux_publication: number | null;
    };
    notifications_recentes: any[];
  };
  meta: DashboardMeta;
}

export const directeurService = {
  // 1. Dashboard
  getSynthese: async (rafraichir: boolean = false, etablissementId?: number) => {
    const params: Record<string, any> = {};
    if (rafraichir) params.rafraichir = 1;
    if (etablissementId) params.etablissement_id = etablissementId;
    const res = await api.get<SyntheseDirecteurResponse>('/dashboard/directeur', { params });
    return res.data;
  },

  // 2. Exports
  exportPdf: async (rafraichir: boolean = false, etablissementId?: number) => {
    const params: Record<string, any> = {};
    if (rafraichir) params.rafraichir = 1;
    if (etablissementId) params.etablissement_id = etablissementId;
    const res = await api.get('/dashboard/directeur/export/pdf', {
      params,
      responseType: 'blob',
    });
    downloadBlob(res, `scolaris-synthese-${new Date().toISOString().split('T')[0]}.pdf`);
  },

  exportCsv: async (
    section: 'effectifs' | 'academique' | 'assiduite' | 'finances',
    rafraichir: boolean = false,
    etablissementId?: number
  ) => {
    const params: Record<string, any> = { section };
    if (rafraichir) params.rafraichir = 1;
    if (etablissementId) params.etablissement_id = etablissementId;
    const res = await api.get('/dashboard/directeur/export/csv', {
      params,
      responseType: 'blob',
    });
    downloadBlob(res, `scolaris-dashboard-${section}-${new Date().toISOString().split('T')[0]}.csv`);
  },

  // 3. Élèves
  getEleves: async (params?: { page?: number; per_page?: number; recherche?: string; classe_id?: number }) => {
    const apiParams: Record<string, any> = {};
    if (params?.page) apiParams.page = params.page;
    if (params?.per_page) apiParams.per_page = params.per_page;
    if (params?.recherche) apiParams.q = params.recherche;
    if (params?.classe_id) apiParams.classe_id = params.classe_id;
    const res = await api.get('/eleves', { params: apiParams });
    return res.data;
  },

  getEleve: async (eleveId: number) => {
    const res = await api.get(`/eleves/${eleveId}`);
    return res.data.data || res.data;
  },

  createEleve: async (data: any) => {
    const res = await api.post('/eleves', data);
    return res.data.data || res.data;
  },

  updateEleve: async (eleveId: number, data: any) => {
    const res = await api.put(`/eleves/${eleveId}`, data);
    return res.data.data || res.data;
  },

  uploadPhoto: async (eleveId: number, file: File) => {
    const formData = new FormData();
    formData.append('photo', file);
    const res = await api.post(`/eleves/${eleveId}/photo`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return res.data;
  },

  deletePhoto: async (eleveId: number) => {
    const res = await api.delete(`/eleves/${eleveId}/photo`);
    return res.data;
  },

  creerCompteEleve: async (eleveId: number, payload: { email: string; password: string }) => {
    const res = await api.post(`/eleves/${eleveId}/compte-utilisateur`, payload);
    return res.data;
  },

  // 3b. Faits actuels / Suivi individuel d'un apprenant
  getFaitsEleve: async (eleveId: number) => {
    const res = await api.get(`/eleves/${eleveId}/faits`);
    return res.data.data || res.data || [];
  },

  createFaitEleve: async (
    eleveId: number,
    data: {
      date_fait: string;
      type: 'discipline' | 'felicitation' | 'pedagogique' | 'sante' | 'administratif';
      gravite: 'info' | 'attention' | 'urgent';
      titre: string;
      description: string;
      visible_parent: boolean;
    }
  ) => {
    const res = await api.post(`/eleves/${eleveId}/faits`, data);
    return res.data.data || res.data;
  },

  updateFaitEleve: async (
    eleveId: number,
    faitId: number,
    data: Partial<{
      date_fait: string;
      type: 'discipline' | 'felicitation' | 'pedagogique' | 'sante' | 'administratif';
      gravite: 'info' | 'attention' | 'urgent';
      titre: string;
      description: string;
      visible_parent: boolean;
    }>
  ) => {
    const res = await api.put(`/eleves/${eleveId}/faits/${faitId}`, data);
    return res.data.data || res.data;
  },

  deleteFaitEleve: async (eleveId: number, faitId: number) => {
    const res = await api.delete(`/eleves/${eleveId}/faits/${faitId}`);
    return res.data;
  },

  // 4. Inscriptions
  inscrireEleve: async (data: {
    eleve_id: number;
    classe_id: number;
    annee_scolaire_id?: number;
    type?: string;
    date_inscription?: string;
  }) => {
    const res = await api.post('/inscriptions', data);
    return res.data;
  },

  changerClasse: async (inscriptionId: number, nouvelleClasseId: number) => {
    const res = await api.put(`/inscriptions/${inscriptionId}/classe`, {
      classe_id: nouvelleClasseId,
    });
    return res.data;
  },

  annulerInscription: async (inscriptionId: number, _motif?: string) => {
    const res = await api.delete(`/inscriptions/${inscriptionId}`);
    return res.data;
  },

  reinscriptionEnMasse: async (data: {
    classe_source_id: number;
    classe_cible_id: number;
    annee_scolaire_cible_id: number;
    eleve_ids?: number[];
  }) => {
    const res = await api.post('/inscriptions/reinscription-masse', data);
    return res.data;
  },

  // 5. Classes & Enseignants & Affectations
  getAnneesScolaires: async () => {
    const res = await api.get('/annees-scolaires');
    return res.data.data || res.data || [];
  },

  getNiveaux: async () => {
    const res = await api.get('/niveaux', { params: { per_page: 50 } });
    return res.data.data || res.data || [];
  },

  getClasses: async (params?: { annee_scolaire_id?: number }) => {
    const res = await api.get('/classes', { params });
    return res.data.data || res.data;
  },

  createClasse: async (data: {
    annee_scolaire_id: number;
    niveau_id: number;
    serie?: string | null;
    libelle: string;
    effectif_max?: number | null;
    est_classe_examen?: boolean;
  }) => {
    const res = await api.post('/classes', data);
    return res.data.data || res.data;
  },

  updateClasse: async (
    id: number,
    data: Partial<{
      niveau_id: number;
      serie: string | null;
      libelle: string;
      effectif_max: number | null;
      est_classe_examen: boolean;
    }>
  ) => {
    const res = await api.put(`/classes/${id}`, data);
    return res.data.data || res.data;
  },

  getEnseignants: async () => {
    const res = await api.get('/enseignants');
    return res.data.data || res.data;
  },

  getMatieres: async () => {
    const res = await api.get('/matieres', { params: { per_page: 100 } });
    return res.data.data || res.data;
  },

  getAffectations: async (params?: { classe_id?: number; enseignant_id?: number }) => {
    const res = await api.get('/affectations', { params });
    return res.data.data || res.data;
  },

  createAffectation: async (data: {
    annee_scolaire_id: number;
    enseignant_id: number;
    classe_id: number;
    matiere_id: number;
    est_professeur_principal?: boolean;
    ajouter_au_programme?: boolean;
    coefficient?: number;
  }) => {
    const res = await api.post('/affectations', {
      annee_scolaire_id: data.annee_scolaire_id,
      enseignant_id: data.enseignant_id,
      classe_id: data.classe_id,
      matiere_id: data.matiere_id,
      ajouter_au_programme: data.ajouter_au_programme ?? false,
      coefficient: data.coefficient,
    });
    if (data.est_professeur_principal) {
      await api.put(`/classes/${data.classe_id}/professeur-principal`, {
        professeur_principal_id: data.enseignant_id,
      });
    }
    return res.data;
  },

  getFrais: async () => {
    const res = await api.get('/frais');
    return res.data.data || res.data || [];
  },

  createFrais: async (data: {
    annee_scolaire_id: number;
    niveau_id?: number | null;
    libelle: string;
    type: string;
    montant: number;
    obligatoire?: boolean;
  }) => {
    const res = await api.post('/frais', data);
    return res.data.data || res.data;
  },

  // 5b. Documents officiels d'un élève
  getDocumentsEleve: async (eleveId: number) => {
    const res = await api.get(`/eleves/${eleveId}/documents`);
    return res.data.data || res.data || [];
  },

  emettreDocument: async (eleveId: number, type: 'certificat_scolarite' | 'attestation_inscription' | 'carte_scolaire') => {
    const res = await api.post(`/eleves/${eleveId}/documents`, { type });
    return res.data.data || res.data;
  },

  telechargerDocumentPdf: async (documentId: number, filename?: string) => {
    const res = await api.get(`/documents/${documentId}/pdf`, { responseType: 'blob' });
    downloadBlob(res, filename || `document-${documentId}.pdf`);
  },

  revoquerDocument: async (documentId: number) => {
    const res = await api.post(`/documents/${documentId}/revoquer`);
    return res.data.data || res.data;
  },

  deleteAffectation: async (affectationId: number) => {
    const res = await api.delete(`/affectations/${affectationId}`);
    return res.data;
  },

  appliquerGrilleBenin2024: async () => {
    const res = await api.post('/referentiel/coefficients-benin/appliquer');
    return res.data;
  },

  // 6. Bulletins
  genererBulletinsClasse: async (classeId: number, periodeId: number) => {
    const res = await api.post(`/classes/${classeId}/bulletins/generer`, {
      periode_id: periodeId,
    });
    return res.data;
  },

  publierBulletinsClasse: async (classeId: number, periodeId: number) => {
    const res = await api.post(`/classes/${classeId}/bulletins/publier`, {
      periode_id: periodeId,
    });
    return res.data;
  },

  telechargerBulletinPdf: async (bulletinId: number) => {
    const res = await api.get(`/bulletins/${bulletinId}/pdf`, { responseType: 'blob' });
    downloadBlob(res, `bulletin-${bulletinId}.pdf`);
  },

  // 7. Finances
  getSituationClasse: async (classeId: number) => {
    const res = await api.get(`/classes/${classeId}/situation-financiere`);
    return res.data.data || res.data;
  },

  getImpayes: async (params?: { classe_id?: number }) => {
    const res = await api.get('/finances/impayes', { params });
    return res.data.data || res.data;
  },

  getJournalCaisse: async (params?: { date_debut?: string; date_fin?: string; du?: string; au?: string; mode?: string }) => {
    const apiParams: Record<string, any> = {};
    if (params?.du || params?.date_debut) apiParams.du = params.du || params.date_debut;
    if (params?.au || params?.date_fin) apiParams.au = params.au || params.date_fin;
    if (params?.mode) apiParams.mode = params.mode;
    const res = await api.get('/finances/journal-caisse', { params: apiParams });
    return res.data.data || res.data;
  },

  telechargerJournalCaissePdf: async (params?: { date_debut?: string; date_fin?: string; du?: string; au?: string }) => {
    const apiParams: Record<string, any> = {};
    if (params?.du || params?.date_debut) apiParams.du = params.du || params.date_debut;
    if (params?.au || params?.date_fin) apiParams.au = params.au || params.date_fin;
    const res = await api.get('/finances/journal-caisse/pdf', {
      params: apiParams,
      responseType: 'blob',
    });
    downloadBlob(res, `journal-caisse-${new Date().toISOString().split('T')[0]}.pdf`);
  },

  enregistrerPaiement: async (data: {
    eleve_id: number;
    frais_id: number;
    echeance_id?: number | null;
    montant: number;
    mode: string;
    reference?: string;
    date_paiement: string;
  }) => {
    const res = await api.post('/paiements', data);
    return res.data.data || res.data;
  },

  telechargerRecuPdf: async (paiementId: number) => {
    const res = await api.get(`/paiements/${paiementId}/recu`, { responseType: 'blob' });
    downloadBlob(res, `recu-${paiementId}.pdf`);
  },

  lancerRelancesEnMasse: async (data?: { classe_id?: number; canaux?: string[] }) => {
    const res = await api.post('/finances/relances', data || {});
    return res.data;
  },

  // 8. Paramètres de l'établissement
  getParametresEtablissement: async () => {
    const res = await api.get('/etablissement/notifications');
    return res.data.data || res.data;
  },

  updateParametresEtablissement: async (data: {
    seuil_absences_notification: number;
    delai_relances_jours: number;
    canaux_notification_actifs: string[];
  }) => {
    const res = await api.put('/etablissement/notifications', data);
    return res.data.data || res.data;
  },

  uploadLogoEtablissement: async (file: File) => {
    const formData = new FormData();
    formData.append('logo', file);
    const res = await api.post('/etablissement/logo', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return res.data.data || res.data;
  },

  deleteLogoEtablissement: async () => {
    const res = await api.delete('/etablissement/logo');
    return res.data.data || res.data;
  },

  getPeriodesAnneeCourante: async () => {
    const res = await api.get('/annees-scolaires');
    const annees = res.data.data || res.data || [];
    const courante = annees.find((a: any) => a.est_courante) || annees[0];
    if (!courante) return [];
    if (Array.isArray(courante.periodes) && courante.periodes.length > 0) {
      return courante.periodes;
    }
    const pRes = await api.get(`/annees-scolaires/${courante.id}/periodes`);
    return pRes.data.data || pRes.data || [];
  },
};
