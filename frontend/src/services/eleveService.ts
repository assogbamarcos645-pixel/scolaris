import { api } from '../lib/api';
import { downloadBlob } from '../utils/download';

export interface EleveNoteItem {
  id: number;
  valeur: number | null;
  bareme: number;
  absent: boolean;
  appreciation?: string | null;
  evaluation_titre: string;
  evaluation_type: string;
  date_evaluation?: string | null;
  matiere_id?: number | null;
  matiere: string;
  periode_id?: number | null;
  periode: string;
}

export interface EleveBulletinItem {
  id: number;
  annee_scolaire?: string;
  periode: string;
  periode_id?: number | null;
  moyenne_generale: number | null;
  rang?: number | null;
  effectif?: number | null;
  decision?: string | null;
  appreciation?: string | null;
  lien_pdf: string;
  publie_le?: string | null;
}

export interface EleveAbsenceItem {
  id: number;
  date?: string | null;
  type: string;
  justifiee: boolean;
  duree_minutes?: number | null;
  motif?: string | null;
}

export interface EleveFaitItem {
  id: number;
  date_fait?: string | null;
  type: string;
  gravite: string;
  titre: string;
  description: string;
}

export interface EleveDashboardData {
  eleve: {
    id: number;
    matricule: string;
    nom: string;
    prenoms: string;
    sexe: string;
    date_naissance?: string | null;
    lieu_naissance?: string | null;
    adresse?: string | null;
    photo_url?: string | null;
    classe: {
      id: number;
      libelle: string;
      serie?: string | null;
      niveau?: string | null;
      professeur_principal?: string | null;
    } | null;
  };
  annee_scolaire: {
    id: number;
    libelle: string;
    regime?: string;
  } | null;
  dernier_bulletin: EleveBulletinItem | null;
  bulletins: EleveBulletinItem[];
  evolution_moyennes: Array<{ periode: string; moyenne: number }>;
  notes_recentes: EleveNoteItem[];
  total_notes_publiees: number;
  assiduite: {
    total_absences: number;
    non_justifiees: number;
    justifiees: number;
    retards: number;
    recentes: EleveAbsenceItem[];
  };
  faits: EleveFaitItem[];
}

export const eleveService = {
  async getDashboard(): Promise<{ data: EleveDashboardData; meta: { genere_le: string } }> {
    const res = await api.get('/dashboard/eleve');
    return res.data;
  },

  async getNotes(periodeId?: number): Promise<EleveNoteItem[]> {
    const res = await api.get('/eleve/notes', {
      params: periodeId ? { periode_id: periodeId } : {},
    });
    return res.data?.data ?? [];
  },

  async getBulletins(): Promise<EleveBulletinItem[]> {
    const res = await api.get('/eleve/bulletins');
    return res.data?.data ?? [];
  },

  async getAbsences(): Promise<EleveAbsenceItem[]> {
    const res = await api.get('/eleve/absences');
    return res.data?.data ?? [];
  },

  async telechargerBulletinPdf(bulletinId: number, periodeLabel = 'bulletin'): Promise<void> {
    const response = await api.get(`/bulletins/${bulletinId}/pdf`, { responseType: 'blob' });
    downloadBlob(response, `bulletin-${periodeLabel.replace(/\s+/g, '-').toLowerCase()}.pdf`);
  },
};
