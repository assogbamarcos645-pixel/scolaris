import axios, { AxiosError, InternalAxiosRequestConfig } from 'axios';
import { ApiErrorResponse } from '../types';

export const TOKEN_STORAGE_KEY = 'scolaris_token';

const defaultBaseUrl = import.meta.env.PROD
  ? 'https://scolaris-5iox.onrender.com/api'
  : 'http://localhost:8000/api';

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || defaultBaseUrl,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

// Intercepteur de requête : injection du token Sanctum
api.interceptors.request.use(
  (config: InternalAxiosRequestConfig) => {
    const token = localStorage.getItem(TOKEN_STORAGE_KEY);
    if (token && config.headers) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => Promise.reject(error)
);

// Intercepteur de réponse : gestion 401 et normalisation des erreurs 422 en français
api.interceptors.response.use(
  (response) => response,
  (error: AxiosError<ApiErrorResponse>) => {
    if (error.response) {
      const status = error.response.status;

      // 401 : Session expirée ou invalide
      if (status === 401) {
        localStorage.removeItem(TOKEN_STORAGE_KEY);
        // Éviter boucle infinie si déjà sur /connexion
        if (typeof window !== 'undefined' && !window.location.pathname.includes('/connexion')) {
          window.location.href = '/connexion';
        }
      }

      // 422 : Normalisation des erreurs de validation Laravel
      if (status === 422 && error.response.data) {
        const data = error.response.data;
        const validationErrors = data.errors;
        let message = data.message || 'Données fournies invalides.';

        if (validationErrors && Object.keys(validationErrors).length > 0) {
          const firstKey = Object.keys(validationErrors)[0];
          const firstErrorList = validationErrors[firstKey];
          if (Array.isArray(firstErrorList) && firstErrorList.length > 0) {
            message = firstErrorList[0];
          }
        }

        // On enrichit l'objet error avec un message normalisé clair
        error.message = message;
      } else if (status === 403) {
        error.message = error.response.data?.message || 'Accès interdit. Vos privilèges sont insuffisants.';
      } else if (status === 404) {
        error.message = error.response.data?.message || 'Ressource introuvable.';
      } else if (status >= 500) {
        error.message = 'Une erreur interne est survenue sur le serveur. Veuillez réessayer ultérieurement.';
      }
    } else if (error.request) {
      error.message = 'Impossible de contacter le serveur. Vérifiez votre connexion réseau.';
    }

    return Promise.reject(error);
  }
);
