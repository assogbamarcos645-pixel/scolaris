import React from 'react';
import { BrowserRouter, Routes, Route } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { AuthProvider } from './context/AuthContext';
import { ToastProvider } from './components/ui/Toast';
import { RequireRole, RequirePermission, RoleRedirect } from './components/auth/RequireRole';
import { AppLayout } from './components/layout/AppLayout';
import { ROLES_ENCADREMENT } from './types';

// Pages
import { ConnexionPage } from './pages/ConnexionPage';
import { Page403 } from './pages/Page403';
import { Page404 } from './pages/Page404';

// Dashboards complets
import { AdminDashboardPage } from './pages/dashboards/AdminDashboardPage';
import { DirecteurDashboardPage } from './pages/dashboards/DirecteurDashboardPage';
import { EnseignantDashboardPage } from './pages/enseignant/EnseignantDashboardPage';
import { ParentDashboardPage } from './pages/parent/ParentDashboardPage';

// Pages Admin
import { EtablissementsPage } from './pages/admin/EtablissementsPage';

// Pages Directeur & Encadrement
import { ElevesPage } from './pages/directeur/ElevesPage';
import { InscriptionsPage } from './pages/directeur/InscriptionsPage';
import { ClassesPage } from './pages/directeur/ClassesPage';
import { BulletinsPage } from './pages/directeur/BulletinsPage';
import { FinancesPage } from './pages/directeur/FinancesPage';
import { ParametresEtablissementPage } from './pages/directeur/ParametresEtablissementPage';
import { PersonnelPage } from './pages/directeur/PersonnelPage';
import { VieScolairePage } from './pages/directeur/VieScolairePage';

// Pages Enseignant
import { MesClassesPage } from './pages/enseignant/MesClassesPage';
import { EvaluationsPage } from './pages/enseignant/EvaluationsPage';
import { SaisieNotesPage } from './pages/enseignant/SaisieNotesPage';
import { AppelClassePage } from './pages/enseignant/AppelClassePage';
import { ExamensBlancsPage } from './pages/enseignant/ExamensBlancsPage';

// Pages Parent
import { ParentBulletinsPage } from './pages/parent/ParentBulletinsPage';
import { ParentAssiduitePage } from './pages/parent/ParentAssiduitePage';
import { ParentFinancesPage } from './pages/parent/ParentFinancesPage';
import { ParentNotificationsPage } from './pages/parent/ParentNotificationsPage';

// Page Publique
import { VerifierDocumentPage } from './pages/public/VerifierDocumentPage';

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      refetchOnWindowFocus: false,
      retry: 1,
      staleTime: 5 * 60 * 1000,
    },
  },
});

export const App: React.FC = () => {
  return (
    <QueryClientProvider client={queryClient}>
      <AuthProvider>
        <ToastProvider>
          <BrowserRouter>
            <Routes>
              {/* Route publique de connexion */}
              <Route path="/connexion" element={<ConnexionPage />} />

              {/* Redirection dynamique par rôle pour la racine */}
              <Route path="/" element={<RoleRedirect />} />

              {/* Pages d'erreur */}
              <Route path="/403" element={<Page403 />} />
              <Route path="/404" element={<Page404 />} />

              {/* Zone protégée Administrateur */}
              <Route
                path="/admin"
                element={
                  <RequireRole roles={['admin']}>
                    <AppLayout />
                  </RequireRole>
                }
              >
                <Route index element={<AdminDashboardPage />} />
                <Route path="etablissements" element={<EtablissementsPage />} />
                <Route path="utilisateurs" element={<PersonnelPage />} />
                <Route path="*" element={<Page404 />} />
              </Route>

              {/* Zone protégée Équipe de Direction, Censeurs, Surveillants, Préfet de discipline & Admin */}
              <Route
                path="/directeur"
                element={
                  <RequireRole roles={['admin', ...ROLES_ENCADREMENT]}>
                    <AppLayout />
                  </RequireRole>
                }
              >
                <Route index element={<DirecteurDashboardPage />} />
                <Route
                  path="eleves"
                  element={
                    <RequirePermission permissions={['eleves.gerer']}>
                      <ElevesPage />
                    </RequirePermission>
                  }
                />
                <Route
                  path="inscriptions"
                  element={
                    <RequirePermission permissions={['inscriptions.gerer']}>
                      <InscriptionsPage />
                    </RequirePermission>
                  }
                />
                <Route
                  path="classes"
                  element={
                    <RequirePermission permissions={['classes.gerer', 'pedagogie.gerer']}>
                      <ClassesPage />
                    </RequirePermission>
                  }
                />
                <Route
                  path="bulletins"
                  element={
                    <RequirePermission permissions={['pedagogie.gerer']}>
                      <BulletinsPage />
                    </RequirePermission>
                  }
                />
                <Route
                  path="assiduite"
                  element={
                    <RequirePermission permissions={['vie_scolaire.gerer', 'discipline.gerer']}>
                      <VieScolairePage />
                    </RequirePermission>
                  }
                />
                <Route
                  path="finances"
                  element={
                    <RequirePermission permissions={['finances.gerer']}>
                      <FinancesPage />
                    </RequirePermission>
                  }
                />
                <Route
                  path="personnel"
                  element={
                    <RequirePermission permissions={['personnel.gerer']}>
                      <PersonnelPage />
                    </RequirePermission>
                  }
                />
                <Route
                  path="notifications"
                  element={
                    <RequirePermission permissions={['parametres.gerer']}>
                      <ParametresEtablissementPage />
                    </RequirePermission>
                  }
                />
                <Route path="*" element={<Page404 />} />
              </Route>

              {/* Zone protégée Enseignant */}
              <Route
                path="/enseignant"
                element={
                  <RequireRole roles={['enseignant']}>
                    <AppLayout />
                  </RequireRole>
                }
              >
                <Route index element={<EnseignantDashboardPage />} />
                <Route path="classes" element={<MesClassesPage />} />
                <Route path="evaluations" element={<EvaluationsPage />} />
                <Route path="notes" element={<SaisieNotesPage />} />
                <Route path="appel" element={<AppelClassePage />} />
                <Route path="examens-blancs" element={<ExamensBlancsPage />} />
                <Route path="*" element={<Page404 />} />
              </Route>

              {/* Route publique de vérification de document par QR Code */}
              <Route path="/verifier/:jeton" element={<VerifierDocumentPage />} />

              {/* Zone protégée Parent */}
              <Route
                path="/parent"
                element={
                  <RequireRole roles={['parent']}>
                    <AppLayout />
                  </RequireRole>
                }
              >
                <Route index element={<ParentDashboardPage />} />
                <Route path="bulletins" element={<ParentBulletinsPage />} />
                <Route path="assiduite" element={<ParentAssiduitePage />} />
                <Route path="finances" element={<ParentFinancesPage />} />
                <Route path="notifications" element={<ParentNotificationsPage />} />
                <Route path="*" element={<Page404 />} />
              </Route>

              {/* Route wildcard 404 */}
              <Route path="*" element={<Page404 />} />
            </Routes>
          </BrowserRouter>
        </ToastProvider>
      </AuthProvider>
    </QueryClientProvider>
  );
};

export default App;
