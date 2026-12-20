import React, { Suspense, lazy } from 'react';
import { BrowserRouter, Routes, Route } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { AuthProvider } from './context/AuthContext';
import { ThemeProvider } from './context/ThemeContext';
import { LanguageProvider } from './context/LanguageContext';
import { ToastProvider } from './components/ui/Toast';
import { RequireRole, RequirePermission, RoleRedirect } from './components/auth/RequireRole';
import { AppLayout } from './components/layout/AppLayout';
import { PublicLayout } from './components/layout/PublicLayout';
import { Spinner } from './components/ui/Spinner';
import { ROLES_ENCADREMENT } from './types';

// Pages critiques chargées immédiatement
import { ConnexionPage } from './pages/ConnexionPage';
import { Page403 } from './pages/Page403';
import { Page404 } from './pages/Page404';

// Chargement différé (code-splitting par rôle et page)
const AdminDashboardPage = lazy(() =>
  import('./pages/dashboards/AdminDashboardPage').then((m) => ({ default: m.AdminDashboardPage }))
);
const EtablissementsPage = lazy(() =>
  import('./pages/admin/EtablissementsPage').then((m) => ({ default: m.EtablissementsPage }))
);
const DirecteurDashboardPage = lazy(() =>
  import('./pages/dashboards/DirecteurDashboardPage').then((m) => ({ default: m.DirecteurDashboardPage }))
);
const ElevesPage = lazy(() =>
  import('./pages/directeur/ElevesPage').then((m) => ({ default: m.ElevesPage }))
);
const InscriptionsPage = lazy(() =>
  import('./pages/directeur/InscriptionsPage').then((m) => ({ default: m.InscriptionsPage }))
);
const ClassesPage = lazy(() =>
  import('./pages/directeur/ClassesPage').then((m) => ({ default: m.ClassesPage }))
);
const BulletinsPage = lazy(() =>
  import('./pages/directeur/BulletinsPage').then((m) => ({ default: m.BulletinsPage }))
);
const ConseilClassePage = lazy(() =>
  import('./pages/directeur/ConseilClassePage').then((m) => ({ default: m.ConseilClassePage }))
);
const JournalAuditPage = lazy(() =>
  import('./pages/directeur/JournalAuditPage').then((m) => ({ default: m.JournalAuditPage }))
);
const ExamensInspectionPage = lazy(() =>
  import('./pages/directeur/ExamensInspectionPage').then((m) => ({ default: m.ExamensInspectionPage }))
);
const SantePage = lazy(() =>
  import('./pages/directeur/SantePage').then((m) => ({ default: m.SantePage }))
);
const ServicesAnnexesPage = lazy(() =>
  import('./pages/directeur/ServicesAnnexesPage').then((m) => ({ default: m.ServicesAnnexesPage }))
);
const AbonnementsSaasPage = lazy(() =>
  import('./pages/admin/AbonnementsSaasPage').then((m) => ({ default: m.AbonnementsSaasPage }))
);
const SuiviPedagogiquePage = lazy(() =>
  import('./pages/directeur/SuiviPedagogiquePage').then((m) => ({ default: m.SuiviPedagogiquePage }))
);
const QcmPage = lazy(() =>
  import('./pages/pedagogie/QcmPage').then((m) => ({ default: m.QcmPage }))
);
const VieTerrainPage = lazy(() =>
  import('./pages/directeur/VieTerrainPage').then((m) => ({ default: m.VieTerrainPage }))
);
const VitrineEtablissementPage = lazy(() =>
  import('./pages/public/VitrineEtablissementPage').then((m) => ({ default: m.VitrineEtablissementPage }))
);
const EmploiDuTempsPage = lazy(() =>
  import('./pages/pedagogie/EmploiDuTempsPage').then((m) => ({ default: m.EmploiDuTempsPage }))
);
const RhVacationsPage = lazy(() =>
  import('./pages/directeur/RhVacationsPage').then((m) => ({ default: m.RhVacationsPage }))
);
const DepensesBudgetPage = lazy(() =>
  import('./pages/directeur/DepensesBudgetPage').then((m) => ({ default: m.DepensesBudgetPage }))
);
const PreInscriptionsPage = lazy(() =>
  import('./pages/directeur/PreInscriptionsPage').then((m) => ({ default: m.PreInscriptionsPage }))
);
const PreInscriptionPage = lazy(() =>
  import('./pages/public/PreInscriptionPage').then((m) => ({ default: m.PreInscriptionPage }))
);
const CirculairesPage = lazy(() =>
  import('./pages/communication/CirculairesPage').then((m) => ({ default: m.CirculairesPage }))
);
const FinancesPage = lazy(() =>
  import('./pages/directeur/FinancesPage').then((m) => ({ default: m.FinancesPage }))
);
const ParametresEtablissementPage = lazy(() =>
  import('./pages/directeur/ParametresEtablissementPage').then((m) => ({ default: m.ParametresEtablissementPage }))
);
const PersonnelPage = lazy(() =>
  import('./pages/directeur/PersonnelPage').then((m) => ({ default: m.PersonnelPage }))
);
const VieScolairePage = lazy(() =>
  import('./pages/directeur/VieScolairePage').then((m) => ({ default: m.VieScolairePage }))
);
const EnseignantDashboardPage = lazy(() =>
  import('./pages/enseignant/EnseignantDashboardPage').then((m) => ({ default: m.EnseignantDashboardPage }))
);
const MesClassesPage = lazy(() =>
  import('./pages/enseignant/MesClassesPage').then((m) => ({ default: m.MesClassesPage }))
);
const EvaluationsPage = lazy(() =>
  import('./pages/enseignant/EvaluationsPage').then((m) => ({ default: m.EvaluationsPage }))
);
const SaisieNotesPage = lazy(() =>
  import('./pages/enseignant/SaisieNotesPage').then((m) => ({ default: m.SaisieNotesPage }))
);
const AppelClassePage = lazy(() =>
  import('./pages/enseignant/AppelClassePage').then((m) => ({ default: m.AppelClassePage }))
);
const ExamensBlancsPage = lazy(() =>
  import('./pages/enseignant/ExamensBlancsPage').then((m) => ({ default: m.ExamensBlancsPage }))
);
const ParentDashboardPage = lazy(() =>
  import('./pages/parent/ParentDashboardPage').then((m) => ({ default: m.ParentDashboardPage }))
);
const ParentBulletinsPage = lazy(() =>
  import('./pages/parent/ParentBulletinsPage').then((m) => ({ default: m.ParentBulletinsPage }))
);
const ParentAssiduitePage = lazy(() =>
  import('./pages/parent/ParentAssiduitePage').then((m) => ({ default: m.ParentAssiduitePage }))
);
const ParentFinancesPage = lazy(() =>
  import('./pages/parent/ParentFinancesPage').then((m) => ({ default: m.ParentFinancesPage }))
);
const ParentNotificationsPage = lazy(() =>
  import('./pages/parent/ParentNotificationsPage').then((m) => ({ default: m.ParentNotificationsPage }))
);
const VerifierDocumentPage = lazy(() =>
  import('./pages/public/VerifierDocumentPage').then((m) => ({ default: m.VerifierDocumentPage }))
);
const AccueilPage = lazy(() =>
  import('./pages/public/AccueilPage').then((m) => ({ default: m.AccueilPage }))
);
const AProposPage = lazy(() =>
  import('./pages/public/AProposPage').then((m) => ({ default: m.AProposPage }))
);
const FonctionnalitesPage = lazy(() =>
  import('./pages/public/FonctionnalitesPage').then((m) => ({ default: m.FonctionnalitesPage }))
);
const TarifsPage = lazy(() =>
  import('./pages/public/TarifsPage').then((m) => ({ default: m.TarifsPage }))
);
const ContactPage = lazy(() =>
  import('./pages/public/ContactPage').then((m) => ({ default: m.ContactPage }))
);
const FaqPage = lazy(() =>
  import('./pages/public/FaqPage').then((m) => ({ default: m.FaqPage }))
);
const SecuritePage = lazy(() =>
  import('./pages/SecuritePage').then((m) => ({ default: m.SecuritePage }))
);
const ScolaBotPage = lazy(() =>
  import('./pages/ScolaBotPage').then((m) => ({ default: m.ScolaBotPage }))
);
const EleveDashboardPage = lazy(() =>
  import('./pages/eleve/EleveDashboardPage').then((m) => ({ default: m.EleveDashboardPage }))
);
const EleveNotesPage = lazy(() =>
  import('./pages/eleve/EleveNotesPage').then((m) => ({ default: m.EleveNotesPage }))
);
const EleveBulletinsPage = lazy(() =>
  import('./pages/eleve/EleveBulletinsPage').then((m) => ({ default: m.EleveBulletinsPage }))
);
const EleveAssiduitePage = lazy(() =>
  import('./pages/eleve/EleveAssiduitePage').then((m) => ({ default: m.EleveAssiduitePage }))
);
const EleveProfilPage = lazy(() =>
  import('./pages/eleve/EleveProfilPage').then((m) => ({ default: m.EleveProfilPage }))
);

