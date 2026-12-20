<?php

use App\Http\Controllers\Api\AbonnementSaasController;
use App\Http\Controllers\Api\AbsenceController;
use App\Http\Controllers\Api\AffectationController;
use App\Http\Controllers\Api\AnneeScolaireController;
use App\Http\Controllers\Api\AuditController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BackupExportController;
use App\Http\Controllers\Api\BulletinController;
use App\Http\Controllers\Api\CahierTexteController;
use App\Http\Controllers\Api\CirculaireController;
use App\Http\Controllers\Api\ClasseController;
use App\Http\Controllers\Api\ConseilClasseController;
use App\Http\Controllers\Api\DepenseBudgetController;
use App\Http\Controllers\Api\EmploiDuTempsController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\DashboardDirecteurController;
use App\Http\Controllers\Api\DashboardEleveController;
use App\Http\Controllers\Api\DashboardEnseignantController;
use App\Http\Controllers\Api\DashboardParentController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\EleveController;
use App\Http\Controllers\Api\EleveImportCartesController;
use App\Http\Controllers\Api\ElevePhotoController;
use App\Http\Controllers\Api\EnseignantController;
use App\Http\Controllers\Api\EtablissementController;
use App\Http\Controllers\Api\EtablissementLogoController;
use App\Http\Controllers\Api\EtablissementNotificationController;
use App\Http\Controllers\Api\EvaluationController;
use App\Http\Controllers\Api\ExamenBlancResultatController;
use App\Http\Controllers\Api\ExamenInspectionController;
use App\Http\Controllers\Api\ExperienceSaasController;
use App\Http\Controllers\Api\FaitEleveController;
use App\Http\Controllers\Api\FinanceController;
use App\Http\Controllers\Api\FinancesAvanceesController;
use App\Http\Controllers\Api\FraisController;
use App\Http\Controllers\Api\InscriptionController;
use App\Http\Controllers\Api\MatiereController;
use App\Http\Controllers\Api\MessagerieController;
use App\Http\Controllers\Api\MobileMoneyController;
use App\Http\Controllers\Api\MoyenneController;
use App\Http\Controllers\Api\NiveauController;
use App\Http\Controllers\Api\NoteController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PaiementController;
use App\Http\Controllers\Api\ParentController;
use App\Http\Controllers\Api\PersonnelController;
use App\Http\Controllers\Api\PreInscriptionController;
use App\Http\Controllers\Api\PushSubscriptionController;
use App\Http\Controllers\Api\QcmController;
use App\Http\Controllers\Api\ReferentielBeninController;
use App\Http\Controllers\Api\RelanceController;
use App\Http\Controllers\Api\RemiseController;
use App\Http\Controllers\Api\RessourcePedagogiqueController;
use App\Http\Controllers\Api\RhEnseignantController;
use App\Http\Controllers\Api\SanteController;
use App\Http\Controllers\Api\ScolaBotController;
use App\Http\Controllers\Api\ServicesAnnexesController;
use App\Http\Controllers\Api\SessionExamenBlancController;
use App\Http\Controllers\Api\SuiviPedagogiqueController;
use App\Http\Controllers\Api\TwoFactorController;
use App\Http\Controllers\Api\VerificationController;
use App\Http\Controllers\Api\VieTerrainController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']));
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:10,1');
Route::get('/auth/config', [AuthController::class, 'config']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/auth/demo', [ExperienceSaasController::class, 'demoLogin'])->middleware('throttle:15,1');
Route::post('/2fa/verify', [TwoFactorController::class, 'verify'])->middleware('throttle:5,1');
$throttleVerification = app()->environment('testing') ? '30,1' : env('THROTTLE_VERIFICATION', '120,1');
$throttleExports = app()->environment('testing') ? '120,1' : env('THROTTLE_EXPORTS', '20,1');
Route::get('/verification/{token}', [VerificationController::class, 'verifier'])->middleware("throttle:{$throttleVerification}");
Route::post('/webhooks/mobile-money', [MobileMoneyController::class, 'webhook'])->middleware('throttle:120,1');
Route::get('/public/etablissements/{code}', [PreInscriptionController::class, 'infoEtablissement'])->middleware('throttle:60,1');
Route::get('/public/etablissements/{code}/vitrine', [ExperienceSaasController::class, 'vitrinePublique'])->middleware('throttle:60,1');
Route::post('/public/pre-inscriptions/{code}', [PreInscriptionController::class, 'soumettre'])->middleware('throttle:15,1');

Route::middleware('auth:sanctum')->group(function () use ($throttleExports) {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/password/change', [AuthController::class, 'changePassword']);
    Route::get('/roles-permissions', [PersonnelController::class, 'rolesPermissions']);

    // Double authentification (2FA TOTP) pour tout utilisateur connecté
    Route::get('/2fa/status', [TwoFactorController::class, 'status']);
    Route::post('/2fa/setup', [TwoFactorController::class, 'setup']);
    Route::post('/2fa/confirm', [TwoFactorController::class, 'confirm']);
    Route::post('/2fa/disable', [TwoFactorController::class, 'disable']);
    Route::post('/2fa/recovery-codes', [TwoFactorController::class, 'regenerateRecoveryCodes']);

    // 1. Administration plateforme (Admin uniquement)
    Route::middleware('permission:etablissements.gerer')->group(function () {
        Route::apiResource('etablissements', EtablissementController::class);
        Route::post('etablissements/{etablissement}/logo', [EtablissementLogoController::class, 'store']);
        Route::delete('etablissements/{etablissement}/logo', [EtablissementLogoController::class, 'destroy']);
    });

    // 2. Personnel & Équipe de direction (Admin, Directeur, Directeur adjoint)
    Route::middleware('permission:personnel.gerer')->group(function () {
        Route::apiResource('personnel', PersonnelController::class)
            ->parameters(['personnel' => 'personnel'])
            ->only(['index', 'store', 'update', 'destroy']);
        Route::post('personnel/{personnel}/reset-2fa', [TwoFactorController::class, 'resetForUser']);
    });

    // 3. Paramètres de l'établissement
    Route::middleware('permission:parametres.gerer')->group(function () {
        Route::get('etablissement/notifications', [EtablissementNotificationController::class, 'show']);
        Route::put('etablissement/notifications', [EtablissementNotificationController::class, 'update']);
        Route::post('etablissement/logo', [EtablissementLogoController::class, 'store']);
        Route::delete('etablissement/logo', [EtablissementLogoController::class, 'destroy']);
        Route::post('etablissement/cachet', [EtablissementLogoController::class, 'storeCachet']);
        Route::delete('etablissement/cachet', [EtablissementLogoController::class, 'destroyCachet']);
        Route::post('etablissement/signature', [EtablissementLogoController::class, 'storeSignature']);
        Route::delete('etablissement/signature', [EtablissementLogoController::class, 'destroySignature']);
        Route::get('notifications/statistiques', [NotificationController::class, 'statistiques']);
    });

    // 4. Années scolaires & Périodes (écriture : Admin, Directeur, Directeur adjoint, Censeur)
    Route::middleware('permission:annees.gerer')->group(function () {
        Route::apiResource('annees-scolaires', AnneeScolaireController::class)
            ->parameters(['annees-scolaires' => 'annee_scolaire'])
            ->only(['store', 'update', 'destroy']);
        Route::post('annees-scolaires/{annee_scolaire}/activer', [AnneeScolaireController::class, 'activer']);
        Route::put('annees-scolaires/{annee_scolaire}/periodes', [AnneeScolaireController::class, 'updatePeriodes']);
    });

    // 5. Structure pédagogique : Niveaux, Classes, Matières (écriture)
    Route::middleware('permission:classes.gerer')->group(function () {
        Route::apiResource('niveaux', NiveauController::class)
            ->parameters(['niveaux' => 'niveau'])
            ->only(['store', 'update', 'destroy']);
        Route::put('niveaux/{niveau}/matieres', [NiveauController::class, 'syncMatieres']);

        Route::apiResource('classes', ClasseController::class)
            ->parameters(['classes' => 'classe'])
            ->only(['store', 'update', 'destroy']);
        Route::put('classes/{classe}/professeur-principal', [ClasseController::class, 'updateProfesseurPrincipal']);

        Route::apiResource('matieres', MatiereController::class)
            ->parameters(['matieres' => 'matiere'])
            ->only(['store', 'update', 'destroy']);

        Route::post('referentiel/coefficients-benin/appliquer', [ReferentielBeninController::class, 'appliquer']);
    });

    Route::get('referentiel/coefficients-benin', [ReferentielBeninController::class, 'index']);

    // 6. Élèves & Parents
    Route::middleware('permission:eleves.gerer')->group(function () {
        Route::apiResource('eleves', EleveController::class)
            ->parameters(['eleves' => 'eleve']);
        Route::post('eleves/{eleve}/parents', [EleveController::class, 'attachParent']);
        Route::delete('eleves/{eleve}/parents/{parent}', [EleveController::class, 'detachParent']);
        Route::post('eleves/{eleve}/compte-utilisateur', [EleveController::class, 'creerCompteUtilisateur']);
        Route::post('eleves/{eleve}/photo', [ElevePhotoController::class, 'store']);
        Route::delete('eleves/{eleve}/photo', [ElevePhotoController::class, 'destroy']);

        Route::apiResource('parents', ParentController::class)
            ->parameters(['parents' => 'parent']);
    });

    // 7. Inscriptions (écriture)
    Route::middleware('permission:inscriptions.gerer')->group(function () {
        Route::post('inscriptions', [InscriptionController::class, 'store']);
        Route::post('inscriptions/reinscription-masse', [InscriptionController::class, 'reinscriptionMasse']);
        Route::put('inscriptions/{inscription}/classe', [InscriptionController::class, 'changerClasse']);
        Route::delete('inscriptions/{inscription}', [InscriptionController::class, 'destroy']);
    });

    // 8. Pédagogie : Enseignants, Affectations, Publication notes/bulletins, Examens blancs
    Route::middleware('permission:pedagogie.gerer')->group(function () {
        Route::apiResource('enseignants', EnseignantController::class)
            ->parameters(['enseignants' => 'enseignant']);

        Route::get('affectations', [AffectationController::class, 'index']);
        Route::post('affectations', [AffectationController::class, 'store']);
        Route::delete('affectations/{affectation}', [AffectationController::class, 'destroy']);

        Route::post('evaluations/{evaluation}/publier', [EvaluationController::class, 'publier']);
        Route::post('evaluations/{evaluation}/rouvrir', [EvaluationController::class, 'rouvrir']);
        Route::get('notes/{note}/historique', [NoteController::class, 'historique']);

        Route::apiResource('sessions-examens-blancs', SessionExamenBlancController::class)
            ->parameters(['sessions-examens-blancs' => 'sessions_examens_blanc'])
            ->only(['store', 'update', 'destroy']);

        Route::post('bulletins/{bulletin}/publier', [BulletinController::class, 'publier']);
        Route::post('bulletins/{bulletin}/rouvrir', [BulletinController::class, 'rouvrir']);
        Route::post('classes/{classe}/bulletins/publier', [BulletinController::class, 'publierClasse']);
    });

    // 9. Vie scolaire & Discipline (Justifications & Suppression d'absences : Direction, Censeur, Surveillant, Préfet de discipline)
    Route::middleware('permission:discipline.gerer,pedagogie.gerer')->group(function () {
        Route::patch('absences/{absence}/justifier', [AbsenceController::class, 'justifier']);
        Route::delete('absences/{absence}', [AbsenceController::class, 'destroy']);
    });

    // 10. Finances (Admin, Directeur, Directeur adjoint)
    Route::middleware('permission:finances.gerer')->group(function () use ($throttleExports) {
        Route::apiResource('frais', FraisController::class)
            ->parameters(['frais' => 'frai']);
        Route::put('frais/{frai}/echeances', [FraisController::class, 'replaceEcheances']);

        Route::get('eleves/{eleve}/remises', [RemiseController::class, 'index']);
        Route::post('eleves/{eleve}/remises', [RemiseController::class, 'store']);
        Route::delete('eleves/{eleve}/remises/{remise}', [RemiseController::class, 'destroy']);

        Route::post('paiements', [PaiementController::class, 'store']);
        Route::post('paiements/{paiement}/annuler', [PaiementController::class, 'annuler']);

        Route::get('classes/{classe}/situation-financiere', [FinanceController::class, 'situationClasse']);
        Route::get('finances/impayes', [FinanceController::class, 'impayes']);
        Route::get('finances/journal-caisse', [FinanceController::class, 'journalCaisse']);
        Route::get('finances/journal-caisse/pdf', [FinanceController::class, 'journalCaissePdf'])->middleware("throttle:{$throttleExports}");

        Route::post('finances/relances', [RelanceController::class, 'relancesEnMasse']);
        Route::post('eleves/{eleve}/relance', [RelanceController::class, 'relanceEleve']);
        Route::get('finances/relances/historique', [RelanceController::class, 'historique']);
    });

    // 11. Documents officiels (émission & révocation)
    Route::middleware('permission:documents.gerer')->group(function () {
        Route::get('eleves/{eleve}/documents', [DocumentController::class, 'parEleve']);
        Route::post('eleves/{eleve}/documents', [DocumentController::class, 'store']);
        Route::post('documents/{document}/revoquer', [DocumentController::class, 'revoquer']);
    });

    // 12. Tableau de bord établissement & Exports
    Route::middleware('permission:dashboard.directeur')->group(function () use ($throttleExports) {
        Route::get('dashboard/directeur', [DashboardDirecteurController::class, 'index']);
        Route::get('dashboard/directeur/export/pdf', [DashboardDirecteurController::class, 'exportPdf'])->middleware("throttle:{$throttleExports}");
        Route::get('dashboard/directeur/export/csv', [DashboardDirecteurController::class, 'exportCsv'])->middleware("throttle:{$throttleExports}");
        Route::get('dashboard/directeur/effectifs', [DashboardDirecteurController::class, 'effectifs']);
        Route::get('dashboard/directeur/academique', [DashboardDirecteurController::class, 'academique']);
        Route::get('dashboard/directeur/assiduite', [DashboardDirecteurController::class, 'assiduite']);
        Route::get('dashboard/directeur/finances', [DashboardDirecteurController::class, 'finances']);
        Route::get('dashboard/directeur/bulletins', [DashboardDirecteurController::class, 'bulletins']);
    });

    // 13. Enseignant : mes affectations
    Route::middleware('role:enseignant')->group(function () {
        Route::get('mes-affectations', [AffectationController::class, 'mesAffectations']);
    });

    // 14. Consultation & Saisie partagée (Encadrement + Enseignants)
    Route::middleware('permission:notes.saisir,vie_scolaire.gerer')->group(function () {
        Route::get('dashboard/enseignant', [DashboardEnseignantController::class, 'index']);

        Route::apiResource('annees-scolaires', AnneeScolaireController::class)
            ->parameters(['annees-scolaires' => 'annee_scolaire'])
            ->only(['index', 'show']);
        Route::get('annees-scolaires/{annee_scolaire}/periodes', [AnneeScolaireController::class, 'periodes']);

        Route::apiResource('sessions-examens-blancs', SessionExamenBlancController::class)
            ->parameters(['sessions-examens-blancs' => 'sessions_examens_blanc'])
            ->only(['index', 'show']);

        Route::apiResource('niveaux', NiveauController::class)
            ->parameters(['niveaux' => 'niveau'])
            ->only(['index', 'show']);

        Route::apiResource('classes', ClasseController::class)
            ->parameters(['classes' => 'classe'])
            ->only(['index', 'show']);
        Route::get('classes/{classe}/eleves', [ClasseController::class, 'eleves']);
        Route::get('classes/{classe}/moyennes', [MoyenneController::class, 'parClasse']);
        Route::get('classes/{classe}/examens-blancs/{session}/resultats', [ExamenBlancResultatController::class, 'resultatsClasse']);

        Route::apiResource('matieres', MatiereController::class)
            ->parameters(['matieres' => 'matiere'])
            ->only(['index', 'show']);

        Route::get('inscriptions', [InscriptionController::class, 'index']);

        Route::post('absences', [AbsenceController::class, 'store']);
        Route::post('classes/{classe}/absences/appel', [AbsenceController::class, 'appel']);
        Route::get('classes/{classe}/absences', [AbsenceController::class, 'parClasse']);
    });

    // 15. Évaluations, Notes & Bulletins (Pédagogie + Enseignants)
    Route::middleware('permission:notes.saisir')->group(function () use ($throttleExports) {
        Route::apiResource('evaluations', EvaluationController::class)
            ->parameters(['evaluations' => 'evaluation']);
        Route::get('evaluations/{evaluation}/notes', [NoteController::class, 'indexParEvaluation']);
        Route::put('evaluations/{evaluation}/notes', [NoteController::class, 'saisirEnMasse']);
        Route::post('evaluations/{evaluation}/valider', [EvaluationController::class, 'valider']);

        Route::post('classes/{classe}/bulletins/generer', [BulletinController::class, 'genererClasse']);
        Route::patch('bulletins/{bulletin}', [BulletinController::class, 'update']);
        Route::post('bulletins/{bulletin}/valider', [BulletinController::class, 'valider']);
        Route::get('classes/{classe}/bulletins/pdf', [BulletinController::class, 'telechargerPdfClasse'])->middleware("throttle:{$throttleExports}");
    });

    // 16. Consultation Dossier Élève (Encadrement + Parents)
    Route::middleware('permission:eleves.gerer,finances.gerer,documents.gerer,dashboard.parent')->group(function () use ($throttleExports) {
        Route::get('eleves/{eleve}/notes', [NoteController::class, 'notesPublieesParEleve']);
        Route::get('eleves/{eleve}/moyennes', [MoyenneController::class, 'parEleve']);
        Route::get('eleves/{eleve}/moyenne-annuelle', [MoyenneController::class, 'moyenneAnnuelleEleve']);
        Route::get('eleves/{eleve}/examens-blancs/{session}', [ExamenBlancResultatController::class, 'resultatsEleve']);
        Route::get('eleves/{eleve}/absences', [AbsenceController::class, 'parEleve']);
        Route::get('eleves/{eleve}/bulletins', [BulletinController::class, 'parEleve']);
        Route::get('eleves/{eleve}/paiements', [PaiementController::class, 'parEleve']);
        Route::get('paiements/{paiement}/recu', [PaiementController::class, 'telechargerRecu'])->middleware("throttle:{$throttleExports}");
        Route::get('eleves/{eleve}/situation-financiere', [FinanceController::class, 'situationEleve']);
        Route::get('eleves/{eleve}/situation-financiere/pdf', [FinanceController::class, 'situationElevePdf'])->middleware("throttle:{$throttleExports}");
        Route::get('documents/{document}/pdf', [DocumentController::class, 'telechargerPdf'])->middleware("throttle:{$throttleExports}");
    });

    Route::middleware('permission:notes.saisir,eleves.gerer,finances.gerer,documents.gerer,dashboard.parent,dashboard.eleve')->group(function () use ($throttleExports) {
        Route::get('bulletins/{bulletin}/pdf', [BulletinController::class, 'telechargerPdf'])->middleware("throttle:{$throttleExports}");
    });

    // 16b. Faits actuels / Suivi individuel des apprenants
    Route::middleware('permission:eleves.gerer,vie_scolaire.gerer,discipline.gerer,pedagogie.gerer,notes.saisir,dashboard.parent')->group(function () {
        Route::get('eleves/{eleve}/faits', [FaitEleveController::class, 'index']);
    });

    Route::middleware('permission:eleves.gerer,vie_scolaire.gerer,discipline.gerer,pedagogie.gerer,notes.saisir')->group(function () {
        Route::post('eleves/{eleve}/faits', [FaitEleveController::class, 'store']);
        Route::put('eleves/{eleve}/faits/{fait}', [FaitEleveController::class, 'update']);
        Route::delete('eleves/{eleve}/faits/{fait}', [FaitEleveController::class, 'destroy']);
    });

    // 17. Tableau de bord Parent & Paiements Mobile Money
    Route::middleware('role:parent')->group(function () {
        Route::get('dashboard/parent', [DashboardParentController::class, 'index']);
        Route::get('dashboard/parent/enfants/{eleve}', [DashboardParentController::class, 'enfant']);
        Route::post('parent/paiements/mobile-money/initier', [MobileMoneyController::class, 'initier']);
        Route::get('parent/paiements/mobile-money/{reference}', [MobileMoneyController::class, 'statut']);
        Route::post('parent/paiements/mobile-money/{reference}/simuler-confirmation', [MobileMoneyController::class, 'simulerConfirmation']);
    });

    // 17b. Espace Élève (rôle eleve uniquement)
    Route::middleware('role:eleve')->group(function () {
        Route::get('dashboard/eleve', [DashboardEleveController::class, 'index']);
        Route::get('eleve/notes', [DashboardEleveController::class, 'notes']);
        Route::get('eleve/bulletins', [DashboardEleveController::class, 'bulletins']);
        Route::get('eleve/absences', [DashboardEleveController::class, 'absences']);
    });

    // 18. Notifications in-app
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/{id}/lue', [NotificationController::class, 'marquerLue']);
    Route::post('notifications/tout-lire', [NotificationController::class, 'toutLire']);
    Route::get('notifications/non-lues/count', [NotificationController::class, 'countNonLues']);

    // 19. ScolaBot - Assistant scolaire intelligent connecté aux données autorisées
    Route::prefix('scolabot')->group(function () {
        Route::get('suggestions', [ScolaBotController::class, 'suggestions']);
        Route::get('conversations', [ScolaBotController::class, 'conversations']);
        Route::get('conversations/{conversation}', [ScolaBotController::class, 'show']);
        Route::post('messages', [ScolaBotController::class, 'envoyer'])->middleware('throttle:60,1');
        Route::delete('conversations/{conversation}', [ScolaBotController::class, 'destroy']);
    });

    // 20. Emploi du temps & Cahier de texte numérique
    Route::get('emploi-du-temps', [\App\Http\Controllers\Api\EmploiDuTempsController::class, 'index']);
    Route::get('cahier-texte', [CahierTexteController::class, 'index']);

    Route::middleware('permission:classes.gerer,pedagogie.gerer')->group(function () {
        Route::post('emploi-du-temps', [\App\Http\Controllers\Api\EmploiDuTempsController::class, 'store']);
        Route::post('emploi-du-temps/generer-auto', [\App\Http\Controllers\Api\EmploiDuTempsController::class, 'genererAuto']);
        Route::post('emploi-du-temps/verrouiller', [\App\Http\Controllers\Api\EmploiDuTempsController::class, 'verrouiller']);
        Route::delete('emploi-du-temps/{creneau}', [\App\Http\Controllers\Api\EmploiDuTempsController::class, 'destroy']);
        Route::post('niveaux/initialiser-primaire', [CirculaireController::class, 'initialiserPrimaire']);
    });

    Route::middleware('permission:notes.saisir,pedagogie.gerer')->group(function () {
        Route::post('cahier-texte', [CahierTexteController::class, 'store']);
        Route::delete('cahier-texte/{cahierTexte}', [CahierTexteController::class, 'destroy']);
    });

    // 21. Mode Conseil de Classe (Pédagogie / Direction)
    Route::middleware('permission:pedagogie.gerer')->group(function () {
        Route::get('periodes', [ConseilClasseController::class, 'periodes']);
        Route::get('conseil-classe', [ConseilClasseController::class, 'show']);
        Route::post('conseil-classe/enregistrer', [ConseilClasseController::class, 'enregistrer']);
    });

    // 22. Import CSV élèves en masse & Planche de cartes scolaires PDF A4
    Route::middleware('permission:eleves.gerer')->group(function () use ($throttleExports) {
        Route::post('eleves/import-csv', [EleveImportCartesController::class, 'importCsv']);
        Route::get('classes/{classe}/cartes-scolaires/pdf', [EleveImportCartesController::class, 'plancheCartesPdf'])
            ->middleware("throttle:{$throttleExports}");
        Route::get('pre-inscriptions', [PreInscriptionController::class, 'index']);
        Route::post('pre-inscriptions/{preInscription}/valider', [PreInscriptionController::class, 'valider']);
        Route::post('pre-inscriptions/{preInscription}/refuser', [PreInscriptionController::class, 'refuser']);
    });

    // 23. RH, Vacations & États de paie Enseignants (FCFA + PDF)
    Route::middleware('permission:finances.gerer,personnel.gerer')->group(function () use ($throttleExports) {
        Route::get('rh/contrats', [RhEnseignantController::class, 'contrats']);
        Route::post('rh/contrats', [RhEnseignantController::class, 'storeContrat']);
        Route::get('rh/heures', [RhEnseignantController::class, 'heures']);
        Route::post('rh/heures', [RhEnseignantController::class, 'storeHeure']);
        Route::post('rh/heures/{pointage}/valider', [RhEnseignantController::class, 'validerHeure']);
        Route::get('rh/etat-paie', [RhEnseignantController::class, 'etatPaie']);
        Route::get('rh/etat-paie/pdf', [RhEnseignantController::class, 'etatPaiePdf'])->middleware("throttle:{$throttleExports}");
    });

    // 24. Dépenses & Budget de l'établissement (FCFA)
    Route::middleware('permission:finances.gerer')->group(function () {
        Route::get('depenses', [DepenseBudgetController::class, 'index']);
        Route::post('depenses', [DepenseBudgetController::class, 'store']);
        Route::delete('depenses/{depense}', [DepenseBudgetController::class, 'destroy']);
        Route::put('budgets', [DepenseBudgetController::class, 'updateBudgets']);
    });

    // 25. Circulaires officielles de la Direction
    Route::get('circulaires', [CirculaireController::class, 'index']);
    Route::middleware('permission:parametres.gerer,eleves.gerer,pedagogie.gerer')->group(function () {
        Route::post('circulaires', [CirculaireController::class, 'store']);
        Route::delete('circulaires/{circulaire}', [CirculaireController::class, 'destroy']);
    });

    // 26. Messagerie directe Administration <-> Enseignants <-> Parents
    Route::prefix('messagerie')->group(function () {
        Route::get('contacts', [MessagerieController::class, 'contacts']);
        Route::get('messages', [MessagerieController::class, 'index']);
        Route::post('messages', [MessagerieController::class, 'store']);
        Route::post('messages/{message}/lu', [MessagerieController::class, 'marquerLu']);
    });

    // 27. Discipline formelle : liste consolidée des sanctions de l'établissement
    Route::middleware('permission:discipline.gerer,vie_scolaire.gerer,pedagogie.gerer,eleves.gerer')->group(function () {
        Route::get('discipline/sanctions', [FaitEleveController::class, 'sanctionsEtablissement']);
    });

    // 28. Journal d'audit global (Directeur / Admin)
    Route::middleware('permission:dashboard.directeur,parametres.gerer')->group(function () {
        Route::get('audit', [AuditController::class, 'index']);
    });

    // 29. Statistiques d'examens officiels (BEPC / BAC) & Rapport PDF Inspection (DDESTFP)
    Route::middleware('permission:dashboard.directeur,pedagogie.gerer')->group(function () use ($throttleExports) {
        Route::get('examens/statistiques-officielles', [ExamenInspectionController::class, 'statistiquesOfficielles']);
        Route::get('examens/rapport-inspection/pdf', [ExamenInspectionController::class, 'rapportInspectionPdf'])
            ->middleware("throttle:{$throttleExports}");
    });

    // 30. Notifications Web Push (PWA)
    Route::prefix('push')->group(function () {
        Route::get('config', [PushSubscriptionController::class, 'config']);
        Route::post('subscribe', [PushSubscriptionController::class, 'subscribe']);
        Route::post('unsubscribe', [PushSubscriptionController::class, 'unsubscribe']);
    });

    // 31. Devoirs & Ressources pédagogiques PDF
    Route::get('ressources', [RessourcePedagogiqueController::class, 'index']);
    Route::get('ressources/{id}/telecharger', [RessourcePedagogiqueController::class, 'telecharger']);
    Route::middleware('permission:notes.saisir,pedagogie.gerer')->group(function () {
        Route::post('ressources', [RessourcePedagogiqueController::class, 'store']);
        Route::delete('ressources/{id}', [RessourcePedagogiqueController::class, 'destroy']);
    });

    // 32. Dossier de santé & Infirmerie
    Route::get('eleves/{eleve}/dossier-sante', [SanteController::class, 'show']);
    Route::middleware('permission:eleves.gerer,vie_scolaire.gerer,discipline.gerer')->group(function () {
        Route::get('sante/dossiers', [SanteController::class, 'index']);
        Route::put('eleves/{eleve}/dossier-sante', [SanteController::class, 'upsert']);
        Route::post('eleves/{eleve}/visites-infirmerie', [SanteController::class, 'storeVisite']);
    });

    // 33. Services annexes : Bibliothèque, Cantine & Transport scolaire
    Route::middleware('permission:eleves.gerer,vie_scolaire.gerer,finances.gerer')->group(function () {
        Route::get('services-annexes/synthese', [ServicesAnnexesController::class, 'synthese']);
        Route::post('services-annexes/livres', [ServicesAnnexesController::class, 'storeLivre']);
        Route::post('services-annexes/prets', [ServicesAnnexesController::class, 'storePret']);
        Route::post('services-annexes/prets/{pretId}/retour', [ServicesAnnexesController::class, 'retournerPret']);
        Route::post('services-annexes/cantine', [ServicesAnnexesController::class, 'storeCantine']);
        Route::post('services-annexes/transport/lignes', [ServicesAnnexesController::class, 'storeLigneTransport']);
        Route::post('services-annexes/transport/abonnements', [ServicesAnnexesController::class, 'storeAbonnementTransport']);
    });

    // 34. Sauvegardes automatiques & Export complet des données
    Route::middleware('permission:parametres.gerer,dashboard.directeur')->group(function () use ($throttleExports) {
        Route::get('exports/complet', [BackupExportController::class, 'exportComplet'])->middleware("throttle:{$throttleExports}");
        Route::get('exports/historique', [BackupExportController::class, 'historique']);
        Route::post('exports/sauvegarde-maintenant', [BackupExportController::class, 'sauvegarderMaintenant']);
    });

    // 35. Abonnements SaaS & Facturation
    Route::middleware('permission:dashboard.directeur,parametres.gerer')->group(function () {
        Route::get('saas/mon-abonnement', [AbonnementSaasController::class, 'monAbonnement']);
    });
    Route::middleware('permission:etablissements.gerer')->group(function () {
        Route::get('admin/abonnements', [AbonnementSaasController::class, 'indexAdmin']);
        Route::put('admin/etablissements/{etablissement}/abonnement', [AbonnementSaasController::class, 'updatePlan']);
        Route::post('admin/abonnements/{abonnementId}/factures', [AbonnementSaasController::class, 'creerFacture']);
        Route::post('admin/factures-saas/{factureId}/marquer-payee', [AbonnementSaasController::class, 'marquerFacturePayee']);
    });

    // 36. Lot A : Pédagogie avancée (Décrochage, Progression, Orientation, Livret PDF, QCM en ligne)
    Route::middleware('permission:dashboard.directeur,pedagogie.gerer')->group(function () {
        Route::get('pedagogie/alertes-decrochage', [SuiviPedagogiqueController::class, 'alertesDecrochage']);
    });
    Route::get('eleves/{eleve}/progression', [SuiviPedagogiqueController::class, 'progressionEleve']);
    Route::get('eleves/{eleve}/orientation', [SuiviPedagogiqueController::class, 'orientationEleve']);
    Route::get('eleves/{eleve}/livret-scolaire/pdf', [SuiviPedagogiqueController::class, 'livretScolairePdf'])
        ->middleware("throttle:{$throttleExports}");

    Route::get('qcms', [QcmController::class, 'index']);
    Route::get('qcms/{id}', [QcmController::class, 'show']);
    Route::post('qcms/{id}/soumettre', [QcmController::class, 'soumettre']);
    Route::middleware('permission:notes.saisir,pedagogie.gerer')->group(function () {
        Route::post('qcms', [QcmController::class, 'store']);
        Route::post('qcms/{id}/importer-notes', [QcmController::class, 'importerDansNotes']);
    });

    // 37. Lot B : Vie de l'établissement (QR Code, Calendrier, RDV, Sorties, Inventaire matériel)
    Route::get('calendrier', [VieTerrainController::class, 'calendrierIndex']);
    Route::get('rendez-vous', [VieTerrainController::class, 'rendezVousIndex']);
    Route::post('rendez-vous', [VieTerrainController::class, 'rendezVousStore']);
    Route::patch('rendez-vous/{id}/statut', [VieTerrainController::class, 'rendezVousStatut']);

    Route::middleware('permission:vie_scolaire.gerer,discipline.gerer,pedagogie.gerer,eleves.gerer')->group(function () {
        Route::post('pointage/qr', [VieTerrainController::class, 'scannerQr']);
        Route::get('pointage/journal', [VieTerrainController::class, 'journalPointage']);
        Route::post('calendrier', [VieTerrainController::class, 'calendrierStore']);
        Route::get('autorisations-sortie', [VieTerrainController::class, 'sortiesIndex']);
        Route::post('autorisations-sortie', [VieTerrainController::class, 'sortiesStore']);
        Route::get('materiels', [VieTerrainController::class, 'materielsIndex']);
        Route::post('materiels', [VieTerrainController::class, 'materielsStore']);
    });

    // 38. Lot C : Finances avancées (Prévisions de trésorerie)
    Route::middleware('permission:finances.gerer,dashboard.directeur')->group(function () {
        Route::get('finances/previsions-tresorerie', [FinancesAvanceesController::class, 'previsionsTresorerie']);
    });

    // 39. Lot D : Recherche globale Ctrl+K & Onboarding guidé
    Route::middleware('permission:eleves.gerer,dashboard.directeur,finances.gerer,pedagogie.gerer')->group(function () {
        Route::get('recherche-globale', [ExperienceSaasController::class, 'rechercheGlobale']);
        Route::get('onboarding/statut', [ExperienceSaasController::class, 'onboardingStatut']);
    });
});
