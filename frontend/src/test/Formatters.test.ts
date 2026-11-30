import { describe, it, expect } from 'vitest';
import { formatFCFA, formatDate } from '../utils/formatters';

describe('Utilitaires formatFCFA et formatDate', () => {
  describe('formatFCFA', () => {
    it('formate correctement les entiers en FCFA sans décimale', () => {
      const res = formatFCFA(150000);
      // Remplace l'espace insécable éventuelle par un espace classique pour la comparaison
      const normalise = res.replace(/\s/g, ' ');
      expect(normalise).toBe('150 000 FCFA');
    });

    it('gère 0, null et undefined', () => {
      expect(formatFCFA(0)).toBe('0 FCFA');
      expect(formatFCFA(null)).toBe('0 FCFA');
      expect(formatFCFA(undefined)).toBe('0 FCFA');
      expect(formatFCFA('')).toBe('0 FCFA');
    });

    it('arrondit les flottants à l\'entier le plus proche selon la règle FCFA', () => {
      const res = formatFCFA(12500.8);
      const normalise = res.replace(/\s/g, ' ');
      expect(normalise).toBe('12 501 FCFA');
    });
  });

  describe('formatDate', () => {
    it('formate une date ISO en format français', () => {
      const res = formatDate('2026-09-01');
      expect(res).toContain('2026');
      expect(res.toLowerCase()).toContain('septembre');
    });

    it('gère les valeurs nulles ou invalides', () => {
      expect(formatDate(null)).toBe('-');
      expect(formatDate(undefined)).toBe('-');
      expect(formatDate('date-invalide')).toBe('-');
    });
  });
});
