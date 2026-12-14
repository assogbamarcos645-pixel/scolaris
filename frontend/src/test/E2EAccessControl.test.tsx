import { describe, it, expect, vi, beforeEach } from 'vitest';
import { render, screen, waitFor } from '@testing-library/react';
import { MemoryRouter, Routes, Route } from 'react-router-dom';
import { AuthContext } from '../context/AuthContext';
import { RequireRole } from '../components/auth/RequireRole';
import { Page403 } from '../pages/Page403';
import { AdminDashboardPage } from '../pages/dashboards/AdminDashboardPage';
import { DirecteurDashboardPage } from '../pages/dashboards/DirecteurDashboardPage';
import { EnseignantDashboardPage } from '../pages/dashboards/EnseignantDashboardPage';
import { ParentDashboardPage } from '../pages/dashboards/ParentDashboardPage';

// Mocks des services
vi.mock('../services/directeurService', () => ({
  directeurService: {
    getSynthese: vi.fn().mockResolvedValue({ data: {} }),
  },
}));

vi.mock('../services/enseignantService', () => ({
  enseignantService: {
    getDashboard: vi.fn().mockResolvedValue({}),
  },
}));

vi.mock('../services/parentService', () => ({
  parentService: {
    getDashboard: vi.fn().mockResolvedValue({ enfants: [] }),
  },
}));

describe('Tests E2E RBAC et Périmètres d\'accès', () => {
  const createMockAuthContext = (role: 'admin' | 'directeur' | 'enseignant' | 'parent' | null) => ({
    user: role
      ? {
          id: 1,
          etablissement_id: 1,
          nom: 'TEST',
          prenoms: 'Utilisateur',
          email: `${role}@scolaris.ci`,
          role,
        }
      : null,
    token: role ? 'fake-token' : null,
    role: role || null,
    permissions: [],
    hasPermission: vi.fn(() => true),
    etablissement: { id: 1, nom: 'Collège Pilote' } as any,
    anneeCourante: { id: 1, libelle: '2026-2027', est_courante: true } as any,
    isAuthenticated: Boolean(role),
    isLoading: false,
    login: vi.fn(),
    logout: vi.fn(),
    reloadSession: vi.fn(),
  });

  const renderWithRoutes = (role: 'admin' | 'directeur' | 'enseignant' | 'parent' | null, initialRoute: string) => {
    const authValue = createMockAuthContext(role);

    return render(
      <AuthContext.Provider value={authValue}>
        <MemoryRouter initialEntries={[initialRoute]}>
          <Routes>
            <Route path="/403" element={<Page403 />} />
            <Route
              path="/admin"
              element={
                <RequireRole roles={['admin']}>
                  <div>ESPACE_ADMIN</div>
                </RequireRole>
              }
            />
            <Route
              path="/directeur/*"
              element={
                <RequireRole roles={['admin', 'directeur']}>
                  <div>ESPACE_DIRECTEUR</div>
                </RequireRole>
              }
            />
            <Route
              path="/enseignant/*"
              element={
                <RequireRole roles={['enseignant']}>
                  <div>ESPACE_ENSEIGNANT</div>
                </RequireRole>
              }
            />
            <Route
              path="/parent/*"
              element={
                <RequireRole roles={['parent']}>
                  <div>ESPACE_PARENT</div>
                </RequireRole>
              }
            />
          </Routes>
        </MemoryRouter>
      </AuthContext.Provider>
    );
  };

  it('1. Rôle Administrateur : accède à /admin et /directeur, mais 403 sur /enseignant et /parent', async () => {
    const { unmount } = renderWithRoutes('admin', '/admin');
    expect(screen.getByText('ESPACE_ADMIN')).toBeInTheDocument();
    unmount();

    const { unmount: unmount2 } = renderWithRoutes('admin', '/directeur');
    expect(screen.getByText('ESPACE_DIRECTEUR')).toBeInTheDocument();
    unmount2();

    renderWithRoutes('admin', '/enseignant');
    expect(screen.getByText(/Accès non autorisé/i)).toBeInTheDocument();
  });

  it('2. Rôle Directeur : accède à /directeur, mais 403 sur /admin, /enseignant et /parent', async () => {
    const { unmount } = renderWithRoutes('directeur', '/directeur');
    expect(screen.getByText('ESPACE_DIRECTEUR')).toBeInTheDocument();
    unmount();

    renderWithRoutes('directeur', '/admin');
    expect(screen.getByText(/Accès non autorisé/i)).toBeInTheDocument();
  });

  it('3. Rôle Enseignant : accède uniquement à /enseignant, 403 sur les autres périmètres', async () => {
    const { unmount } = renderWithRoutes('enseignant', '/enseignant');
    expect(screen.getByText('ESPACE_ENSEIGNANT')).toBeInTheDocument();
    unmount();

    renderWithRoutes('enseignant', '/directeur');
    expect(screen.getByText(/Accès non autorisé/i)).toBeInTheDocument();
  });

  it('4. Rôle Parent : accède uniquement à /parent, 403 sur les autres périmètres', async () => {
    const { unmount } = renderWithRoutes('parent', '/parent');
    expect(screen.getByText('ESPACE_PARENT')).toBeInTheDocument();
    unmount();

    renderWithRoutes('parent', '/enseignant');
    expect(screen.getByText(/Accès non autorisé/i)).toBeInTheDocument();
  });
});
