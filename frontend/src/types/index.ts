export type Role =
  | 'admin'
  | 'directeur'
  | 'directeur_adjoint'
  | 'censeur'
  | 'censeur_adjoint'
  | 'surveillant'
  | 'surveillant_adjoint'
  | 'prefet_discipline'
  | 'enseignant'
  | 'parent'
  | 'eleve';

export const ROLES_ENCADREMENT: Role[] = [
  'directeur',
  'directeur_adjoint',
  'censeur',
  'censeur_adjoint',
  'surveillant',
  'surveillant_adjoint',
  'prefet_discipline',
];

export const ROLE_LABELS: Record<Role, string> = {
  admin: 'Administrateur plateforme',
  directeur: 'Directeur',
  directeur_adjoint: 'Directeur adjoint',
  censeur: 'Censeur',
  censeur_adjoint: 'Censeur adjoint',
  surveillant: 'Surveillant général',
  surveillant_adjoint: 'Surveillant adjoint',
  prefet_discipline: 'Préfet de discipline',
  enseignant: 'Enseignant',
  parent: 'Parent / Tuteur',
  eleve: 'Élève',
};

export interface Etablissement {
  id: number;
  nom: string;
  code: string;
  sigle?: string | null;
  type?: string;
  email?: string | null;
  telephone?: string | null;
  adresse?: string | null;
  logo_url?: string | null;
  actif?: boolean;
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
  name?: string;
  nom?: string;
  prenoms?: string;
  email: string;
  telephone?: string | null;
  role: Role;
  role_label?: string;
  actif?: boolean;
  etablissement_id?: number | null;
  etablissement?: Etablissement | null;
  annee_courante?: AnneeScolaire | null;
  permissions?: string[];
}

export interface ApiErrorResponse {
  message?: string;
  errors?: Record<string, string[]>;
}
