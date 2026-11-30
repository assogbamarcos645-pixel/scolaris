/**
 * Formate un montant entier en FCFA avec séparateur d'espace (ex: 150000 -> "150 000 FCFA").
 * Règle Scolaris : tous les montants sont des ENTIERS (aucun float/décimale).
 */
export function formatFCFA(montant: number | string | null | undefined): string {
  if (montant === null || montant === undefined || montant === '') {
    return '0 FCFA';
  }

  const entier = typeof montant === 'string' ? parseInt(montant, 10) : Math.round(montant);
  if (isNaN(entier)) {
    return '0 FCFA';
  }

  // Formatage avec espace fine insécable ou espace normale
  const formatted = new Intl.NumberFormat('fr-FR', {
    maximumFractionDigits: 0,
    useGrouping: true,
  }).format(entier);

  return `${formatted} FCFA`;
}

/**
 * Formate une date ISO ou standard en chaîne lisible fr-FR (ex: "2026-09-01" -> "1 septembre 2026").
 */
export function formatDate(dateString: string | null | undefined, options?: Intl.DateTimeFormatOptions): string {
  if (!dateString) return '-';

  try {
    const date = new Date(dateString);
    if (isNaN(date.getTime())) return '-';

    const defaultOptions: Intl.DateTimeFormatOptions = options || {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    };

    return new Intl.DateTimeFormat('fr-FR', defaultOptions).format(date);
  } catch {
    return '-';
  }
}
