import { describe, it, expect, vi, beforeEach } from 'vitest';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { SaisieNotesPage } from '../pages/enseignant/SaisieNotesPage';
import { AppelClassePage } from '../pages/enseignant/AppelClassePage';
import { EvaluationsPage } from '../pages/enseignant/EvaluationsPage';
import { enseignantService } from '../services/enseignantService';
import { ToastProvider } from '../components/ui/Toast';

vi.mock('../services/enseignantService', () => ({
  enseignantService: {
    getMesAffectations: vi.fn(),
    getEvaluations: vi.fn(),
    getGrilleNotes: vi.fn(),
    saisirNotesEnMasse: vi.fn(),
    validerEvaluation: vi.fn(),
    getElevesClasse: vi.fn(),
    enregistrerAppel: vi.fn(),
    getPeriodesAnneeCourante: vi.fn(),
    getSessionsExamensBlancs: vi.fn(),
    createEvaluation: vi.fn(),
  },
}));

describe('Écrans Enseignant (Tests Vitest)', () => {
  let queryClient: QueryClient;

  beforeEach(() => {
    vi.clearAllMocks();
    queryClient = new QueryClient({
      defaultOptions: { queries: { retry: false } },
    });

    (enseignantService.getMesAffectations as any).mockResolvedValue([
      {
        id: 1,
        classe_id: 10,
        matiere_id: 20,
        est_professeur_principal: true,
        classe: { id: 10, libelle: '6ème A' },
        matiere: { id: 20, libelle: 'Mathématiques', code: 'MATH' },
      },
    ]);

    (enseignantService.getEvaluations as any).mockResolvedValue({
      data: [
        {
          id: 100,
          type: 'interrogation',
          titre: 'Interro 1 Algèbre',
          bareme: 20,
          statut: 'brouillon',
          date_evaluation: '2026-10-15',
          classe: { id: 10, libelle: '6ème A' },
          matiere: { id: 20, libelle: 'Mathématiques' },
        },
      ],
    });

    (enseignantService.getGrilleNotes as any).mockResolvedValue({
      evaluation_id: 100,
      bareme: 20,
      statut: 'brouillon',
      data: [
        {
          eleve_id: 1,
          eleve: { id: 1, matricule: 'MAT001', nom: 'KOUAME', prenoms: 'Aya' },
          note: { id: 10, valeur: 14.5, absent: false, observation: 'Bon travail' },
        },
        {
          eleve_id: 2,
          eleve: { id: 2, matricule: 'MAT002', nom: 'TRAORE', prenoms: 'Moussa' },
          note: null,
        },
      ],
    });

    (enseignantService.getPeriodesAnneeCourante as any).mockResolvedValue([
      { id: 1, libelle: 'Trimestre 1' },
      { id: 2, libelle: 'Trimestre 2' },
    ]);

    (enseignantService.getSessionsExamensBlancs as any).mockResolvedValue([
      { id: 1, libelle: 'Session Février 2026', date_debut: '2026-02-10' },
    ]);

    (enseignantService.getElevesClasse as any).mockResolvedValue([
      { id: 1, matricule: 'MAT001', nom: 'KOUAME', prenoms: 'Aya' },
      { id: 2, matricule: 'MAT002', nom: 'TRAORE', prenoms: 'Moussa' },
    ]);
  });

  it('1. Saisie des notes : charge la grille, accepte la virgule et enregistre en masse', async () => {
    (enseignantService.saisirNotesEnMasse as any).mockResolvedValueOnce({
      evaluation_id: 100,
      data: [],
    });

    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <MemoryRouter initialEntries={['/enseignant/notes?evaluation_id=100']}>
            <Routes>
              <Route path="/enseignant/notes" element={<SaisieNotesPage />} />
            </Routes>
          </MemoryRouter>
        </ToastProvider>
      </QueryClientProvider>
    );

    // Vérifier l'affichage de la grille
    await waitFor(() => {
      expect(screen.getByText('KOUAME Aya')).toBeInTheDocument();
      expect(screen.getByText('TRAORE Moussa')).toBeInTheDocument();
    });

    // Les inputs de note
    const inputs = screen.getAllByPlaceholderText('Note');
    expect(inputs).toHaveLength(2);

    // Modifier la note de Moussa avec une virgule (ex: 12,5)
    fireEvent.change(inputs[1], { target: { value: '12,5' } });

    // Enregistrer en lot
    const saveButtons = screen.getAllByRole('button', { name: /Enregistrer en lot/i });
    fireEvent.click(saveButtons[0]);

    await waitFor(() => {
      expect(enseignantService.saisirNotesEnMasse).toHaveBeenCalledWith(
        100,
        expect.objectContaining({
          notes: expect.arrayContaining([
            expect.objectContaining({ eleve_id: 1, valeur: 14.5, absent: false }),
            expect.objectContaining({ eleve_id: 2, valeur: 12.5, absent: false }),
          ]),
        })
      );
    });
  });

  it('2. Saisie des notes : valide que la note ne dépasse pas le barème sur 20', async () => {
    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <MemoryRouter initialEntries={['/enseignant/notes?evaluation_id=100']}>
            <Routes>
              <Route path="/enseignant/notes" element={<SaisieNotesPage />} />
            </Routes>
          </MemoryRouter>
        </ToastProvider>
      </QueryClientProvider>
    );

    await waitFor(() => {
      expect(screen.getByText('KOUAME Aya')).toBeInTheDocument();
    });

    const inputs = screen.getAllByPlaceholderText('Note');
    // Note supérieure au barème 20
    fireEvent.change(inputs[1], { target: { value: '25' } });

    await waitFor(() => {
      expect(screen.getByText(/La note doit être comprise entre 0 et 20/i)).toBeInTheDocument();
    });
  });

  it('3. Saisie des notes : permet de marquer un élève absent', async () => {
    (enseignantService.saisirNotesEnMasse as any).mockResolvedValueOnce({
      evaluation_id: 100,
      data: [],
    });

    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <MemoryRouter initialEntries={['/enseignant/notes?evaluation_id=100']}>
            <Routes>
              <Route path="/enseignant/notes" element={<SaisieNotesPage />} />
            </Routes>
          </MemoryRouter>
        </ToastProvider>
      </QueryClientProvider>
    );

    await waitFor(() => {
      expect(screen.getByText('KOUAME Aya')).toBeInTheDocument();
    });

    // Checkbox absent pour Moussa (2e élève)
    const checkboxes = screen.getAllByRole('checkbox');
    fireEvent.click(checkboxes[1]);

    const saveButtons = screen.getAllByRole('button', { name: /Enregistrer en lot/i });
    fireEvent.click(saveButtons[0]);

    await waitFor(() => {
      expect(enseignantService.saisirNotesEnMasse).toHaveBeenCalledWith(
        100,
        expect.objectContaining({
          notes: expect.arrayContaining([
            expect.objectContaining({ eleve_id: 2, valeur: null, absent: true }),
          ]),
        })
      );
    });
  });

  it('4. Appel de classe : enregistre les absences et retards en lot', async () => {
    (enseignantService.enregistrerAppel as any).mockResolvedValueOnce({ success: true });

    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <MemoryRouter initialEntries={['/enseignant/appel?classe_id=10']}>
            <Routes>
              <Route path="/enseignant/appel" element={<AppelClassePage />} />
            </Routes>
          </MemoryRouter>
        </ToastProvider>
      </QueryClientProvider>
    );

    await waitFor(() => {
      expect(screen.getByText('KOUAME Aya')).toBeInTheDocument();
      expect(screen.getByText('TRAORE Moussa')).toBeInTheDocument();
    });

    // Marquer Aya absente et Moussa en retard
    const absentButtons = screen.getAllByRole('button', { name: 'Absent' });
    const retardButtons = screen.getAllByRole('button', { name: 'Retard' });

    fireEvent.click(absentButtons[0]); // Aya absente
    fireEvent.click(retardButtons[1]); // Moussa en retard

    // Bouton enregistrer l'appel
    const saveButtons = screen.getAllByRole('button', { name: /Enregistrer l'appel/i });
    fireEvent.click(saveButtons[0]);

    await waitFor(() => {
      expect(enseignantService.enregistrerAppel).toHaveBeenCalledWith(
        10,
        expect.objectContaining({
          absences: expect.arrayContaining([
            expect.objectContaining({ eleve_id: 1, type: 'absence' }),
            expect.objectContaining({ eleve_id: 2, type: 'retard', duree_minutes: 15 }),
          ]),
        })
      );
    });
  });

  it('5. Évaluations : affiche la liste et valide une évaluation', async () => {
    window.confirm = vi.fn().mockReturnValue(true);
    (enseignantService.validerEvaluation as any).mockResolvedValueOnce({
      id: 100,
      statut: 'validee',
    });

    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <MemoryRouter initialEntries={['/enseignant/evaluations']}>
            <Routes>
              <Route path="/enseignant/evaluations" element={<EvaluationsPage />} />
            </Routes>
          </MemoryRouter>
        </ToastProvider>
      </QueryClientProvider>
    );

    await waitFor(() => {
      expect(screen.getByText('Interro 1 Algèbre')).toBeInTheDocument();
      expect(screen.getByRole('button', { name: /Valider/i })).toBeInTheDocument();
    });

    fireEvent.click(screen.getByRole('button', { name: /Valider/i }));

    await waitFor(() => {
      expect(enseignantService.validerEvaluation).toHaveBeenCalledWith(100);
    });
  });
});
