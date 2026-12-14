import { api } from '../lib/api';
import { Etablissement, Role } from '../types';

export interface PersonnelMembre {
  id: number;
  name: string;
  email: string;
  role: Role;
  role_label: string;
  actif: boolean;
  etablissement_id: number | null;
  etablissement_nom?: string | null;
  permissions_custom?: string[] | { grant?: string[]; revoke?: string[] } | null;
  permissions: string[];
  created_at?: string;
}

export interface RoleDefinition {
  code: Role;
  label: string;
  encadrement: boolean;
  permissions: string[];
}

export interface PermissionDefinition {
  code: string;
  label: string;
}

export const adminService = {
  getEtablissements: async (page = 1) => {
    const res = await api.get('/etablissements', { params: { page } });
    return res.data;
  },

  createEtablissement: async (payload: {
    nom: string;
    type: string;
    code: string;
    adresse?: string;
    telephone?: string;
    email?: string;
  }): Promise<Etablissement> => {
    const res = await api.post('/etablissements', payload);
    return res.data.data || res.data;
  },

  updateEtablissement: async (id: number, payload: Partial<Etablissement>): Promise<Etablissement> => {
    const res = await api.put(`/etablissements/${id}`, payload);
    return res.data.data || res.data;
  },

  uploadLogoEtablissement: async (id: number, file: File): Promise<{ etablissement_id: number; logo_url: string | null }> => {
    const formData = new FormData();
    formData.append('logo', file);
    const res = await api.post(`/etablissements/${id}/logo`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return res.data.data || res.data;
  },

  deleteLogoEtablissement: async (id: number) => {
    const res = await api.delete(`/etablissements/${id}/logo`);
    return res.data.data || res.data;
  },

  getRolesPermissions: async (): Promise<{
    roles: RoleDefinition[];
    permissions: PermissionDefinition[];
  }> => {
    const res = await api.get('/roles-permissions');
    return res.data.data || res.data;
  },

  getPersonnel: async (params?: { etablissement_id?: number; role?: string; page?: number }) => {
    const res = await api.get('/personnel', { params });
    return res.data;
  },

  createPersonnel: async (payload: {
    name: string;
    email: string;
    password: string;
    role: Role;
    etablissement_id?: number;
    permissions_custom?: string[] | null;
  }): Promise<PersonnelMembre> => {
    const res = await api.post('/personnel', payload);
    return res.data.data || res.data;
  },

  updatePersonnel: async (
    id: number,
    payload: {
      name?: string;
      email?: string;
      password?: string;
      role?: Role;
      actif?: boolean;
      permissions_custom?: string[] | null;
    }
  ): Promise<PersonnelMembre> => {
    const res = await api.put(`/personnel/${id}`, payload);
    return res.data.data || res.data;
  },

  desactiverPersonnel: async (id: number) => {
    const res = await api.delete(`/personnel/${id}`);
    return res.data;
  },
};
