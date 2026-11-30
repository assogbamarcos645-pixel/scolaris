import { describe, it, expect, vi, beforeEach } from 'vitest';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { ParentDashboardPage } from '../pages/parent/ParentDashboardPage';
import { ParentBulletinsPage } from '../pages/parent/ParentBulletinsPage';
import { ParentFinancesPage } from '../pages/parent/ParentFinancesPage';
import { VerifierDocumentPage } from '../pages/public/VerifierDocumentPage';
import { parentService } from '../services/parentService';
import { ToastProvider } from '../components/ui/Toast';

vi.mock('../services/parentService', () => ({
  parentService: {
    getDashboard: vi.fn(),
    getEnfant: vi.fn(),
    getBulletinsEleve: vi.fn(),
    telechargerBulletinPdf: vi.fn(),
    getAbsencesEleve: vi.fn(),
    getSituationFinanciereEleve: vi.fn(),
    telechargerRecuPaiementPdf: vi.fn(),
    getNotifications: vi.fn(),
    marquerNotificationLue: vi.fn(),
    marquerToutesNotificationsLues: vi.fn(),
    verifierDocument: vi.fn(),
  },
}));

describe('Espace Parent & Vérification Publique (Tests Vitest)', () => {
  let queryClient: QueryClient;

  const mockDashboardData = {
    parent: {
      id: 50,
      nom: 'KOUASSI',
      prenoms: 'Jean',
    },
    annee_scolaire: {
      id: 1,
      libelle: '2026-2027',
    },
    notifications_non_lues: 2,
    enfants: [
      {
        eleve_id: 101,
        matricule: 'MAT2026-001',
        nom: 'KOUASSI',
        prenoms: 'Aya',
        sexe: 'F',
        classe: { id: 1, libelle: '6ème A' },
        dernier_bulletin: {
          bulletin_id: 88,
          periode: 'Trimestre 1',
          moyenne_generale: 14.75,
          rang: 2,
          effectif: 35,
          decision: 'Tableau d\'Honneur',
          lien_pdf: '/api/bulletins/88/pdf',
        },
        absences: {
          nb_absences: 2,
          nb_absences_justifiees: 2,
          nb_absences_non_justifiees: 0,
          nb_retards: 1,
          total_heures_minutes_retard: '15min',
        },
        finances: {
          total_du: 150000,
          total_paye: 100000,
          total_solde: 50000,
          statut: 'partiel',
          prochaine_echeance: {
            date: '2026-12-15',
            montant_fcfa: 50000,
          },
        },
        evolution_moyennes: [
          { periode: 'Trimestre 1', moyenne: 14.75, rang: 2 },
        ],
        notifications: [
          {
            id: 'notif-1',
            type: 'bulletin',
            message: 'Le bulletin du Trimestre 1 de Aya est disponible.',
            lu: false,
            created_at: '2026-11-20 10:00:00',
          },
        ],
      },
      {
        eleve_id: 102,
        matricule: 'MAT2026-002',
        nom: 'KOUASSI',
        prenoms: 'Koffi',
        sexe: 'M',
        classe: { id: 2, libelle: '3ème B' },
        dernier_bulletin: null,
        absences: {
          nb_absences: 0,
          nb_absences_justifiees: 0,
          nb_absences_non_justifiees: 0,
          nb_retards: 0,
          total_heures_minutes_retard: '0h',
        },
        finances: {
          total_du: 180000,
          total_paye: 180000,
          total_solde: 0,
          statut: 'a_jour',
        },
      },
    ],
  };

  beforeEach(() => {
    vi.clearAllMocks();
    queryClient = new QueryClient({
      defaultOptions: { queries: { retry: false } },
    });

    (parentService.getDashboard as any).mockResolvedValue(mockDashboardData);
  });

  it('1. Tableau de bord parent : affiche le sélecteur multi-enfants et bascule d\'enfant', async () => {
    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <MemoryRouter initialEntries={['/parent']}>
            <Routes>
              <Route path="/parent" element={<ParentDashboardPage />} />
            </Routes>
          </MemoryRouter>
        </ToastProvider>
      </QueryClientProvider>
    );

    // Vérifier l'en-tête parent
    await waitFor(() => {
      expect(screen.getByText(/Espace Famille — Jean KOUASSI/i)).toBeInTheDocument();
      expect(screen.getByText(/Aya KOUASSI/i)).toBeInTheDocument();
      expect(screen.getByText(/Koffi KOUASSI/i)).toBeInTheDocument();
    });

    // Données d'Aya affichées par défaut
    expect(screen.getAllByText(/14.75/)[0]).toBeInTheDocument();
    expect(screen.getAllByText(/50 000 FCFA/i)[0]).toBeInTheDocument();

    // Clic pour basculer sur Koffi
    const btnKoffi = screen.getByRole('button', { name: /Koffi KOUASSI/i });
    fireEvent.click(btnKoffi);

    // Données de Koffi à jour
    await waitFor(() => {
      expect(screen.getByText(/Aucun bulletin officiel n'a encore été publié/i)).toBeInTheDocument();
      expect(screen.getByText('0 FCFA')).toBeInTheDocument();
    });
  });

  it('2. Bulletins publiés : liste et permet le téléchargement PDF', async () => {
    (parentService.getBulletinsEleve as any).mockResolvedValueOnce([
      {
        id: 88,
        eleve_id: 101,
        classe_id: 1,
        type: 'intermediaire',
        statut: 'publie',
        periode: { id: 1, libelle: 'Trimestre 1' },
        snapshot: { moyenne_generale: 14.75, rang: 2, effectif: 35, decision: 'Tableau d\'Honneur' },
      },
    ]);

    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <MemoryRouter initialEntries={['/parent/bulletins']}>
            <Routes>
              <Route path="/parent/bulletins" element={<ParentBulletinsPage />} />
            </Routes>
          </MemoryRouter>
        </ToastProvider>
      </QueryClientProvider>
    );

    await waitFor(() => {
      expect(screen.getByText('Trimestre 1')).toBeInTheDocument();
      expect(screen.getByText('14.75 / 20')).toBeInTheDocument();
      expect(screen.getByRole('button', { name: /Télécharger le Bulletin \(PDF\)/i })).toBeInTheDocument();
    });
  });

  it('3. Situation financière : affiche les tranches et le reste à payer', async () => {
    (parentService.getSituationFinanciereEleve as any).mockResolvedValueOnce({
      eleve: { id: 101, nom: 'KOUASSI', prenoms: 'Aya', matricule: 'MAT2026-001' },
      classe: { id: 1, libelle: '6ème A' },
      totaux: { total_du: 150000, total_paye: 100000, total_solde: 50000, statut: 'partiel' },
      tranches: [
        { id: 1, nom: 'Inscription', date_limite: '2026-09-15', montant_attendu: 100000, montant_paye: 100000, solde: 0, statut: 'payee' },
        { id: 2, nom: 'Tranche 2', date_limite: '2026-12-15', montant_attendu: 50000, montant_paye: 0, solde: 50000, statut: 'en_retard' },
      ],
      paiements: [
        { id: 10, numero_recu: 'REC-2026-00010', montant: 100000, mode_paiement: 'especes', date_paiement: '2026-09-10', statut: 'valide' },
      ],
    });

    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <MemoryRouter initialEntries={['/parent/finances']}>
            <Routes>
              <Route path="/parent/finances" element={<ParentFinancesPage />} />
            </Routes>
          </MemoryRouter>
        </ToastProvider>
      </QueryClientProvider>
    );

    await waitFor(() => {
      expect(screen.getByText('Inscription')).toBeInTheDocument();
      expect(screen.getByText('Tranche 2')).toBeInTheDocument();
      expect(screen.getByText('REC-2026-00010')).toBeInTheDocument();
      expect(screen.getByRole('button', { name: /Reçu PDF/i })).toBeInTheDocument();
    });
  });

  it('4. Page publique /verifier/:jeton : vérifie avec succès un certificat valide sans authentification', async () => {
    (parentService.verifierDocument as any).mockResolvedValueOnce({
      valide: true,
      reference: 'CERT-2026-00099',
      type: 'certificat_scolarite',
      date_emission: '2026-10-01',
      etablissement: { nom: 'Lycée Moderne d\'Abidjan', ville: 'Abidjan' },
      eleve: { nom: 'KOUASSI', prenoms: 'Aya', matricule: 'MAT2026-001', classe: '6ème A' },
    });

    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <MemoryRouter initialEntries={['/verifier/token-secret-123']}>
            <Routes>
              <Route path="/verifier/:jeton" element={<VerifierDocumentPage />} />
            </Routes>
          </MemoryRouter>
        </ToastProvider>
      </QueryClientProvider>
    );

    await waitFor(() => {
      expect(screen.getByText(/Authenticité Certifiée/i)).toBeInTheDocument();
      expect(screen.getByText('CERT-2026-00099')).toBeInTheDocument();
      expect(screen.getByText(/Lycée Moderne d'Abidjan/i)).toBeInTheDocument();
      expect(screen.getByText('KOUASSI Aya')).toBeInTheDocument();
    });
  });

  it('5. Page publique /verifier/:jeton : signale un document révoqué ou falsifié', async () => {
    (parentService.verifierDocument as any).mockResolvedValueOnce({
      valide: false,
      message: 'Ce document a été révoqué par la direction.',
    });

    render(
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <MemoryRouter initialEntries={['/verifier/token-revoque-999']}>
            <Routes>
              <Route path="/verifier/:jeton" element={<VerifierDocumentPage />} />
            </Routes>
          </MemoryRouter>
        </ToastProvider>
      </QueryClientProvider>
    );

    await waitFor(() => {
      expect(screen.getByText(/Document Non Authentifié ou Révoqué/i)).toBeInTheDocument();
      expect(screen.getByText(/Ce document a été révoqué par la direction/i)).toBeInTheDocument();
    });
  });
});
