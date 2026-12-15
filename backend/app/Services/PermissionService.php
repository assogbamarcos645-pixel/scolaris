<?php

namespace App\Services;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;

class PermissionService
{
    /**
     * Matrice par défaut des permissions par rôle (organisation collège / lycée au Bénin).
     *
     * @return list<Permission>
     */
    public function permissionsPourRole(Role $role): array
    {
        return match ($role) {
            Role::ADMIN => Permission::cases(),

            Role::DIRECTEUR => [
                Permission::PERSONNEL_GERER,
                Permission::PARAMETRES_GERER,
                Permission::ANNEES_GERER,
                Permission::CLASSES_GERER,
                Permission::ELEVES_GERER,
                Permission::INSCRIPTIONS_GERER,
                Permission::PEDAGOGIE_GERER,
                Permission::NOTES_SAISIR,
                Permission::VIE_SCOLAIRE_GERER,
                Permission::DISCIPLINE_GERER,
                Permission::FINANCES_GERER,
                Permission::DOCUMENTS_GERER,
                Permission::DASHBOARD_DIRECTEUR,
                Permission::DASHBOARD_ENSEIGNANT,
            ],

            Role::DIRECTEUR_ADJOINT => [
                Permission::PERSONNEL_GERER,
                Permission::PARAMETRES_GERER,
                Permission::ANNEES_GERER,
                Permission::CLASSES_GERER,
                Permission::ELEVES_GERER,
                Permission::INSCRIPTIONS_GERER,
                Permission::PEDAGOGIE_GERER,
                Permission::NOTES_SAISIR,
                Permission::VIE_SCOLAIRE_GERER,
                Permission::DISCIPLINE_GERER,
                Permission::FINANCES_GERER,
                Permission::DOCUMENTS_GERER,
                Permission::DASHBOARD_DIRECTEUR,
                Permission::DASHBOARD_ENSEIGNANT,
            ],

            Role::CENSEUR => [
                Permission::ANNEES_GERER,
                Permission::CLASSES_GERER,
                Permission::ELEVES_GERER,
                Permission::INSCRIPTIONS_GERER,
                Permission::PEDAGOGIE_GERER,
                Permission::NOTES_SAISIR,
                Permission::VIE_SCOLAIRE_GERER,
                Permission::DOCUMENTS_GERER,
                Permission::DASHBOARD_DIRECTEUR,
                Permission::DASHBOARD_ENSEIGNANT,
            ],

            Role::CENSEUR_ADJOINT => [
                Permission::CLASSES_GERER,
                Permission::ELEVES_GERER,
                Permission::PEDAGOGIE_GERER,
                Permission::NOTES_SAISIR,
                Permission::VIE_SCOLAIRE_GERER,
                Permission::DASHBOARD_DIRECTEUR,
                Permission::DASHBOARD_ENSEIGNANT,
            ],

            Role::SURVEILLANT => [
                Permission::ELEVES_GERER,
                Permission::VIE_SCOLAIRE_GERER,
                Permission::DISCIPLINE_GERER,
                Permission::DOCUMENTS_GERER,
                Permission::DASHBOARD_DIRECTEUR,
            ],

            Role::SURVEILLANT_ADJOINT => [
                Permission::VIE_SCOLAIRE_GERER,
                Permission::DISCIPLINE_GERER,
                Permission::DASHBOARD_DIRECTEUR,
            ],

            Role::PREFET_DISCIPLINE => [
                Permission::VIE_SCOLAIRE_GERER,
                Permission::DISCIPLINE_GERER,
                Permission::DASHBOARD_DIRECTEUR,
            ],

            Role::ENSEIGNANT => [
                Permission::NOTES_SAISIR,
                Permission::VIE_SCOLAIRE_GERER,
                Permission::DASHBOARD_ENSEIGNANT,
            ],

            Role::PARENT => [
                Permission::DASHBOARD_PARENT,
            ],

            Role::ELEVE => [
                Permission::DASHBOARD_ELEVE,
            ],
        };
    }

    /**
     * Retourne la liste des permissions effectives (chaînes) pour un utilisateur,
     * en combinant les permissions par défaut de son rôle et ses éventuelles surcharges `permissions_custom`.
     *
     * @return list<string>
     */
    public function permissionsEffectives(User $user): array
    {
        $role = $user->role instanceof Role
            ? $user->role
            : Role::tryFrom((string) $user->role);

        if (! $role) {
            return [];
        }

        $defaults = array_map(
            static fn (Permission $p): string => $p->value,
            $this->permissionsPourRole($role)
        );

        $custom = $user->permissions_custom;

        if (! is_array($custom) || $custom === []) {
            return array_values(array_unique($defaults));
        }

        // Format { "grant": [...], "revoke": [...] }
        if (array_key_exists('grant', $custom) || array_key_exists('revoke', $custom)) {
            $grants = is_array($custom['grant'] ?? null) ? $custom['grant'] : [];
            $revokes = is_array($custom['revoke'] ?? null) ? $custom['revoke'] : [];

            $merged = array_merge($defaults, $grants);
            $filtered = array_diff($merged, $revokes);

            return array_values(array_unique(array_filter(
                $filtered,
                static fn ($p): bool => is_string($p) && Permission::tryFrom($p) !== null
            )));
        }

        // Format liste explicite de permissions
        return array_values(array_unique(array_filter(
            $custom,
            static fn ($p): bool => is_string($p) && Permission::tryFrom($p) !== null
        )));
    }

    /**
     * Vérifie si l'utilisateur possède AU MOINS UNE des permissions demandées.
     */
    public function possedePermission(User $user, Permission|string ...$permissions): bool
    {
        if ($user->hasRole(Role::ADMIN)) {
            return true;
        }

        $effectives = $this->permissionsEffectives($user);

        foreach ($permissions as $permission) {
            $value = $permission instanceof Permission ? $permission->value : trim($permission);
            if (in_array($value, $effectives, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Retourne la matrice complète des rôles et permissions pour l'interface de gestion.
     *
     * @return array<string, mixed>
     */
    public function matriceComplete(): array
    {
        $roles = [];
        foreach (Role::cases() as $role) {
            $roles[] = [
                'code' => $role->value,
                'label' => $role->label(),
                'encadrement' => in_array($role, Role::rolesEncadrement(), true),
                'permissions' => array_map(
                    static fn (Permission $p): string => $p->value,
                    $this->permissionsPourRole($role)
                ),
            ];
        }

        $permissions = array_map(
            static fn (Permission $p): array => [
                'code' => $p->value,
                'label' => $p->label(),
            ],
            Permission::cases()
        );

        return [
            'roles' => $roles,
            'permissions' => $permissions,
        ];
    }
}
