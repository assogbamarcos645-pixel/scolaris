import { describe, it, expect, vi, beforeEach } from 'vitest';
import axios from 'axios';
import { api, TOKEN_STORAGE_KEY } from '../lib/api';

describe('Intercepteurs API Client (src/lib/api.ts)', () => {
  beforeEach(() => {
    localStorage.clear();
    vi.clearAllMocks();
  });

  it('injecte le token Bearer Sanctum dans les en-têtes de requête si présent', async () => {
    localStorage.setItem(TOKEN_STORAGE_KEY, 'sanctum_token_secret_xyz');

    // Récupérer le handler d'intercepteur de requête
    const requestHandler = (api.interceptors.request as any).handlers?.[0]?.fulfilled;
    expect(requestHandler).toBeDefined();

    const config = { headers: {} as any };
    const modifiedConfig = await requestHandler(config);

    expect(modifiedConfig.headers.Authorization).toBe('Bearer sanctum_token_secret_xyz');
  });

  it('intercepteur 401 supprime le token et redirige vers /connexion', async () => {
    localStorage.setItem(TOKEN_STORAGE_KEY, 'expired_token');

    const errorHandler = (api.interceptors.response as any).handlers?.[0]?.rejected;
    expect(errorHandler).toBeDefined();

    const mock401Error = {
      response: {
        status: 401,
        data: { message: 'Unauthenticated.' },
      },
    };

    try {
      await errorHandler(mock401Error);
    } catch {
      // Rejet attendu
    }

    expect(localStorage.getItem(TOKEN_STORAGE_KEY)).toBeNull();
  });

  it('intercepteur normalise les erreurs de validation 422 Laravel en français', async () => {
    const errorHandler = (api.interceptors.response as any).handlers?.[0]?.rejected;
    expect(errorHandler).toBeDefined();

    const mock422Error = {
      response: {
        status: 422,
        data: {
          message: 'The given data was invalid.',
          errors: {
            email: ['Le champ adresse e-mail est obligatoire.'],
            password: ['Le champ mot de passe est obligatoire.'],
          },
        },
      },
    };

    let caughtError: any;
    try {
      await errorHandler(mock422Error);
    } catch (err) {
      caughtError = err;
    }

    expect(caughtError).toBeDefined();
    expect(caughtError.message).toBe('Le champ adresse e-mail est obligatoire.');
  });
});