const PageLoader: React.FC = () => (
  <div className="min-h-[40vh] flex items-center justify-center">
    <Spinner size="lg" label="Chargement de la page..." />
  </div>
);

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
      <ThemeProvider>
        <LanguageProvider>
          <AuthProvider>
            <ToastProvider>
              <BrowserRouter>
            <Suspense fallback={<PageLoader />}>
              <Routes>
                {/* Site public vitrine Scolaris */}
                <Route element={<PublicLayout />}>
                  <Route path="/" element={<AccueilPage />} />
                  <Route path="/a-propos" element={<AProposPage />} />
                  <Route path="/fonctionnalites" element={<FonctionnalitesPage />} />
                  <Route path="/tarifs" element={<TarifsPage />} />
                  <Route path="/contact" element={<ContactPage />} />
                  <Route path="/faq" element={<FaqPage />} />
                </Route>

                {/* Route publique de connexion */}
                <Route path="/connexion" element={<ConnexionPage />} />

                {/* Redirection dynamique par rôle vers l'espace connecté */}
                <Route path="/espace" element={<RoleRedirect />} />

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
                  <Route path="abonnements" element={<AbonnementsSaasPage />} />
                  <Route path="audit" element={<JournalAuditPage />} />
                  <Route path="scolabot" element={<ScolaBotPage />} />
                  <Route path="securite" element={<SecuritePage />} />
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
                    path="conseil-classe"
                    element={
                      <RequirePermission permissions={['pedagogie.gerer']}>
                        <ConseilClassePage />
                      </RequirePermission>
                    }
                  />
                  <Route
                    path="examens"
                    element={
                      <RequirePermission permissions={['dashboard.directeur', 'pedagogie.gerer']}>
                        <ExamensInspectionPage />
                      </RequirePermission>
                    }
                  />
                  <Route
                    path="audit"
                    element={
                      <RequirePermission permissions={['dashboard.directeur', 'parametres.gerer']}>
                        <JournalAuditPage />
                      </RequirePermission>
                    }
                  />
                  <Route
                    path="sante"
                    element={
                      <RequirePermission permissions={['eleves.gerer', 'vie_scolaire.gerer', 'discipline.gerer']}>
                        <SantePage />
                      </RequirePermission>
                    }
                  />
                  <Route
                    path="services-annexes"
                    element={
                      <RequirePermission permissions={['eleves.gerer', 'vie_scolaire.gerer', 'finances.gerer']}>
                        <ServicesAnnexesPage />
                      </RequirePermission>
                    }
                  />
                  <Route
                    path="abonnement"
                    element={
                      <RequirePermission permissions={['dashboard.directeur', 'parametres.gerer']}>
                        <AbonnementsSaasPage />
                      </RequirePermission>
                    }
                  />
                  <Route
                    path="suivi-pedagogique"
                    element={
                      <RequirePermission permissions={['dashboard.directeur', 'pedagogie.gerer']}>
                        <SuiviPedagogiquePage />
                      </RequirePermission>
                    }
                  />
                  <Route
                    path="qcm"
                    element={
                      <RequirePermission permissions={['pedagogie.gerer', 'notes.saisir']}>
                        <QcmPage />
                      </RequirePermission>
                    }
                  />
                  <Route
                    path="vie-terrain"
                    element={
                      <RequirePermission permissions={['vie_scolaire.gerer', 'discipline.gerer', 'pedagogie.gerer', 'eleves.gerer']}>
                        <VieTerrainPage />
                      </RequirePermission>
                    }
                  />
                  <Route
                    path="emploi-du-temps"
                    element={
                      <RequirePermission permissions={['classes.gerer', 'pedagogie.gerer']}>
                        <EmploiDuTempsPage />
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
                    path="depenses"
                    element={
                      <RequirePermission permissions={['finances.gerer']}>
                        <DepensesBudgetPage />
                      </RequirePermission>
                    }
                  />
                  <Route
                    path="rh"
                    element={
                      <RequirePermission permissions={['finances.gerer', 'personnel.gerer']}>
                        <RhVacationsPage />
                      </RequirePermission>
                    }
                  />
                  <Route
                    path="pre-inscriptions"
                    element={
                      <RequirePermission permissions={['eleves.gerer']}>
                        <PreInscriptionsPage />
                      </RequirePermission>
                    }
                  />
                  <Route path="circulaires" element={<CirculairesPage />} />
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
                  <Route path="scolabot" element={<ScolaBotPage />} />
                  <Route path="securite" element={<SecuritePage />} />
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
                  <Route path="emploi-du-temps" element={<EmploiDuTempsPage />} />
                  <Route path="circulaires" element={<CirculairesPage />} />
                  <Route path="evaluations" element={<EvaluationsPage />} />
                  <Route path="notes" element={<SaisieNotesPage />} />
                  <Route path="appel" element={<AppelClassePage />} />
                  <Route path="examens-blancs" element={<ExamensBlancsPage />} />
                  <Route path="qcm" element={<QcmPage />} />
                  <Route path="calendrier" element={<VieTerrainPage />} />
                  <Route path="scolabot" element={<ScolaBotPage />} />
                  <Route path="securite" element={<SecuritePage />} />
                  <Route path="*" element={<Page404 />} />
                </Route>

                {/* Route publique de vérification de document par QR Code */}
                <Route path="/verifier/:jeton" element={<VerifierDocumentPage />} />
                {/* Route publique de pré-inscription en ligne par établissement */}
                <Route path="/pre-inscription/:code" element={<PreInscriptionPage />} />
                {/* Page vitrine publique dédiée par établissement */}
                <Route path="/ecole/:code" element={<VitrineEtablissementPage />} />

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
                  <Route path="emploi-du-temps" element={<EmploiDuTempsPage />} />
                  <Route path="assiduite" element={<ParentAssiduitePage />} />
                  <Route path="finances" element={<ParentFinancesPage />} />
                  <Route path="notifications" element={<ParentNotificationsPage />} />
                  <Route path="circulaires" element={<CirculairesPage />} />
                  <Route path="calendrier" element={<VieTerrainPage />} />
                  <Route path="scolabot" element={<ScolaBotPage />} />
                  <Route path="securite" element={<SecuritePage />} />
                  <Route path="*" element={<Page404 />} />
                </Route>

                {/* Zone protégée Élève */}
                <Route
                  path="/eleve"
                  element={
                    <RequireRole roles={['eleve']}>
                      <AppLayout />
                    </RequireRole>
                  }
                >
                  <Route index element={<EleveDashboardPage />} />
                  <Route path="notes" element={<EleveNotesPage />} />
                  <Route path="bulletins" element={<EleveBulletinsPage />} />
                  <Route path="emploi-du-temps" element={<EmploiDuTempsPage />} />
                  <Route path="qcm" element={<QcmPage />} />
                  <Route path="assiduite" element={<EleveAssiduitePage />} />
                  <Route path="profil" element={<EleveProfilPage />} />
                  <Route path="circulaires" element={<CirculairesPage />} />
                  <Route path="scolabot" element={<ScolaBotPage />} />
                  <Route path="securite" element={<SecuritePage />} />
                  <Route path="*" element={<Page404 />} />
                </Route>

                {/* Route wildcard 404 */}
                <Route path="*" element={<Page404 />} />
              </Routes>
            </Suspense>
              </BrowserRouter>
            </ToastProvider>
          </AuthProvider>
        </LanguageProvider>
      </ThemeProvider>
    </QueryClientProvider>
  );
};

export default App;
