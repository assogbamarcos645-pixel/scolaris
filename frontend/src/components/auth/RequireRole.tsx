import React from 'react';
import { Navigate, useLocation } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { Role, ROLES_ENCADREMENT } from '../../types';
import { Spinner } from '../ui/Spinner';

interface RequireRoleProps {
  roles: Role[];
  children: React.ReactNode;
}

export const RequireRole: React.FC<RequireRoleProps> = ({ roles, children }) => {
  const { user, isAuthenticated, isLoading } = useAuth();
  const location = useLocation();

  if (isLoading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-50">
        <Spinner size="lg" label="Vérification de la session..." />
      </div>
    );
  }

  if (!isAuthenticated || !user) {
    return <Navigate to="/connexion" state={{ from: location }} replace />;
  }

  if (!roles.includes(user.role)) {
    return <Navigate to="/403" replace />;
  }

  return <>{children}</>;
};

interface RequirePermissionProps {
  permissions: string[];
  children: React.ReactNode;
}

export const RequirePermission: React.FC<RequirePermissionProps> = ({ permissions, children }) => {
  const { isAuthenticated, isLoading, hasPermission } = useAuth();
  const location = useLocation();

  if (isLoading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-50">
        <Spinner size="lg" label="Vérification des droits..." />
      </div>
    );
  }

  if (!isAuthenticated) {
    return <Navigate to="/connexion" state={{ from: location }} replace />;
  }

  if (!hasPermission(...permissions)) {
    return <Navigate to="/403" replace />;
  }

  return <>{children}</>;
};

/**
 * Composant de redirection automatique vers le tableau de bord approprié selon le rôle de l'utilisateur.
 */
export const RoleRedirect: React.FC = () => {
  const { user, isAuthenticated, isLoading } = useAuth();

  if (isLoading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-50">
        <Spinner size="lg" label="Chargement de votre espace..." />
      </div>
    );
  }

  if (!isAuthenticated || !user) {
    return <Navigate to="/connexion" replace />;
  }

  if (user.role === 'admin') {
    return <Navigate to="/admin" replace />;
  }

  if (ROLES_ENCADREMENT.includes(user.role)) {
    return <Navigate to="/directeur" replace />;
  }

  if (user.role === 'enseignant') {
    return <Navigate to="/enseignant" replace />;
  }

  if (user.role === 'parent') {
    return <Navigate to="/parent" replace />;
  }

  if (user.role === 'eleve') {
    return <Navigate to="/eleve" replace />;
  }

  return <Navigate to="/connexion" replace />;
};
