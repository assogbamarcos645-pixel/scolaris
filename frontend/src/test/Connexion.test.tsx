import { describe, it, expect, vi, beforeEach } from 'vitest';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import { BrowserRouter } from 'react-router-dom';
import { ConnexionPage } from '../pages/ConnexionPage';
import { AuthProvider } from '../context/AuthContext';
import { api, TOKEN_STORAGE_KEY } from '../lib/api';

vi.mock('../lib/api', () => {
  const actual = vi.importActual('../lib/api');
  return {
    ...actual,
    TOKEN_STORAGE_KEY: 'scolaris_token',
    api: {
      post: vi.fn(),
      get: vi.fn(),
      interceptors: {
        request: { use: vi.fn() },
        response: { use: vi.fn() },
      },
    },
  };
});

describe('Page de Connexion (ConnexionPage)', () => {
  beforeEach(() => {
    localStorage.clear();
    vi.clearAllMocks();
  });

  it('affiche le formulaire avec titre et slogan Scolaris', () => {
    render(
      <AuthProvider>
        <BrowserRouter>
          <ConnexionPage />
        </BrowserRouter>
      </AuthProvider>
    );

    expect(screen.getByText('Scolaris')).toBeInTheDocument();
    expect(screen.getByText('La gestion scolaire, simplement.')).toBeInTheDocument();
    expect(screen.getByLabelText(/Adresse e-mail/i)).toBeInTheDocument();
    expect(screen.getByLabelText(/Mot de passe/i)).toBeInTheDocument();
    expect(screen.getByRole('button', { name: /Se connecter/i })).toBeInTheDocument();
  });

  it('gère une connexion réussie et stocke le token', async () => {
    const mockUser = {
      id: 1,
      nom: 'KONE',
      prenoms: 'Moussa',
      email: 'directeur@ecole.ci',
      role: 'directeur',
    };

    (api.post as any).mockResolvedValueOnce({
      data: {
        token: 'test_token_12345',
        user: mockUser,
      },
    });

    render(
      <AuthProvider>
        <BrowserRouter>
          <ConnexionPage />
        </BrowserRouter>
      </AuthProvider>
    );

    fireEvent.change(screen.getByLabelText(/Adresse e-mail/i), {
      target: { value: 'directeur@ecole.ci' },
    });
    fireEvent.change(screen.getByLabelText(/Mot de passe/i), {
      target: { value: 'secret123' },
    });

    fireEvent.click(screen.getByRole('button', { name: /Se connecter/i }));

    await waitFor(() => {
      expect(api.post).toHaveBeenCalledWith('/connexion', {
        email: 'directeur@ecole.ci',
        password: 'secret123',
      });
      expect(localStorage.getItem(TOKEN_STORAGE_KEY)).toBe('test_token_12345');
    });
  });

  it('affiche un message d\'erreur lors d\'un échec de connexion (401/422)', async () => {
    (api.post as any).mockRejectedValueOnce({
      message: 'Ces identifiants ne correspondent pas à nos enregistrements.',
    });

    render(
      <AuthProvider>
        <BrowserRouter>
          <ConnexionPage />
        </BrowserRouter>
      </AuthProvider>
    );

    fireEvent.change(screen.getByLabelText(/Adresse e-mail/i), {
      target: { value: 'inconnu@ecole.ci' },
    });
    fireEvent.change(screen.getByLabelText(/Mot de passe/i), {
      target: { value: 'mauvaismdp' },
    });

    fireEvent.click(screen.getByRole('button', { name: /Se connecter/i }));

    await waitFor(() => {
      expect(
        screen.getByText('Ces identifiants ne correspondent pas à nos enregistrements.')
      ).toBeInTheDocument();
    });
  });
});
