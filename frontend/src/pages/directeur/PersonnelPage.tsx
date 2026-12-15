import React, { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { adminService, PersonnelMembre } from '../../services/adminService';
import { useAuth } from '../../context/AuthContext';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Modal } from '../../components/ui/Modal';
import { Input } from '../../components/ui/Input';
import { Select } from '../../components/ui/Select';
import { Spinner } from '../../components/ui/Spinner';
import { ErrorState } from '../../components/ui/ErrorState';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import { Etablissement, Role } from '../../types';
import { Plus, Shield, UserCheck, UserX, Edit3 } from 'lucide-react';

export const PersonnelPage: React.FC = () => {
  const { user } = useAuth();
  const isAdmin = user?.role === 'admin';
  const queryClient = useQueryClient();
  const { success, error: toastError } = useToast();

  const [isModalOpen, setIsModalOpen] = useState(false);
  const [editing, setEditing] = useState<PersonnelMembre | null>(null);
  const [filterRole, setFilterRole] = useState('');
  const [form, setForm] = useState({
    name: '',
    email: '',
    password: '',
    role: (isAdmin ? 'directeur' : 'censeur') as Role,
    etablissement_id: '',
    useCustomPermissions: false,
    permissions_custom: [] as string[],
  });

  const { data: matrixData } = useQuery({
    queryKey: ['roles-permissions'],
    queryFn: () => adminService.getRolesPermissions(),
  });

  const { data: etabsData } = useQuery({
    queryKey: ['admin-etablissements'],
    queryFn: () => adminService.getEtablissements(1),
    enabled: isAdmin,
  });

  const [page, setPage] = useState(1);

  const { data, isLoading, isError, error, refetch } = useQuery({
    queryKey: ['personnel-encadrement', filterRole, page],
    queryFn: () => adminService.getPersonnel({ role: filterRole || undefined, page }),
  });

  const membres: PersonnelMembre[] = data?.data || [];
  const currentPage = data?.current_page ?? data?.meta?.current_page ?? page;
  const lastPage = data?.last_page ?? data?.meta?.last_page ?? 1;
  const totalItems = data?.total ?? data?.meta?.total ?? membres.length;
  const etablissements: Etablissement[] = etabsData?.data || [];
  const rolesEncadrement = (matrixData?.roles || []).filter(
    (r) => r.encadrement && (isAdmin || r.code !== 'directeur')
  );
  const allPermissions = matrixData?.permissions || [];

  const saveMutation = useMutation({
    mutationFn: () => {
      const customPerms = form.useCustomPermissions ? form.permissions_custom : null;
      if (editing) {
        return adminService.updatePersonnel(editing.id, {
          name: form.name,
          email: form.email,
          password: form.password || undefined,
          role: form.role,
          permissions_custom: customPerms,
        });
      }
      return adminService.createPersonnel({
        name: form.name,
        email: form.email,
        password: form.password,
        role: form.role,
        etablissement_id: isAdmin && form.etablissement_id ? Number(form.etablissement_id) : undefined,
        permissions_custom: customPerms,
      });
    },
    onSuccess: () => {
      success(editing ? 'Membre mis à jour avec succès.' : 'Compte d\'encadrement créé avec succès.');
      queryClient.invalidateQueries({ queryKey: ['personnel-encadrement'] });
      setIsModalOpen(false);
      setEditing(null);
    },
    onError: (err: any) => {
      toastError(err?.message || 'Erreur lors de l\'enregistrement.');
    },
  });

  const toggleActifMutation = useMutation({
    mutationFn: (membre: PersonnelMembre) =>
      membre.actif
        ? adminService.desactiverPersonnel(membre.id)
        : adminService.updatePersonnel(membre.id, { actif: true }),
    onSuccess: () => {
      success('Statut du compte mis à jour.');
      queryClient.invalidateQueries({ queryKey: ['personnel-encadrement'] });
    },
    onError: (err: any) => {
      toastError(err?.message || 'Erreur lors de la mise à jour du statut.');
    },
  });

  const openCreate = () => {
    const defaultRole = (isAdmin ? 'directeur' : 'censeur') as Role;
    const roleDef = matrixData?.roles.find((r) => r.code === defaultRole);
    setEditing(null);
    setForm({
      name: '',
      email: '',
      password: '',
      role: defaultRole,
      etablissement_id: etablissements[0]?.id ? String(etablissements[0].id) : '',
      useCustomPermissions: false,
      permissions_custom: roleDef?.permissions || [],
    });
    setIsModalOpen(true);
  };

  const openEdit = (m: PersonnelMembre) => {
    setEditing(m);
    setForm({
      name: m.name,
      email: m.email,
      password: '',
      role: m.role,
      etablissement_id: m.etablissement_id ? String(m.etablissement_id) : '',
      useCustomPermissions: Boolean(m.permissions_custom),
      permissions_custom: m.permissions || [],
    });
    setIsModalOpen(true);
  };

  const handleRoleChange = (newRole: Role) => {
    const roleDef = matrixData?.roles.find((r) => r.code === newRole);
    setForm((prev) => ({
      ...prev,
      role: newRole,
      permissions_custom: prev.useCustomPermissions ? prev.permissions_custom : roleDef?.permissions || [],
    }));
  };

  const togglePerm = (code: string) => {
    setForm((prev) => ({
      ...prev,
      permissions_custom: prev.permissions_custom.includes(code)
        ? prev.permissions_custom.filter((p) => p !== code)
        : [...prev.permissions_custom, code],
    }));
  };

  if (isLoading) {
    return (
      <div className="flex justify-center py-24">
        <Spinner size="lg" label="Chargement de l'équipe de direction..." />
      </div>
    );
  }

  if (isError) {
    return (
      <ErrorState
        title="Erreur de chargement"
        message={(error as any)?.message || 'Impossible de charger le personnel d\'encadrement.'}
        onRetry={() => refetch()}
      />
    );
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">
            Équipe de Direction & Encadrement
          </h2>
          <p className="text-xs text-slate-500 mt-1">
            Gérez les comptes Directeur adjoint, Censeur (+ adjoint), Surveillant (+ adjoint) et Préfet de discipline avec leurs permissions.
          </p>
        </div>
        <Button onClick={openCreate}>
          <Plus className="w-4 h-4" />
          Ajouter un membre
        </Button>
      </div>

      {/* Filtre par rôle */}
      <Card>
        <div className="flex flex-wrap items-center gap-3">
          <div className="w-64">
            <Select
              label="Filtrer par fonction"
              value={filterRole}
              onChange={(e) => setFilterRole(e.target.value)}
              options={[
                { value: '', label: 'Toutes les fonctions' },
                ...rolesEncadrement.map((r) => ({ value: r.code, label: r.label })),
              ]}
            />
          </div>
        </div>
      </Card>

      {membres.length === 0 ? (
        <EmptyState
          title="Aucun membre d'encadrement"
          description="Ajoutez un Directeur adjoint, un Censeur, un Surveillant ou un Préfet de discipline."
        />
      ) : (
        <div className="bg-white border border-slate-200/80 rounded-xl shadow-sm overflow-x-auto">
          <table className="w-full text-left border-collapse">
            <thead>
              <tr className="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                <th className="py-3 px-4">Nom & E-mail</th>
                <th className="py-3 px-4">Fonction</th>
                {isAdmin && <th className="py-3 px-4">Établissement</th>}
                <th className="py-3 px-4">Permissions</th>
                <th className="py-3 px-4">Statut</th>
                <th className="py-3 px-4 text-right">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100 text-xs">
              {membres.map((m) => (
                <tr key={m.id} className="hover:bg-slate-50/60">
                  <td className="py-3 px-4">
                    <div className="font-semibold text-slate-900">{m.name}</div>
                    <div className="text-slate-500">{m.email}</div>
                  </td>
                  <td className="py-3 px-4">
                    <Badge variant="info">{m.role_label}</Badge>
                  </td>
                  {isAdmin && (
                    <td className="py-3 px-4 text-slate-600">{m.etablissement_nom || '—'}</td>
                  )}
                  <td className="py-3 px-4 text-slate-600">
                    <span className="inline-flex items-center gap-1">
                      <Shield className="w-3.5 h-3.5 text-primary-600" />
                      {m.permissions?.length || 0} droit(s)
                      {m.permissions_custom ? ' (personnalisés)' : ''}
                    </span>
                  </td>
                  <td className="py-3 px-4">
                    <Badge variant={m.actif ? 'success' : 'neutral'}>
                      {m.actif ? 'Actif' : 'Désactivé'}
                    </Badge>
                  </td>
                  <td className="py-3 px-4 text-right space-x-2">
                    {(isAdmin || m.role !== 'directeur') && (
                      <Button variant="ghost" size="sm" onClick={() => openEdit(m)}>
                        <Edit3 className="w-3.5 h-3.5" />
                        Modifier
                      </Button>
                    )}
                    {m.id !== user?.id && (isAdmin || m.role !== 'directeur') && (
                      <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => toggleActifMutation.mutate(m)}
                      >
                        {m.actif ? (
                          <>
                            <UserX className="w-3.5 h-3.5 text-rose-600" />
                            Désactiver
                          </>
                        ) : (
                          <>
                            <UserCheck className="w-3.5 h-3.5 text-emerald-600" />
                            Réactiver
                          </>
                        )}
                      </Button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {lastPage > 1 && (
        <div className="flex items-center justify-between pt-2 text-xs text-slate-600">
          <span>
            Page {currentPage} sur {lastPage} ({totalItems} comptes)
          </span>
          <div className="flex items-center gap-2">
            <Button
              variant="outline"
              size="sm"
              disabled={currentPage <= 1}
              onClick={() => setPage((p) => Math.max(1, p - 1))}
            >
              Précédent
            </Button>
            <Button
              variant="outline"
              size="sm"
              disabled={currentPage >= lastPage}
              onClick={() => setPage((p) => Math.min(lastPage, p + 1))}
            >
              Suivant
            </Button>
          </div>
        </div>
      )}

      <Modal
        isOpen={isModalOpen}
        onClose={() => setIsModalOpen(false)}
        title={editing ? 'Modifier un membre d\'encadrement' : 'Nouveau membre d\'encadrement'}
      >
        <form
          onSubmit={(e) => {
            e.preventDefault();
            saveMutation.mutate();
          }}
          className="space-y-4"
        >
          <Input
            label="Nom complet"
            required
            placeholder="Ex : DOSSOU Marc"
            value={form.name}
            onChange={(e) => setForm({ ...form, name: e.target.value })}
          />
          <Input
            label="Adresse e-mail"
            type="email"
            required
            placeholder="censeur@ecole.bj"
            value={form.email}
            onChange={(e) => setForm({ ...form, email: e.target.value })}
          />
          <Input
            label={editing ? 'Nouveau mot de passe (laisser vide pour conserver)' : 'Mot de passe (min. 8 caractères)'}
            type="password"
            required={!editing}
            value={form.password}
            onChange={(e) => setForm({ ...form, password: e.target.value })}
          />
          <Select
            label="Fonction dans l'établissement"
            value={form.role}
            onChange={(e) => handleRoleChange(e.target.value as Role)}
            options={rolesEncadrement.map((r) => ({ value: r.code, label: r.label }))}
          />
          {isAdmin && !editing && (
            <Select
              label="Établissement"
              value={form.etablissement_id}
              onChange={(e) => setForm({ ...form, etablissement_id: e.target.value })}
              options={etablissements.map((et) => ({ value: String(et.id), label: et.nom }))}
            />
          )}

          {/* Personnalisation optionnelle des permissions */}
          <div className="pt-2 border-t border-slate-100">
            <label className="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
              <input
                type="checkbox"
                checked={form.useCustomPermissions}
                onChange={(e) => setForm({ ...form, useCustomPermissions: e.target.checked })}
                className="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
              />
              Personnaliser les permissions de ce compte (sinon droits par défaut du rôle)
            </label>

            {form.useCustomPermissions && (
              <div className="mt-3 max-h-44 overflow-y-auto space-y-1.5 p-2.5 bg-slate-50 rounded-lg border border-slate-200">
                {allPermissions
                  .filter((p) => isAdmin || p.code !== 'etablissements.gerer')
                  .map((p) => (
                    <label key={p.code} className="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                      <input
                        type="checkbox"
                        checked={form.permissions_custom.includes(p.code)}
                        onChange={() => togglePerm(p.code)}
                        className="rounded border-slate-300 text-primary-600"
                      />
                      <span>{p.label}</span>
                    </label>
                  ))}
              </div>
            )}
          </div>

          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="ghost" onClick={() => setIsModalOpen(false)}>
              Annuler
            </Button>
            <Button type="submit" isLoading={saveMutation.isPending}>
              {editing ? 'Enregistrer' : 'Créer le compte'}
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  );
};
