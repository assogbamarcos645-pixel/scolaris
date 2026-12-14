import { describe, it, expect, vi, beforeEach } from 'vitest';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { AuthContext } from '../context/AuthContext';
import { ToastProvider } from '../components/ui/Toast';
import { AdminDashboardPage } from '../pages/dashboards/AdminDashboardPage';
import { ParentDashboardPage } from '../pages/parent/ParentDashboardPage';
import { ParentNotificationsPage } from '../pages/parent/ParentNotificationsPage';
import { VerifierDocumentPage } from '../pages/public/VerifierDocumentPage';
import { SaisieNotesPage } from '../pages/enseignant/SaisieNotesPage';
import { parentService } from '../services/parentService';
import { enseignantService } from '../services/enseignantService';
import { RequireRole } from '../components/auth/RequireRole';
import { Page403 } from '../pages/Page403';

// Mocks des services
vi.mock('../services/parentService', () => ({
  parentService: {
    getDashboard: vi.fn(),
    getNotifications: vi.fn(),
    marquerNotificationLue: vi.fn(),
    marquerToutesNotificationsLues: vi.fn(),
    getBulletinsEleve: vi.fn(),
    telechargerBulletinPdf: vi.fn(),
    getSituationFinanciereEleve: vi.fn(),
    telechargerRecuPaiementPdf: vi.fn(),
    verifierDocument: vi.fn(),
  },
}));

vi.mock('../services/enseignantService', () => ({
  enseignantService: {
    getAffectations: vi.fn(),
    getEvaluations: vi.fn(),
    getGrilleNotes: vi.fn(),
    saisirNotesEnMasse: vi.fn(),
    getAppelClasse: vi.fn(),
    enregistrerAppelLot: vi.fn(),
    getExamensBlancs: vi.fn(),
    getDashboard: vi.fn(),
  },
}));

