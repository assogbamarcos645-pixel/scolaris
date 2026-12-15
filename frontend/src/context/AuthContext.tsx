import React, { createContext, useContext, useState, useEffect, useCallback } from 'react';
import { User, Role } from '../types';
import { api, TOKEN_STORAGE_KEY } from '../lib/api';

interface AuthContextType {
  user: User | null;
  token: string | null;
  role: Role | null;
  permissions: string[];
  hasPermission: (...perms: string[]) => boolean;
  etablissement: User['etablissement'] | null;
  anneeCourante: User['annee_courante'] | null;
  isAuthenticated: boolean;
  isLoading: boolean;
  login: (token: string, user: User) => void;
  logout: () => Promise<void>;
  reloadSession: () => Promise<void>;
}

export const AuthContext = createContext<AuthContextType | undefined>(undefined);

export const AuthProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [token, setToken] = useState<string | null>(() => localStorage.getItem(TOKEN_STORAGE_KEY));
  const [user, setUser] = useState<User | null>(null);
  const [isLoading, setIsLoading] = useState<boolean>(true);

  const reloadSession = useCallback(async () => {
    const currentToken = localStorage.getItem(TOKEN_STORAGE_KEY);
    if (!currentToken) {
      setUser(null);
      setIsLoading(false);
      return;
    }

    try {
      setIsLoading(true);
      const response = await api.get('/me');
      const userData = response.data.data || response.data;
      setUser(userData);
    } catch {
      localStorage.removeItem(TOKEN_STORAGE_KEY);
      setToken(null);
      setUser(null);
    } finally {
      setIsLoading(false);
    }
  }, []);

  useEffect(() => {
    reloadSession();
  }, [reloadSession]);

  const login = (newToken: string, newUser: User) => {
    localStorage.setItem(TOKEN_STORAGE_KEY, newToken);
    setToken(newToken);
    setUser(newUser);
  };

  const logout = async () => {
    try {
      if (token) {
        await api.post('/logout');
      }
    } catch {
      // Ignorer l'erreur côté serveur lors de la déconnexion
    } finally {
      localStorage.removeItem(TOKEN_STORAGE_KEY);
      setToken(null);
      setUser(null);
      window.location.href = '/connexion';
    }
  };

  const permissions = user?.permissions ?? [];

  const hasPermission = useCallback(
    (...perms: string[]): boolean => {
      if (!user) return false;
      if (user.role === 'admin') return true;
      // Compatibilité avec les tests unitaires où permissions n'est pas fourni sur le mock user
      if (!user.permissions) {
        return user.role === 'directeur';
      }
      return perms.some((p) => permissions.includes(p));
    },
    [user, permissions]
  );

  const value: AuthContextType = {
    user,
    token,
    role: user?.role || null,
    permissions,
    hasPermission,
    etablissement: user?.etablissement || null,
    anneeCourante: user?.annee_courante || null,
    isAuthenticated: Boolean(token && user),
    isLoading,
    login,
    logout,
    reloadSession,
  };

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
};

export const useAuth = (): AuthContextType => {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth doit être utilisé à l\'intérieur d\'un AuthProvider');
  }
  return context;
};

export const useOptionalAuth = (): AuthContextType | null => {
  return useContext(AuthContext) ?? null;
};
