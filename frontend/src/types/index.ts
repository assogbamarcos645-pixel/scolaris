export type Role = 'admin' | 'directeur' | 'enseignant' | 'parent';

export interface Etablissement {
  id: number;
  nom: string;
  code: string;
  sigle?: string | null;
  type?: string;
  email?: string | null;
  telephone?: string | null;
  adresse?: string | null;
}

export interface AnneeScolaire {
  id: number;
  libelle: string;
  date_debut: string;
  date_fin: string;
  est_courante: boolean;
  regime?: string;
}

export interface User {
  id: number;
  nom: string;
  prenoms?: string;
  email: string;
  telephone?: string | null;
  role: Role;
  etablissement_id?: number | null;
  etablissement?: Etablissement | null;
  annee_courante?: AnneeScolaire | null;
}

export interface ApiErrorResponse {
  message?: string;
  errors?: Record<string, string[]>;
}
