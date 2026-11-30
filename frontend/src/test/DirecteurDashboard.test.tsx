import { describe, it, expect, vi, beforeEach } from 'vitest';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { DirecteurDashboardPage } from '../pages/dashboards/DirecteurDashboardPage';
import { directeurService } from '../services/directeurService';
import { ToastProvider } from '../components/ui/Toast';

vi.mock('../services/directeurService', () => ({
  directeurService: {
    getSynthese: vi.fn(),
    exportPdf: vi.fn(),
    exportCsv: vi.fn(),
  },
}));

// Mock ResizeObserver pour Recharts en environnement JSDOM
(globalThis as any).ResizeObserver = class ResizeObserver {
  observe() {}
  unobserve() {}
  disconnect() {}
};

describe('Tableau de Bord Directeur (DirecteurDashboardPage)', () => {
  let queryClient: QueryClient;

  const mockSyntheseData = {
    message: 'Succès',
    data: {
      effectifs: {
        total_actifs: 142,
        par_sexe: { masculin: 80, feminin: 62, taux_feminin: 43.66 },
        par_niveau: [{ niveau_id: 1, libelle: '6ème', total: 60, pourcentage: 42.25 }],
        par_classe: [{ classe_id: 1, libelle: '6ème A', total: 30 }],
        evolution_annee_precedente: null,
      },
      academique: {
        moyenne_generale_etablissement: 12.85,
        taux_reussite_global: 78.5,
        par_classe: [
          {
            classe_id: 1,
            libelle: '6ème A',
            effectif: 30,
            effectif_evalue: 30,
            moyenne_generale: 13.2,
            taux_reussite: 80.0,
          },
        ],
        par_matiere: [{ matiere_id: 1, libelle: 'Maths', code: 'MATHS', moyenne: 11.5 }],
        top_5_classes: [],
        bas_5_classes: [],
      },
      assiduite: {
        total_absences: 45,
        total_absences_non_justifiees: 12,
        taux_absenteisme: 26.67,
        eleves_seuil_franchi_count: 2,
        seuil_etablissement: 3,
        cumul_par_classe: [],
        top_10_eleves_absents: [],
      },
      finances: {
        total_attendu: 15000000,
        total_encaisse: 12000000,
        reste_a_recouvrer: 3000000,
        taux_recouvrement: 80.0,
        eleves_en_impaye_count: 5,
        par_classe: [],
        encaissements_30_derniers_jours: [{ date: '2026-11-20', montant: 500000 }],
      },
      bulletins: {
        total_bulletins: 142,
        total_brouillon: 10,
        total_valide: 30,
        total_publie: 102,
        taux_publication: 71.83,
      },
      notifications_recentes: [],
    },
    meta: {
      genere_le: '2026-11-30T01:00:00Z',
    },
  };

  beforeEach(() => {
    vi.clearAllMocks();
    queryClient = new QueryClient({
      defaultOptions: { queries: { retry: false } },
    });
  });

  it('affiche les indicateurs clés et l\'horodatage meta.genere_le', async () => {
    (directeurService.getSynthese as any).mockResolvedValueOnce(mockSyntheseData);

    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <DirecteurDashboardPage />
        </ToastProvider>
      </QueryClientProvider>
    );

    await waitFor(() => {
      expect(screen.getByText('Tableau de Bord Directeur')).toBeInTheDocument();
      expect(screen.getByText('142')).toBeInTheDocument(); // Inscrits actifs
      expect(screen.getByText('12.85 / 20')).toBeInTheDocument(); // Moyenne
      expect(screen.getByText('80 %')).toBeInTheDocument(); // Recouvrement
      expect(screen.getByText(/Données générées le/i)).toBeInTheDocument();
    });
  });

  it('déclenche l\'actualisation forcée via le bouton Actualiser (?rafraichir=1)', async () => {
    (directeurService.getSynthese as any).mockResolvedValue(mockSyntheseData);

    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <DirecteurDashboardPage />
        </ToastProvider>
      </QueryClientProvider>
    );

    await waitFor(() => {
      expect(screen.getByRole('button', { name: /Actualiser/i })).toBeInTheDocument();
    });

    fireEvent.click(screen.getByRole('button', { name: /Actualiser/i }));

    await waitFor(() => {
      expect(directeurService.getSynthese).toHaveBeenCalledWith(true);
    });
  });

  it('déclenche l\'export PDF et CSV', async () => {
    (directeurService.getSynthese as any).mockResolvedValue(mockSyntheseData);
    (directeurService.exportPdf as any).mockResolvedValueOnce({});
    (directeurService.exportCsv as any).mockResolvedValueOnce({});

    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <DirecteurDashboardPage />
        </ToastProvider>
      </QueryClientProvider>
    );

    await waitFor(() => {
      expect(screen.getByRole('button', { name: /Export PDF A4/i })).toBeInTheDocument();
    });

    // Test Export PDF
    fireEvent.click(screen.getByRole('button', { name: /Export PDF A4/i }));
    await waitFor(() => {
      expect(directeurService.exportPdf).toHaveBeenCalled();
    });

    // Test Export CSV Effectifs
    fireEvent.click(screen.getByTitle('Exporter les effectifs en CSV'));
    await waitFor(() => {
      expect(directeurService.exportCsv).toHaveBeenCalledWith('effectifs');
    });
  });
});
