import { describe, it, expect, vi, beforeEach } from 'vitest';
import { render, screen } from '@testing-library/react';
import { MemoryRouter, Routes, Route } from 'react-router-dom';
import { RequireRole } from '../components/auth/RequireRole';
import { AuthProvider, useAuth } from '../context/AuthContext';

// Mock du hook useAuth
vi.mock('../context/AuthContext', async () => {
  const actual = await vi.importActual<any>('../context/AuthContext');
  return {
    ...actual,
    useAuth: vi.fn(),
  };
});

describe('Garde de rôle (<RequireRole>)', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('affiche le contenu protégé lorsque l\'utilisateur a le rôle autorisé', () => {
    (useAuth as any).mockReturnValue({
      user: { id: 1, role: 'directeur', nom: 'KONE' },
      isAuthenticated: true,
      isLoading: false,
    });

    render(
      <MemoryRouter initialEntries={['/directeur']}>
        <Routes>
          <Route
            path="/directeur"
            element={
              <RequireRole roles={['admin', 'directeur']}>
                <div>Espace Direction Autorisé</div>
              </RequireRole>
            }
          />
        </Routes>
      </MemoryRouter>
    );

    expect(screen.getByText('Espace Direction Autorisé')).toBeInTheDocument();
  });

  it('redirige vers /403 si l\'utilisateur a un rôle non autorisé', () => {
    (useAuth as any).mockReturnValue({
      user: { id: 2, role: 'parent', nom: 'TOURE' },
      isAuthenticated: true,
      isLoading: false,
    });

    render(
      <MemoryRouter initialEntries={['/directeur']}>
        <Routes>
          <Route
            path="/directeur"
            element={
              <RequireRole roles={['admin', 'directeur']}>
                <div>Espace Direction Autorisé</div>
              </RequireRole>
            }
          />
          <Route path="/403" element={<div>403 Accès Interdit</div>} />
        </Routes>
      </MemoryRouter>
    );

    expect(screen.queryByText('Espace Direction Autorisé')).not.toBeInTheDocument();
    expect(screen.getByText('403 Accès Interdit')).toBeInTheDocument();
  });

  it('redirige vers /connexion si l\'utilisateur n\'est pas authentifié', () => {
    (useAuth as any).mockReturnValue({
      user: null,
      isAuthenticated: false,
      isLoading: false,
    });

    render(
      <MemoryRouter initialEntries={['/directeur']}>
        <Routes>
          <Route
            path="/directeur"
            element={
              <RequireRole roles={['admin', 'directeur']}>
                <div>Espace Direction Autorisé</div>
              </RequireRole>
            }
          />
          <Route path="/connexion" element={<div>Page Connexion</div>} />
        </Routes>
      </MemoryRouter>
    );

    expect(screen.queryByText('Espace Direction Autorisé')).not.toBeInTheDocument();
    expect(screen.getByText('Page Connexion')).toBeInTheDocument();
  });
});
