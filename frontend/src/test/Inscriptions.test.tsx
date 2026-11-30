import { describe, it, expect, vi, beforeEach } from 'vitest';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { InscriptionsPage } from '../pages/directeur/InscriptionsPage';
import { directeurService } from '../services/directeurService';
import { ToastProvider } from '../components/ui/Toast';

vi.mock('../services/directeurService', () => ({
  directeurService: {
    getClasses: vi.fn(),
    getEleves: vi.fn(),
    inscrireEleve: vi.fn(),
    changerClasse: vi.fn(),
    annulerInscription: vi.fn(),
    reinscriptionEnMasse: vi.fn(),
  },
}));

describe('Page Inscriptions (InscriptionsPage)', () => {
  let queryClient: QueryClient;

  beforeEach(() => {
    vi.clearAllMocks();
    queryClient = new QueryClient({
      defaultOptions: { queries: { retry: false } },
    });

    (directeurService.getClasses as any).mockResolvedValue([
      { id: 1, libelle: '6ème A' },
      { id: 2, libelle: '5ème B' },
    ]);

    (directeurService.getEleves as any).mockResolvedValue({
      data: [
        {
          id: 10,
          nom: 'KOUAME',
          prenoms: 'Aya',
          matricule: 'MAT-2026-00010',
          inscription_courante: { id: 100, classe: { libelle: '6ème A' }, statut: 'active' },
        },
      ],
      meta: { total: 1 },
    });
  });

  it('affiche la liste des inscriptions et permet d\'ouvrir le modal de nouvelle inscription', async () => {
    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <InscriptionsPage />
        </ToastProvider>
      </QueryClientProvider>
    );

    await waitFor(() => {
      expect(screen.getByText('Gestion des Inscriptions')).toBeInTheDocument();
      expect(screen.getByText('KOUAME Aya')).toBeInTheDocument();
      expect(screen.getByText('MAT-2026-00010')).toBeInTheDocument();
    });

    // Clic sur Nouvelle Inscription
    fireEvent.click(screen.getByRole('button', { name: /Nouvelle Inscription/i }));

    await waitFor(() => {
      expect(screen.getByText('Inscrire un élève')).toBeInTheDocument();
      expect(screen.getByRole('button', { name: /Confirmer l'inscription/i })).toBeInTheDocument();
    });
  });

  it('soumet une inscription avec succès', async () => {
    (directeurService.inscrireEleve as any).mockResolvedValueOnce({ id: 101, statut: 'active' });

    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <InscriptionsPage />
        </ToastProvider>
      </QueryClientProvider>
    );

    // Attendre le chargement initial des données
    await waitFor(() => {
      expect(screen.getByText('KOUAME Aya')).toBeInTheDocument();
    });

    fireEvent.click(screen.getByRole('button', { name: /Nouvelle Inscription/i }));

    await waitFor(() => {
      expect(screen.getByText('Inscrire un élève')).toBeInTheDocument();
    });

    // Sélectionner les valeurs
    const selectEleve = screen.getByLabelText(/Élève/i) as HTMLSelectElement;
    const selectClasse = screen.getByLabelText(/Classe Cible/i) as HTMLSelectElement;

    fireEvent.change(selectEleve, { target: { value: '10' } });
    fireEvent.change(selectClasse, { target: { value: '1' } });

    // Soumettre le formulaire
    const form = screen.getByTestId('form-inscription');
    fireEvent.submit(form);

    await waitFor(() => {
      expect(directeurService.inscrireEleve).toHaveBeenCalledWith(
        expect.objectContaining({
          eleve_id: 10,
          classe_id: 1,
        })
      );
    });
  });
});