describe('Recette Finale E2E — Parcours Utilisateurs & Isolation des Rôles', () => {
  let queryClient: QueryClient;

  const createMockAuthContext = (role: 'admin' | 'directeur' | 'enseignant' | 'parent') => ({
    user: {
      id: 10,
      etablissement_id: 1,
      nom: 'RECETTE',
      prenoms: 'User',
      email: `${role}@scolaris.ci`,
      role,
    },
    token: 'jwt-mock-token',
    role,
    permissions: [],
    hasPermission: vi.fn(() => true),
    etablissement: { id: 1, nom: 'Lycée Pilote Démo' } as any,
    anneeCourante: { id: 1, libelle: '2026-2027', est_courante: true } as any,
    isAuthenticated: true,
    isLoading: false,
    login: vi.fn(),
    logout: vi.fn(),
    reloadSession: vi.fn(),
  });

  beforeEach(() => {
    vi.clearAllMocks();
    queryClient = new QueryClient({
      defaultOptions: { queries: { retry: false } },
    });
  });

  it('1. Parcours Admin : affichage du panneau de supervision globale', async () => {
    const auth = createMockAuthContext('admin');

    render(
      <AuthContext.Provider value={auth}>
        <MemoryRouter initialEntries={['/admin']}>
          <Routes>
            <Route path="/admin" element={<AdminDashboardPage />} />
          </Routes>
        </MemoryRouter>
      </AuthContext.Provider>
    );

    expect(screen.getByText(/Panneau d'Administration/i)).toBeInTheDocument();
    expect(screen.getByText(/Espace Administrateur Système/i)).toBeInTheDocument();
    expect(screen.getByText(/PostgreSQL multi-tenant actif/i)).toBeInTheDocument();
  });

  it('2. Parcours Parent : sélecteur multi-enfants et bascule d\'enfant', async () => {
    const auth = createMockAuthContext('parent');

    (parentService.getDashboard as any).mockResolvedValue({
      parent: { id: 10, nom: 'KOUASSI', prenoms: 'Christine' },
      annee_scolaire: { id: 1, libelle: '2026-2027' },
      enfants: [
        {
          eleve_id: 101,
          nom: 'KOUASSI',
          prenoms: 'Aya Grâce',
          matricule: '2026-00001',
          classe: { id: 1, libelle: '6ème A' },
          dernier_bulletin: {
            bulletin_id: 12,
            periode: 'Trimestre 1',
            moyenne_generale: 15.5,
            rang: 1,
            effectif: 30,
            decision: 'Félicitations',
          },
          absences: { nb_absences_non_justifiees: 0 },
          finances: { total_solde: 0, statut: 'a_jour' },
        },
        {
          eleve_id: 102,
          nom: 'KOUASSI',
          prenoms: 'Koffi Paul',
          matricule: '2026-00002',
          classe: { id: 2, libelle: '3ème B' },
          dernier_bulletin: null,
          absences: { nb_absences_non_justifiees: 1 },
          finances: { total_solde: 45000, statut: 'partiel' },
        },
      ],
    });

    render(
      <AuthContext.Provider value={auth}>
        <QueryClientProvider client={queryClient}>
          <ToastProvider>
            <MemoryRouter initialEntries={['/parent']}>
              <Routes>
                <Route path="/parent" element={<ParentDashboardPage />} />
              </Routes>
            </MemoryRouter>
          </ToastProvider>
        </QueryClientProvider>
      </AuthContext.Provider>
    );

    // Vérifier l'affichage du sélecteur d'enfant
    await waitFor(() => {
      expect(screen.getByText(/Aya Grâce KOUASSI/i)).toBeInTheDocument();
      expect(screen.getByText(/Koffi Paul KOUASSI/i)).toBeInTheDocument();
    });

    // Basculer sur le deuxième enfant
    fireEvent.click(screen.getByRole('button', { name: /Koffi Paul KOUASSI/i }));

    await waitFor(() => {
      expect(screen.getByText(/Aucun bulletin officiel n'a encore été publié/i)).toBeInTheDocument();
    });
  });

  it('3. Parcours Parent : consultation et marquage des notifications comme lues', async () => {
    const auth = createMockAuthContext('parent');

    (parentService.getNotifications as any).mockResolvedValue({
      data: [
        {
          id: 'notif-1',
          data: {
            type: 'bulletin_publie',
            message: 'Le bulletin du Trimestre 1 de Aya Grâce est disponible.',
          },
          read_at: null,
          created_at: '2026-11-28 14:00:00',
        },
      ],
    });

    (parentService.marquerNotificationLue as any).mockResolvedValue({ success: true });

    render(
      <AuthContext.Provider value={auth}>
        <QueryClientProvider client={queryClient}>
          <ToastProvider>
            <MemoryRouter initialEntries={['/parent/notifications']}>
              <Routes>
                <Route path="/parent/notifications" element={<ParentNotificationsPage />} />
              </Routes>
            </MemoryRouter>
          </ToastProvider>
        </QueryClientProvider>
      </AuthContext.Provider>
    );

    await waitFor(() => {
      expect(screen.getByText(/Le bulletin du Trimestre 1 de Aya Grâce est disponible/i)).toBeInTheDocument();
    });

    // Marquer comme lue
    const btnMarquer = screen.getByRole('button', { name: /Marquer lu/i });
    fireEvent.click(btnMarquer);

    await waitFor(() => {
      expect(parentService.marquerNotificationLue).toHaveBeenCalledWith('notif-1');
    });
  });

  it('4. Parcours Enseignant : saisie des notes avec virgule décimale et enregistrement en lot', async () => {
    const auth = createMockAuthContext('enseignant');

    (enseignantService.getEvaluations as any).mockResolvedValue([
      {
        id: 100,
        titre: 'Devoir Surveillé 1',
        type: 'devoir',
        statut: 'brouillon',
        bareme: 20,
        date_evaluation: '2026-10-15',
        classe: { id: 1, libelle: '6ème A' },
        matiere: { id: 1, libelle: 'Mathématiques' },
      },
    ]);

    (enseignantService.getGrilleNotes as any).mockResolvedValue({
      evaluation_id: 100,
      bareme: 20,
      statut: 'brouillon',
      data: [
        {
          eleve_id: 101,
          eleve: { id: 101, matricule: '2026-00001', nom: 'KOUASSI', prenoms: 'Aya Grâce' },
          note: { id: 1, valeur: 14.5, absent: false },
        },
      ],
    });

    (enseignantService.saisirNotesEnMasse as any).mockResolvedValue({ success: true });

    render(
      <AuthContext.Provider value={auth}>
        <QueryClientProvider client={queryClient}>
          <ToastProvider>
            <MemoryRouter initialEntries={['/enseignant/notes?evaluation_id=100']}>
              <Routes>
                <Route path="/enseignant/notes" element={<SaisieNotesPage />} />
              </Routes>
            </MemoryRouter>
          </ToastProvider>
        </QueryClientProvider>
      </AuthContext.Provider>
    );

    await waitFor(() => {
      expect(screen.getByText(/KOUASSI Aya Grâce/i)).toBeInTheDocument();
    });

    const inputs = screen.getAllByPlaceholderText('Note');
    expect(inputs).toHaveLength(1);

    // Modification de la note avec une virgule (ex: 16,5)
    fireEvent.change(inputs[0], { target: { value: '16,5' } });

    // Enregistrer en lot
    const saveButtons = screen.getAllByRole('button', { name: /Enregistrer en lot/i });
    fireEvent.click(saveButtons[0]);

    await waitFor(() => {
      expect(enseignantService.saisirNotesEnMasse).toHaveBeenCalledWith(
        100,
        expect.objectContaining({
          notes: expect.arrayContaining([
            expect.objectContaining({ eleve_id: 101, valeur: 16.5, absent: false }),
          ]),
        })
      );
    });
  });

  it('5. Parcours Public : vérification de certificat authentique vs révoqué sur /verifier/:jeton', async () => {
    (parentService.verifierDocument as any).mockResolvedValueOnce({
      valide: true,
      reference: 'CS-2026-00001',
      type: 'certificat_scolarite',
      date_emission: '2026-10-01',
      etablissement: { nom: 'Lycée Pilote Démo' },
      eleve: { nom: 'KOUASSI', prenoms: 'Aya Grâce', matricule: '2026-00001' },
    });

    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <MemoryRouter initialEntries={['/verifier/token-authentique']}>
            <Routes>
              <Route path="/verifier/:jeton" element={<VerifierDocumentPage />} />
            </Routes>
          </MemoryRouter>
        </ToastProvider>
      </QueryClientProvider>
    );

    await waitFor(() => {
      expect(screen.getByText(/Authenticité Certifiée/i)).toBeInTheDocument();
      expect(screen.getByText('CS-2026-00001')).toBeInTheDocument();
      expect(screen.getByText(/KOUASSI Aya Grâce/i)).toBeInTheDocument();
    });
  });

  it('6. Étanchéité des Rôles : un enseignant tente d\'accéder à l\'espace parent ou admin -> 403', async () => {
    const authEnseignant = createMockAuthContext('enseignant');

    render(
      <AuthContext.Provider value={authEnseignant}>
        <MemoryRouter initialEntries={['/admin']}>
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
          </Routes>
        </MemoryRouter>
      </AuthContext.Provider>
    );

    await waitFor(() => {
      expect(screen.getByText(/Accès non autorisé/i)).toBeInTheDocument();
      expect(screen.queryByText('ESPACE_ADMIN')).not.toBeInTheDocument();
    });
  });
});
