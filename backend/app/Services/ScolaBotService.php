<?php

namespace App\Services;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\StatutBulletin;
use App\Enums\StatutInscription;
use App\Enums\TypeAbsence;
use App\Enums\TypeEvaluation;
use App\Models\Absence;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\FaitEleve;
use App\Models\Inscription;
use App\Models\Note;
use App\Models\ParentEleve;
use App\Models\ScolaBotConversation;
use App\Models\ScolaBotMessage;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ScolaBotService
{
    public function __construct(
        protected DashboardService $dashboardService,
        protected DashboardEnseignantService $dashboardEnseignantService,
        protected DashboardParentService $dashboardParentService,
        protected DashboardEleveService $dashboardEleveService,
        protected MoyenneService $moyenneService,
        protected FinanceService $financeService,
        protected PermissionService $permissionService
    ) {}

    /**
     * Retourne la configuration d'accueil et les suggestions adaptées au rôle de l'utilisateur.
     *
     * @return array<string, mixed>
     */
    public function suggestionsPourUtilisateur(User $user): array
    {
        $role = $this->resoudreRole($user);
        $prenom = $this->extrairePrenom($user);
        $iaExterneActive = ! empty(config('services.gemini.key'));

        $suggestions = match (true) {
            $role === Role::ELEVE => [
                ['label' => 'Ma moyenne générale', 'categorie' => 'Resultats', 'prompt' => 'Quelle est ma moyenne générale ?'],
                ['label' => 'Objectif au prochain devoir', 'categorie' => 'Simulation', 'prompt' => 'Combien me faut-il au prochain devoir pour avoir 12 de moyenne ?'],
                ['label' => 'Mes devoirs', 'categorie' => 'Assiduite', 'prompt' => 'Quels sont mes devoirs cette semaine ?'],
                ['label' => 'Apprendre les Maths', 'categorie' => 'Pedagogie', 'prompt' => 'Explique-moi le théorème de Pythagore simplement avec un exemple.'],
                ['label' => 'Comprendre PCT / SVT', 'categorie' => 'Pedagogie', 'prompt' => 'Qu\'est-ce que la photosynthèse en SVT ?'],
                ['label' => 'Français, Anglais & Histoire', 'categorie' => 'Pedagogie', 'prompt' => 'Fais-moi une fiche de révision sur l\'indépendance du Bénin.'],
            ],
            $role === Role::PARENT => [
                ['label' => 'Moyenne générale', 'categorie' => 'Resultats', 'prompt' => 'Quelle est la moyenne générale de mon enfant ?'],
                ['label' => 'Absences récentes', 'categorie' => 'Assiduite', 'prompt' => 'Mon enfant a-t-il des absences ?'],
                ['label' => 'Reste à payer', 'categorie' => 'Finances', 'prompt' => 'Combien dois-je encore payer pour la scolarité ?'],
                ['label' => 'Faits & conduite', 'categorie' => 'Assiduite', 'prompt' => 'Quels sont les derniers faits signalés sur mon enfant ?'],
                ['label' => 'Objectif de note', 'categorie' => 'Simulation', 'prompt' => 'Combien lui faut-il au prochain devoir pour avoir 12 de moyenne ?'],
                ['label' => 'Aide aux révisions', 'categorie' => 'Pedagogie', 'prompt' => 'Explique-moi les fractions simplement.'],
            ],
            $role === Role::ENSEIGNANT => [
                ['label' => 'Élèves sous 10/20', 'categorie' => 'Academique', 'prompt' => 'Quels élèves ont une moyenne inférieure à 10 ?'],
                ['label' => 'Absents de la semaine', 'categorie' => 'Assiduite', 'prompt' => 'Donne-moi les élèves absents cette semaine.'],
                ['label' => 'Notes incomplètes', 'categorie' => 'Evaluations', 'prompt' => 'Quelles évaluations ont des notes manquantes ?'],
                ['label' => 'Préparer un exercice', 'categorie' => 'Pedagogie', 'prompt' => 'Aide-moi à préparer un exercice de mathématiques niveau 5ème.'],
            ],
            $role === Role::ADMIN => [
                ['label' => 'Vue plateforme', 'categorie' => 'Plateforme', 'prompt' => 'Donne-moi un résumé global des établissements et utilisateurs.'],
                ['label' => 'Effectifs', 'categorie' => 'Effectifs', 'prompt' => 'Combien d\'élèves sont inscrits ?'],
                ['label' => 'Impayés', 'categorie' => 'Finances', 'prompt' => 'Quels paiements sont encore impayés ?'],
            ],
            default => $this->suggestionsEncadrement($user),
        };

        return [
            'nom_assistant' => 'ScolaBot',
            'salutation' => "Bonjour, {$prenom}",
            'sous_titre' => 'Je suis votre assistant scolaire connecté aux données autorisées de votre espace Scolaris.',
            'role' => $role->value,
            'role_label' => $role->label(),
            'mode_ia' => $iaExterneActive ? 'hybride_gemini' : 'autonome_scolaris',
            'suggestions' => $suggestions,
        ];
    }

    /**
     * Traite une question de l'utilisateur, persiste l'échange et retourne la réponse structurée.
     *
     * @return array<string, mixed>
     */
    public function traiterQuestion(User $user, string $question, ?int $conversationId = null): array
    {
        $question = trim($question);

        try {
            $reponse = $this->genererReponse($user, $question, $conversationId);
        } catch (\Throwable $e) {
            Log::error('ScolaBot erreur lors de la generation de reponse', [
                'user_id' => $user->id,
                'role' => $user->role instanceof Role ? $user->role->value : (string) $user->role,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            $reponse = [
                'intention' => 'erreur_interne',
                'contenu' => 'Je rencontre une difficulté momentanée pour interroger ces données. Essayez une autre question (effectifs, absences, moyennes, finances ou aide aux révisions) ou réessayez dans quelques instants.',
                'donnees' => [
                    'source' => 'ScolaBot - Service momentanément indisponible',
                ],
            ];
        }

        // Persistance si les tables sont bien migrées (sinon mode éphémère résilient sans 500)
        if (! Schema::hasTable('scolabot_conversations') || ! Schema::hasTable('scolabot_messages')) {
            $nowIso = now()->toIso8601String();

            return [
                'conversation' => [
                    'id' => 0,
                    'titre' => Str::limit($question, 75),
                    'dernier_message_le' => $nowIso,
                ],
                'message_utilisateur' => [
                    'id' => (int) (microtime(true) * 1000),
                    'auteur' => 'user',
                    'contenu' => $question,
                    'intention' => null,
                    'donnees' => null,
                    'created_at' => $nowIso,
                ],
                'message_assistant' => [
                    'id' => (int) (microtime(true) * 1000) + 1,
                    'auteur' => 'assistant',
                    'contenu' => $reponse['contenu'],
                    'intention' => $reponse['intention'],
                    'donnees' => $reponse['donnees'],
                    'created_at' => $nowIso,
                ],
            ];
        }

        if ($conversationId !== null && $conversationId > 0) {
            $conversation = ScolaBotConversation::where('id', $conversationId)
                ->where('user_id', $user->id)
                ->firstOrFail();
        } else {
            $conversation = ScolaBotConversation::create([
                'user_id' => $user->id,
                'etablissement_id' => $user->etablissement_id,
                'titre' => Str::limit($question, 75),
                'dernier_message_le' => now(),
            ]);
        }

        $messageUser = ScolaBotMessage::create([
            'conversation_id' => $conversation->id,
            'auteur' => 'user',
            'contenu' => $question,
        ]);

        $messageBot = ScolaBotMessage::create([
            'conversation_id' => $conversation->id,
            'auteur' => 'assistant',
            'contenu' => $reponse['contenu'],
            'intention' => $reponse['intention'],
            'donnees' => $reponse['donnees'],
        ]);

        $conversation->update(['dernier_message_le' => now()]);

        return [
            'conversation' => [
                'id' => $conversation->id,
                'titre' => $conversation->titre,
                'dernier_message_le' => $conversation->dernier_message_le?->toIso8601String(),
            ],
            'message_utilisateur' => $this->formaterMessage($messageUser),
            'message_assistant' => $this->formaterMessage($messageBot),
        ];
    }

    /**
     * Génère la réponse en appliquant strictement les permissions puis en interrogeant les services métier.
     *
     * @return array{contenu: string, intention: string, donnees: array<string, mixed>}
     */
    protected function genererReponse(User $user, string $question, ?int $conversationId = null): array
    {
        $role = $this->resoudreRole($user);
        $q = $this->normaliser($question);

        // 1. Garde-fou de sécurité et contrôle d'accès strict
        $refus = $this->verifierGardeFou($user, $role, $q);
        if ($refus !== null) {
            return $refus;
        }

        // 2. Salutations / Aide
        if (preg_match('/^(bonjour|bonsoir|salut|hello|coucou|aide|help|merci)\b/', $q)) {
            $prenom = $this->extrairePrenom($user);

            return [
                'intention' => 'salutation',
                'contenu' => $role === Role::ELEVE
                    ? "Bonjour {$prenom}. Je suis ScolaBot, ton tuteur personnel et assistant Scolaris. Je peux consulter tes notes, devoirs et absences, mais aussi t'aider à apprendre et réviser n'importe quelle matière (Maths, PCT, SVT, Français, Anglais, Histoire-Géo, Philosophie, Économie, Informatique…)."
                    : "Bonjour {$prenom}. Je suis ScolaBot, votre assistant scolaire connecté aux données autorisées de votre espace ({$role->label()}). Posez-moi une question sur vos résultats, absences, paiements, effectifs ou demandez-moi une aide pédagogique.",
                'donnees' => [
                    'source' => 'ScolaBot - Accueil',
                    'suggestions_suivi' => array_column($this->suggestionsPourUtilisateur($user)['suggestions'], 'prompt'),
                ],
            ];
        }

        // 3. Questions pédagogiques libres (toutes matières : explication de cours, quiz, exercice, révisions)
        if ($this->estDemandePedagogique($q)) {
            return $this->repondrePedagogie($user, $role, $question, $q, $conversationId);
        }

        // 4. Routage strict par rôle (chaque rôle n'a accès qu'à son propre périmètre)
        return match (true) {
            $role === Role::ELEVE => $this->repondreEleve($user, $question, $q, $conversationId),
            $role === Role::PARENT => $this->repondreParent($user, $question, $q),
            $role === Role::ENSEIGNANT => $this->repondreEnseignant($user, $question, $q),
            $role === Role::ADMIN => $this->repondreAdmin($user, $question, $q),
            default => $this->repondreEncadrement($user, $role, $question, $q),
        };
    }

    /**
     * Bloque immédiatement toute demande sortant du périmètre de permissions de l'utilisateur.
     *
     * @return array{contenu: string, intention: string, donnees: array<string, mixed>}|null
     */
    protected function verifierGardeFou(User $user, Role $role, string $q): ?array
    {
        // Données strictement confidentielles / hors périmètre pour tous
        if (preg_match('/\b(salaire|salaires|remuneration|paie des enseignants|mot de passe|passwords?|token|cle api|sql|drop table)\b/', $q)) {
            return $this->reponseAccesRefuse(
                'Accès refusé : ces informations confidentielles ne sont pas accessibles via ScolaBot. Je ne peux consulter que les données scolaires autorisées pour votre rôle.'
            );
        }

        // Un élève ne peut jamais accéder aux finances ni aux données d'autres élèves
        if ($role === Role::ELEVE) {
            if (preg_match('/\b(impaye|impayes|paiement|paiements|scolarite|recette|caisse|frais|autre eleve|autres eleves|tous les eleves|classement complet|camarade)\b/', $q)) {
                return $this->reponseAccesRefuse(
                    'Accès refusé : en tant qu\'élève, vous ne pouvez consulter que vos propres notes publiées, moyennes, bulletins, absences et aides pédagogiques.'
                );
            }
        }

        // Un parent ne peut jamais accéder aux données globales de l'établissement ou d'un autre élève
        if ($role === Role::PARENT) {
            if (preg_match('/\b(tous les eleves|autre eleve|autres eleves|classement complet|recettes de l etablissement|impayes de l ecole|effectif total de l ecole|statistiques globales)\b/', $q)) {
                return $this->reponseAccesRefuse(
                    'Accès refusé : en tant que parent, vous ne pouvez consulter que les informations de vos propres enfants (bulletins publiés, absences, paiements et suivi).'
                );
            }
        }

        // Un enseignant ne peut jamais consulter les finances ou les impayés
        if ($role === Role::ENSEIGNANT) {
            if (preg_match('/\b(impaye|impayes|paiement|paiements|scolarite|recette|recettes|caisse|recouvrement|frais scolaires|combien dois)\b/', $q)) {
                return $this->reponseAccesRefuse(
                    'Accès refusé : votre rôle Enseignant ne dispose pas de l\'autorisation de consulter les données financières ou les impayés des élèves.'
                );
            }
        }

        // Pour l'encadrement, vérifier finement la permission finances.gerer
        if (in_array($role, Role::rolesEncadrement(), true)) {
            if (preg_match('/\b(impaye|impayes|paiement|paiements|recette|recettes|caisse|recouvrement|finances|frais)\b/', $q)
                && ! $this->permissionService->possedePermission($user, Permission::FINANCES_GERER)
            ) {
                return $this->reponseAccesRefuse(
                    "Accès refusé : votre rôle ({$role->label()}) ne dispose pas de la permission de gestion financière (finances.gerer)."
                );
            }
        }

        return null;
    }

    /**
     * @return array{contenu: string, intention: string, donnees: array<string, mixed>}
     */
    protected function repondreEleve(User $user, string $questionBrute, string $q, ?int $conversationId = null): array
    {
        $eleve = Eleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
        if (! $eleve) {
            return $this->repondrePedagogie($user, Role::ELEVE, $questionBrute, $q, $conversationId);
        }

        $data = $this->dashboardEleveService->tableauDeBord($eleve);

        // A. Simulation objectif de note
        if (preg_match('/\b(combien.*(faut|falloir|devoir|avoir)|simuler|objectif.*moyenne|pour avoir \d+)\b/', $q)) {
            return $this->simulerNoteObjectifParent([
                'eleve_id' => $eleve->id,
                'nom' => $eleve->nom,
                'prenoms' => $eleve->prenoms,
            ], $q);
        }

        // A2. Emploi du temps / prochain cours (uniquement les vraies demandes d'horaire)
        if (preg_match('/\b(emploi du temps|horaire|horaires|prochain cours|planning|mes cours)\b/', $q)) {
            $classeId = $data['eleve']['classe']['id'] ?? null;
            if (! $classeId) {
                return [
                    'intention' => 'eleve_emploi_du_temps',
                    'contenu' => 'Aucune classe active n\'est associée à ton dossier pour consulter l\'emploi du temps.',
                    'donnees' => ['source' => 'Emploi du temps Scolaris'],
                ];
            }
            $creneaux = \App\Models\CreneauEmploiDuTemps::withoutGlobalScopes()
                ->where('classe_id', $classeId)
                ->whereNull('deleted_at')
                ->with(['matiere' => fn ($m) => $m->withoutGlobalScopes()])
                ->orderBy('jour_semaine')
                ->orderBy('heure_debut')
                ->limit(10)
                ->get();

            if ($creneaux->isEmpty()) {
                return [
                    'intention' => 'eleve_emploi_du_temps',
                    'contenu' => 'L\'emploi du temps de ta classe n\'a pas encore été publié par l\'établissement.',
                    'donnees' => ['source' => 'Emploi du temps Scolaris'],
                ];
            }

            $lignesEdt = $creneaux->map(fn ($c) => [
                'jour' => \App\Models\CreneauEmploiDuTemps::JOURS[$c->jour_semaine] ?? (string) $c->jour_semaine,
                'horaire' => "{$c->heure_debut} - {$c->heure_fin}",
                'matiere' => $c->matiere?->libelle ?? '-',
                'salle' => $c->salle ?? '-',
            ])->values()->all();

            return [
                'intention' => 'eleve_emploi_du_temps',
                'contenu' => "Voici les créneaux programmés pour ta classe ({$data['eleve']['classe']['libelle']}) :",
                'donnees' => [
                    'source' => 'Emploi du temps Scolaris',
                    'colonnes' => ['Jour', 'Horaire', 'Matière', 'Salle'],
                    'lignes' => $lignesEdt,
                ],
            ];
        }

        // A3. Devoirs / Cahier de texte (uniquement les devoirs donnés en classe)
        if (preg_match('/\b(cahier de texte|travail a faire|mes devoirs|devoirs de la semaine|devoirs cette semaine|quels sont mes devoirs|devoirs a faire)\b/', $q)
            && ! preg_match('/\b(moyenne|note|notes)\b/', $q)
        ) {
            $classeId = $data['eleve']['classe']['id'] ?? null;
            $devoirs = $classeId
                ? \App\Models\CahierTexte::withoutGlobalScopes()
                    ->where('classe_id', $classeId)
                    ->where('publie', true)
                    ->whereNotNull('devoirs')
                    ->where('devoirs', '!=', '')
                    ->whereNull('deleted_at')
                    ->with(['matiere' => fn ($m) => $m->withoutGlobalScopes()])
                    ->orderByDesc('date_seance')
                    ->limit(8)
                    ->get()
                : collect();

            if ($devoirs->isEmpty()) {
                return [
                    'intention' => 'eleve_devoirs',
                    'contenu' => 'Aucun devoir à faire n\'est actuellement enregistré dans le cahier de texte de ta classe.',
                    'donnees' => ['source' => 'Cahier de texte Scolaris'],
                ];
            }

            return [
                'intention' => 'eleve_devoirs',
                'contenu' => "Tu as {$devoirs->count()} devoir(s) enregistré(s) dans le cahier de texte :",
                'donnees' => [
                    'source' => 'Cahier de texte Scolaris',
                    'colonnes' => ['Matière', 'Séance', 'Devoir à faire', 'Échéance'],
                    'lignes' => $devoirs->map(fn ($ct) => [
                        'matiere' => $ct->matiere?->libelle ?? '-',
                        'seance' => $ct->titre,
                        'devoir' => $ct->devoirs,
                        'echeance' => $ct->date_limite_devoir?->format('d/m/Y') ?? '-',
                    ])->values()->all(),
                ],
            ];
        }

        // B. Absences & retards
        if (preg_match('/\b(absence|absences|absent|retard|retards|assiduite)\b/', $q)) {
            $ass = $data['assiduite'];
            $nj = (int) ($ass['non_justifiees'] ?? 0);
            $j = (int) ($ass['justifiees'] ?? 0);
            $ret = (int) ($ass['retards'] ?? 0);

            return [
                'intention' => 'eleve_absences',
                'contenu' => "Voici ton bilan d'assiduité : {$nj} absence(s) non justifiée(s), {$j} justifiée(s) et {$ret} retard(s).",
                'donnees' => [
                    'source' => 'Assiduité Élève Scolaris',
                    'kpis' => [
                        ['label' => 'Absences NJ', 'valeur' => (string) $nj, 'tonalite' => $nj > 0 ? 'alerte' : 'succes'],
                        ['label' => 'Justifiées', 'valeur' => (string) $j, 'tonalite' => 'info'],
                        ['label' => 'Retards', 'valeur' => (string) $ret, 'tonalite' => $ret > 0 ? 'alerte' : 'succes'],
                    ],
                ],
            ];
        }

        // C. Notes / moyennes / bulletins publiés (uniquement si l'élève demande ses résultats)
        if (preg_match('/\b(ma moyenne|mes moyennes|mes notes|ma note|mon bulletin|mes bulletins|mes resultats|mon rang|bulletin|moyenne generale|bilan)\b/', $q)) {
            $b = $data['dernier_bulletin'] ?? null;
            $notesRecentes = $data['notes_recentes'] ?? [];
            $lignes = array_map(fn ($n) => [
                (string) $n['matiere'],
                (string) $n['evaluation_titre'],
                $n['absent'] ? 'Absent' : ($n['valeur'] !== null ? number_format((float) $n['valeur'], 2, ',', ' ').'/'.(int) $n['bareme'] : '-'),
                (string) ($n['date_evaluation'] ?? '-'),
            ], array_slice($notesRecentes, 0, 8));

            $moyStr = ($b && $b['moyenne_generale'] !== null)
                ? number_format((float) $b['moyenne_generale'], 2, ',', ' ').'/20'
                : 'Aucun bulletin publié';

            return [
                'intention' => 'eleve_moyennes',
                'contenu' => $b && $b['moyenne_generale'] !== null
                    ? "Ta dernière moyenne générale publiée est de {$moyStr} ({$b['periode']}" . ($b['rang'] ? ", rang : {$b['rang']}e" : '') . '). Voici tes dernières notes publiées :'
                    : "Aucun bulletin n'est encore publié pour cette période. Tu as ".count($notesRecentes).' note(s) publiée(s) enregistrée(s).',
                'donnees' => [
                    'source' => 'Résultats Élève Scolaris',
                    'kpis' => [
                        ['label' => 'Moyenne générale', 'valeur' => $moyStr, 'tonalite' => 'info'],
                        ['label' => 'Notes publiées', 'valeur' => (string) ($data['total_notes_publiees'] ?? 0), 'tonalite' => 'succes'],
                    ],
                    'tableau' => $lignes !== [] ? [
                        'colonnes' => ['Matière', 'Évaluation', 'Note', 'Date'],
                        'lignes' => $lignes,
                    ] : null,
                    'suggestions_suivi' => [
                        'Combien me faut-il au prochain devoir pour avoir 12 de moyenne ?',
                        'Explique-moi le théorème de Pythagore simplement.',
                    ],
                ],
            ];
        }

        // D. Toute autre question d'un élève -> Tuteur pédagogique universel (toutes matières)
        return $this->repondrePedagogie($user, Role::ELEVE, $questionBrute, $q, $conversationId);
    }

    /**
     * @return array{contenu: string, intention: string, donnees: array<string, mixed>}
     */
    protected function repondreParent(User $user, string $questionBrute, string $q): array
    {
        $parent = ParentEleve::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->first();

        if (! $parent) {
            return [
                'intention' => 'parent_profil_incomplet',
                'contenu' => 'Aucun profil parent n\'est encore rattaché à votre compte. Contactez l\'administration de l\'établissement pour associer vos enfants.',
                'donnees' => ['source' => 'Profil parent'],
            ];
        }

        $data = $this->dashboardParentService->tableauDeBord($parent);
        $enfants = $data['enfants'] ?? [];

        if ($enfants === []) {
            return [
                'intention' => 'parent_aucun_enfant',
                'contenu' => 'Aucun élève n\'est actuellement rattaché à votre compte parent.',
                'donnees' => ['source' => 'Dossier parent'],
            ];
        }

        // Cibler un enfant précis si son prénom/nom est mentionné dans la question
        $enfantCible = $this->detecterEnfantDansQuestion($enfants, $q);
        $enfantsFiltres = $enfantCible !== null ? [$enfantCible] : $enfants;

        // A. Simulation : "Combien faut-il au prochain devoir pour avoir 12 de moyenne ?"
        if (preg_match('/\b(combien.*(faut|falloir|devoir|avoir)|simuler|objectif.*moyenne|pour avoir \d+)\b/', $q)) {
            return $this->simulerNoteObjectifParent($enfantCible ?? $enfants[0], $q);
        }

        // A2. Faits actuels / conduite / discipline / félicitations (visible_parent = true uniquement)
        if (preg_match('/\b(fait|faits|conduite|incident|incidents|sanction|sanctions|felicitation|felicitations|remarque|remarques|comportement|signale|signales)\b/', $q)) {
            $eleveIds = array_values(array_filter(array_map(fn ($e) => (int) ($e['eleve_id'] ?? $e['id'] ?? 0), $enfantsFiltres)));
            $faits = FaitEleve::withoutGlobalScopes()
                ->whereIn('eleve_id', $eleveIds)
                ->where('visible_parent', true)
                ->with('eleve')
                ->orderByDesc('date_fait')
                ->orderByDesc('id')
                ->limit(10)
                ->get();

            $lignes = $faits->map(fn (FaitEleve $f) => [
                $f->date_fait?->format('d/m/Y') ?? '-',
                trim(($f->eleve?->prenoms ?? '').' '.($f->eleve?->nom ?? '')),
                ucfirst((string) $f->type),
                ucfirst((string) $f->gravite),
                (string) $f->titre,
            ])->all();

            return [
                'intention' => 'parent_faits',
                'contenu' => count($lignes) > 0
                    ? 'Voici les '.count($lignes).' dernier(s) fait(s) de suivi partagés pour votre/vos enfant(s) :'
                    : 'Aucun fait particulier (incident, remarque ou félicitation) n\'a été signalé pour votre/vos enfant(s).',
                'donnees' => [
                    'source' => 'Suivi individuel & Conduite Scolaris',
                    'kpis' => [
                        ['label' => 'Faits partagés', 'valeur' => (string) count($lignes), 'tonalite' => count($lignes) > 0 ? 'info' : 'succes'],
                    ],
                    'tableau' => $lignes !== [] ? [
                        'colonnes' => ['Date', 'Élève', 'Catégorie', 'Niveau', 'Titre'],
                        'lignes' => $lignes,
                    ] : null,
                ],
            ];
        }

        // B. Absences / retards / assiduité
        if (preg_match('/\b(absence|absences|absent|retard|retards|assiduite|discipline)\b/', $q)) {
            $kpis = [];
            $lignes = [];
            $phrases = [];

            foreach ($enfantsFiltres as $e) {
                $nom = trim(($e['prenoms'] ?? '').' '.($e['nom'] ?? ''));
                $abs = $e['absences'] ?? [];
                $total = (int) ($abs['total'] ?? 0);
                $nj = (int) ($abs['non_justifiees'] ?? 0);
                $j = (int) ($abs['justifiees'] ?? 0);
                $retards = (int) ($abs['retards'] ?? 0);

                $kpis[] = ['label' => "Absences NJ ({$e['prenoms']})", 'valeur' => (string) $nj, 'tonalite' => $nj > 0 ? 'alerte' : 'succes'];
                $lignes[] = [$nom, $this->libelleClasse($e['classe'] ?? null), (string) $total, (string) $nj, (string) $j, (string) $retards];
                $phrases[] = "{$nom} : {$total} absence(s) au total ({$nj} non justifiée(s), {$j} justifiée(s)) et {$retards} retard(s).";
            }

            return [
                'intention' => 'parent_absences',
                'contenu' => "Voici le bilan d'assiduité sur la période en cours :\n".implode("\n", $phrases),
                'donnees' => [
                    'source' => 'Assiduité Scolaris (données vérifiées)',
                    'kpis' => $kpis,
                    'tableau' => [
                        'colonnes' => ['Élève', 'Classe', 'Total abs.', 'Non just.', 'Justifiées', 'Retards'],
                        'lignes' => $lignes,
                    ],
                    'suggestions_suivi' => [
                        'Quelle est la moyenne générale de mon enfant ?',
                        'Combien dois-je encore payer pour la scolarité ?',
                    ],
                ],
            ];
        }

        // C. Finances / paiements / reste à payer / scolarité
        if (preg_match('/\b(payer|paiement|paiements|scolarite|solde|reste|frais|impaye|echeance|combien dois|facture|fcfa)\b/', $q)) {
            $totalSoldeGlobal = 0;
            $kpis = [];
            $lignes = [];
            $phrases = [];

            foreach ($enfantsFiltres as $e) {
                $nom = trim(($e['prenoms'] ?? '').' '.($e['nom'] ?? ''));
                $fin = $e['finances'] ?? [];
                $du = (int) ($fin['total_du'] ?? 0);
                $paye = (int) ($fin['total_paye'] ?? 0);
                $solde = (int) ($fin['solde'] ?? 0);
                $totalSoldeGlobal += $solde;

                $kpis[] = ['label' => "Reste ({$e['prenoms']})", 'valeur' => $this->formatFCFA($solde), 'tonalite' => $solde > 0 ? 'alerte' : 'succes'];
                $lignes[] = [$nom, $this->formatFCFA($du), $this->formatFCFA($paye), $this->formatFCFA($solde)];
                $phrases[] = "{$nom} : total dû {$this->formatFCFA($du)}, déjà payé {$this->formatFCFA($paye)}, reste à payer {$this->formatFCFA($solde)}.";
            }

            return [
                'intention' => 'parent_finances',
                'contenu' => "Voici la situation financière de la scolarité :\n".implode("\n", $phrases)."\nTotal restant à régler : {$this->formatFCFA($totalSoldeGlobal)}.",
                'donnees' => [
                    'source' => 'Comptabilité Scolaris (FCFA)',
                    'kpis' => $kpis,
                    'tableau' => [
                        'colonnes' => ['Élève', 'Total dû', 'Payé', 'Reste à payer'],
                        'lignes' => $lignes,
                    ],
                    'suggestions_suivi' => [
                        'Quelle est la moyenne générale de mon enfant ?',
                        'Mon enfant a-t-il des absences ?',
                    ],
                ],
            ];
        }

        // D. Moyennes / notes / bulletin / résultats
        if (preg_match('/\b(moyenne|moyennes|note|notes|bulletin|bulletins|resultat|resultats|rang|trimestre|semestre)\b/', $q)) {
            $kpis = [];
            $lignes = [];
            $phrases = [];

            foreach ($enfantsFiltres as $e) {
                $nom = trim(($e['prenoms'] ?? '').' '.($e['nom'] ?? ''));
                $b = $e['dernier_bulletin'] ?? null;
                if ($b && $b['moyenne_generale'] !== null) {
                    $moy = number_format((float) $b['moyenne_generale'], 2, ',', ' ');
                    $rang = $b['rang'] ? "{$b['rang']}e" : '-';
                    $periode = $b['periode'] ?? 'Période';
                    $classeNom = $this->libelleClasse($e['classe'] ?? null);
                    $kpis[] = ['label' => "Moyenne ({$e['prenoms']})", 'valeur' => "{$moy}/20", 'tonalite' => (float) $b['moyenne_generale'] >= 10 ? 'succes' : 'alerte'];
                    $lignes[] = [$nom, $classeNom, (string) $periode, "{$moy}/20", $rang];
                    $phrases[] = "{$nom} ({$classeNom}) : moyenne générale de {$moy}/20 ({$periode}, rang : {$rang}).";
                } else {
                    $lignes[] = [$nom, $this->libelleClasse($e['classe'] ?? null), 'Aucun bulletin publié', '-', '-'];
                    $phrases[] = "{$nom} : aucun bulletin n'a encore été publié pour cette année scolaire.";
                }
            }

            return [
                'intention' => 'parent_moyennes',
                'contenu' => "Voici les derniers résultats publiés :\n".implode("\n", $phrases),
                'donnees' => [
                    'source' => 'Bulletins publiés Scolaris',
                    'kpis' => $kpis,
                    'tableau' => [
                        'colonnes' => ['Élève', 'Classe', 'Période', 'Moyenne', 'Rang'],
                        'lignes' => $lignes,
                    ],
                    'suggestions_suivi' => [
                        'Combien lui faut-il au prochain devoir pour avoir 12 de moyenne ?',
                        'Mon enfant a-t-il des absences ?',
                    ],
                ],
            ];
        }

        // E. Synthèse générale des enfants par défaut
        $lignes = [];
        foreach ($enfantsFiltres as $e) {
            $nom = trim(($e['prenoms'] ?? '').' '.($e['nom'] ?? ''));
            $moy = isset($e['dernier_bulletin']['moyenne_generale'])
                ? number_format((float) $e['dernier_bulletin']['moyenne_generale'], 2, ',', ' ').'/20'
                : 'Non publié';
            $absNj = (int) ($e['absences']['non_justifiees'] ?? 0);
            $solde = $this->formatFCFA((int) ($e['finances']['solde'] ?? 0));
            $lignes[] = [$nom, $this->libelleClasse($e['classe'] ?? null), $moy, (string) $absNj, $solde];
        }

        return [
            'intention' => 'parent_synthese',
            'contenu' => 'Voici la synthèse actuelle pour votre/vos enfant(s). Vous pouvez me demander des détails sur les moyennes, les absences, le reste à payer ou une aide aux révisions.',
            'donnees' => [
                'source' => 'Tableau de bord Parent Scolaris',
                'tableau' => [
                    'colonnes' => ['Élève', 'Classe', 'Dernière moyenne', 'Absences NJ', 'Reste à payer'],
                    'lignes' => $lignes,
                ],
                'suggestions_suivi' => [
                    'Combien lui faut-il au prochain devoir pour avoir 12 de moyenne ?',
                    'Explique-moi les fractions simplement.',
                ],
            ],
        ];
    }

    /**
     * Simule la note nécessaire au prochain devoir selon la formule officielle (moy. interros + D1 + D2) / 3.
     *
     * @param  array<string, mixed>  $enfant
     * @return array{contenu: string, intention: string, donnees: array<string, mixed>}
     */
    protected function simulerNoteObjectifParent(array $enfant, string $q): array
    {
        $objectif = 12.0;
        if (preg_match('/\b(\d{1,2}(?:[.,]\d)?)\b/', $q, $m)) {
            $val = (float) str_replace(',', '.', $m[1]);
            if ($val >= 5 && $val <= 20) {
                $objectif = $val;
            }
        }

        $eleveId = (int) ($enfant['eleve_id'] ?? $enfant['id'] ?? 0);
        $nomEnfant = trim(($enfant['prenoms'] ?? '').' '.($enfant['nom'] ?? ''));

        $notes = Note::withoutGlobalScopes()
            ->where('eleve_id', $eleveId)
            ->where('absent', false)
            ->whereNotNull('valeur')
            ->whereHas('evaluation', fn ($query) => $query
                ->where('statut', 'publiee')
                ->whereIn('type', [TypeEvaluation::INTERROGATION->value, TypeEvaluation::DEVOIR->value])
            )
            ->with(['evaluation.matiere'])
            ->get();

        if ($notes->isEmpty()) {
            // Exemple pédagogique basé sur la formule officielle MESTFP
            $noteIndicative = number_format($objectif, 2, ',', ' ');

            return [
                'intention' => 'simulation_note',
                'contenu' => "Aucune note d'évaluation publiée n'est encore enregistrée pour {$nomEnfant} sur cette période. Selon la formule officielle Scolaris (Moyenne = (Moyenne des interrogations + Devoir 1 + Devoir 2) / 3), il faudra viser au moins {$noteIndicative}/20 sur les prochaines évaluations.",
                'donnees' => [
                    'source' => 'Simulateur de moyenne Scolaris',
                    'kpis' => [
                        ['label' => 'Objectif visé', 'valeur' => "{$noteIndicative}/20", 'tonalite' => 'info'],
                    ],
                ],
            ];
        }

        // Regrouper par matière et filtrer si une matière est mentionnée dans la question
        $parMatiere = $notes->groupBy(fn ($n) => $n->evaluation->matiere->libelle ?? 'Matière');
        $lignes = [];
        $kpis = [];

        foreach ($parMatiere as $libelleMatiere => $notesMatiere) {
            if (str_contains($q, 'math') && ! str_contains($this->normaliser($libelleMatiere), 'math')) {
                continue;
            }
            if (str_contains($q, 'francais') && ! str_contains($this->normaliser($libelleMatiere), 'francais')) {
                continue;
            }

            $interros = $notesMatiere->filter(fn ($n) => $n->evaluation->type === TypeEvaluation::INTERROGATION)->pluck('valeur')->map(fn ($v) => (float) $v);
            $devoirs = $notesMatiere->filter(fn ($n) => $n->evaluation->type === TypeEvaluation::DEVOIR)->pluck('valeur')->map(fn ($v) => (float) $v)->values();

            $moyInterro = $interros->isNotEmpty() ? round($interros->avg(), 2) : null;
            $d1 = $devoirs->get(0);

            if ($moyInterro !== null && $d1 !== null) {
                $noteRequise = round((3 * $objectif) - $moyInterro - $d1, 2);
            } elseif ($moyInterro !== null) {
                $noteRequise = round(((3 * $objectif) - $moyInterro) / 2, 2);
            } else {
                $noteRequise = $objectif;
            }

            $verdict = $noteRequise <= 0
                ? 'Objectif déjà atteint'
                : ($noteRequise > 20 ? 'Difficile (> 20/20)' : number_format($noteRequise, 2, ',', ' ').'/20 requis');

            $lignes[] = [
                $libelleMatiere,
                $moyInterro !== null ? number_format($moyInterro, 2, ',', ' ') : '-',
                $d1 !== null ? number_format($d1, 2, ',', ' ') : '-',
                $verdict,
            ];
            if (count($kpis) < 3) {
                $kpis[] = [
                    'label' => $libelleMatiere,
                    'valeur' => $verdict,
                    'tonalite' => $noteRequise <= 14 ? 'succes' : ($noteRequise <= 20 ? 'info' : 'alerte'),
                ];
            }
        }

        if ($lignes === []) {
            return [
                'intention' => 'simulation_note',
                'contenu' => "Aucune note publiée n'a été trouvée pour cette matière précise chez {$nomEnfant}.",
                'donnees' => ['source' => 'Simulateur de moyenne Scolaris'],
            ];
        }

        $objStr = number_format($objectif, 2, ',', ' ');

        return [
            'intention' => 'simulation_note',
            'contenu' => "Simulation pour {$nomEnfant} afin d'atteindre {$objStr}/20 (formule officielle : (Moy. interros + Devoir 1 + Devoir 2) / 3) :",
            'donnees' => [
                'source' => 'Simulateur officiel MESTFP / Scolaris',
                'kpis' => $kpis,
                'tableau' => [
                    'colonnes' => ['Matière', 'Moy. Interros', 'Devoir 1', 'Note requise au prochain devoir'],
                    'lignes' => $lignes,
                ],
            ],
        ];
    }

    /**
     * @return array{contenu: string, intention: string, donnees: array<string, mixed>}
     */
    protected function repondreEnseignant(User $user, string $questionBrute, string $q): array
    {
        $enseignant = Enseignant::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->first();

        if (! $enseignant) {
            return [
                'intention' => 'enseignant_profil_incomplet',
                'contenu' => 'Votre compte enseignant n\'est pas encore relié à une fiche enseignant. Contactez la direction.',
                'donnees' => ['source' => 'Profil enseignant'],
            ];
        }

        $data = $this->dashboardEnseignantService->tableauDeBord($enseignant);

        // 0. Recherche de fiche élève précise (strictement limitée aux classes affectées à cet enseignant)
        if ($this->estDemandeFicheEleve($q)) {
            $classesIds = array_values(array_unique(array_filter(array_map(
                fn ($c) => (int) ($c['classe_id'] ?? 0),
                $data['mes_classes'] ?? []
            ))));

            return $this->rechercherFicheEleve($user, Role::ENSEIGNANT, $questionBrute, $q, $classesIds);
        }

        // A. Élèves avec moyenne inférieure à X (défaut 10)
        if (preg_match('/\b(inferieur|inferieure|dessous|moins de|sous|difficulte|echec)\b/', $q) && preg_match('/\b(moyenne|eleve|eleves|note|notes|10|\d+)\b/', $q)) {
            $seuil = 10.0;
            if (preg_match('/\b(\d{1,2}(?:[.,]\d)?)\b/', $q, $m)) {
                $val = (float) str_replace(',', '.', $m[1]);
                if ($val >= 1 && $val <= 20) {
                    $seuil = $val;
                }
            }

            return $this->elevesEnDifficulteEnseignant($enseignant, $seuil);
        }

        // B. Absences récentes dans ses classes
        if (preg_match('/\b(absence|absences|absent|absents|retard|retards|appel|semaine)\b/', $q)) {
            $absences = $data['assiduite']['absences_recentes'] ?? [];
            $totalNj = (int) ($data['assiduite']['total_non_justifiees_7j'] ?? 0);

            $lignes = [];
            foreach (array_slice($absences, 0, 12) as $a) {
                $lignes[] = [
                    (string) ($a['eleve_nom'] ?? $a['eleve'] ?? '-'),
                    (string) ($a['classe'] ?? '-'),
                    (string) ($a['date'] ?? '-'),
                    (string) ($a['motif'] ?? 'Non précisé'),
                ];
            }

            return [
                'intention' => 'enseignant_absences',
                'contenu' => $totalNj > 0
                    ? "Il y a {$totalNj} absence(s) non justifiée(s) sur les 7 derniers jours dans vos classes affectées."
                    : 'Aucune absence non justifiée n\'a été enregistrée dans vos classes au cours des 7 derniers jours.',
                'donnees' => [
                    'source' => 'Assiduité de vos classes (7 derniers jours)',
                    'kpis' => [
                        ['label' => 'Absences NJ (7j)', 'valeur' => (string) $totalNj, 'tonalite' => $totalNj > 0 ? 'alerte' : 'succes'],
                    ],
                    'tableau' => $lignes !== [] ? [
                        'colonnes' => ['Élève', 'Classe', 'Date', 'Motif'],
                        'lignes' => $lignes,
                    ] : null,
                ],
            ];
        }

        // C. Évaluations / saisies incomplètes
        if (preg_match('/\b(evaluation|evaluations|incomplet|incomplete|manquant|manquante|manquantes|saisie|devoir|devoirs)\b/', $q)) {
            $evals = $data['evaluations'] ?? [];
            $incompletes = $evals['saisie_incomplete'] ?? [];
            $parStatut = $evals['par_statut'] ?? ['brouillon' => 0, 'validee' => 0, 'publiee' => 0];

            $lignes = [];
            foreach (array_slice($incompletes, 0, 10) as $ev) {
                $lignes[] = [
                    (string) ($ev['titre'] ?? 'Évaluation'),
                    (string) ($ev['classe'] ?? '-'),
                    (string) ($ev['matiere'] ?? '-'),
                    (string) ($ev['notes_manquantes'] ?? 0),
                ];
            }

            return [
                'intention' => 'enseignant_evaluations',
                'contenu' => count($incompletes) > 0
                    ? 'Vous avez '.count($incompletes).' évaluation(s) avec des notes manquantes à compléter.'
                    : 'Toutes vos évaluations ont leurs notes complètes.',
                'donnees' => [
                    'source' => 'Suivi des évaluations Enseignant',
                    'kpis' => [
                        ['label' => 'Brouillons', 'valeur' => (string) ($parStatut['brouillon'] ?? 0), 'tonalite' => 'info'],
                        ['label' => 'Validées', 'valeur' => (string) ($parStatut['validee'] ?? 0), 'tonalite' => 'info'],
                        ['label' => 'Publiées', 'valeur' => (string) ($parStatut['publiee'] ?? 0), 'tonalite' => 'succes'],
                    ],
                    'tableau' => $lignes !== [] ? [
                        'colonnes' => ['Évaluation', 'Classe', 'Matière', 'Notes manquantes'],
                        'lignes' => $lignes,
                    ] : null,
                ],
            ];
        }

        // D. Synthèse des classes et moyennes de l'enseignant
        $classes = $data['mes_classes'] ?? [];
        $moyennes = $data['moyennes'] ?? [];
        $lignes = [];

        foreach ($classes as $c) {
            $lignes[] = [
                (string) ($c['classe_libelle'] ?? $c['classe'] ?? '-'),
                (string) ($c['matiere_libelle'] ?? $c['matiere'] ?? '-'),
                (string) ($c['effectif'] ?? 0),
                ! empty($c['est_professeur_principal']) ? 'Oui' : 'Non',
            ];
        }

        return [
            'intention' => 'enseignant_synthese',
            'contenu' => 'Vous intervenez actuellement sur '.count($classes).' affectation(s) pour l\'année en cours. Vous pouvez me demander la liste des élèves sous 10/20, les absents de la semaine, ou la préparation d\'un exercice.',
            'donnees' => [
                'source' => 'Mes affectations Enseignant',
                'kpis' => [
                    ['label' => 'Affectations', 'valeur' => (string) count($classes), 'tonalite' => 'info'],
                    ['label' => 'Moyennes calculées', 'valeur' => (string) count($moyennes), 'tonalite' => 'succes'],
                ],
                'tableau' => $lignes !== [] ? [
                    'colonnes' => ['Classe', 'Matière', 'Effectif', 'Prof. Principal'],
                    'lignes' => $lignes,
                ] : null,
                'suggestions_suivi' => [
                    'Quels élèves ont une moyenne inférieure à 10 ?',
                    'Donne-moi les élèves absents cette semaine.',
                ],
            ],
        ];
    }

    /**
     * Liste les élèves dont la moyenne est inférieure au seuil dans les classes affectées à l'enseignant.
     *
     * @return array{contenu: string, intention: string, donnees: array<string, mixed>}
     */
    protected function elevesEnDifficulteEnseignant(Enseignant $enseignant, float $seuil): array
    {
        $etabId = (int) $enseignant->etablissement_id;
        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('est_courante', true)
            ->first();

        $periode = $annee?->periodes()->orderBy('numero')->first();
        if (! $annee || ! $periode) {
            return [
                'intention' => 'enseignant_eleves_difficulte',
                'contenu' => 'Aucune année scolaire ou période active n\'est configurée pour calculer les moyennes.',
                'donnees' => ['source' => 'MoyenneService Scolaris'],
            ];
        }

        $affectations = Affectation::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('enseignant_id', $enseignant->id)
            ->where('annee_scolaire_id', $annee->id)
            ->with(['classe', 'matiere'])
            ->get();

        $classeIds = $affectations->pluck('classe_id')->unique()->values()->all();
        $matiereIds = $affectations->pluck('matiere_id')->unique()->values()->all();

        $lignes = [];
        if ($classeIds !== [] && $matiereIds !== []) {
            // 1 seule requête pour toutes les inscriptions actives des classes affectées
            $inscriptionsParClasse = Inscription::withoutGlobalScopes()
                ->whereIn('classe_id', $classeIds)
                ->where('annee_scolaire_id', $annee->id)
                ->where('statut', StatutInscription::ACTIVE->value)
                ->with('eleve:id,nom,prenoms')
                ->get()
                ->groupBy('classe_id');

            // 1 seule requête pour toutes les notes publiées (interro/devoir) de la période
            $notes = Note::withoutGlobalScopes()
                ->join('evaluations', 'evaluations.id', '=', 'notes.evaluation_id')
                ->where('evaluations.etablissement_id', $etabId)
                ->where('evaluations.periode_id', $periode->id)
                ->where('evaluations.statut', 'publiee')
                ->whereIn('evaluations.classe_id', $classeIds)
                ->whereIn('evaluations.matiere_id', $matiereIds)
                ->whereIn('evaluations.type', [TypeEvaluation::INTERROGATION->value, TypeEvaluation::DEVOIR->value])
                ->where('notes.absent', false)
                ->whereNotNull('notes.valeur')
                ->whereNull('notes.deleted_at')
                ->whereNull('evaluations.deleted_at')
                ->select('notes.eleve_id', 'notes.valeur', 'evaluations.classe_id', 'evaluations.matiere_id', 'evaluations.type', 'evaluations.bareme')
                ->get()
                ->groupBy(fn ($r) => "{$r->classe_id}|{$r->matiere_id}|{$r->eleve_id}");

            foreach ($affectations as $aff) {
                foreach ($inscriptionsParClasse->get($aff->classe_id, collect()) as $insc) {
                    if (! $insc->eleve) {
                        continue;
                    }
                    $bucket = $notes->get("{$aff->classe_id}|{$aff->matiere_id}|{$insc->eleve_id}");
                    if (! $bucket || $bucket->isEmpty()) {
                        continue;
                    }

                    $interros = [];
                    $devoirs = [];
                    foreach ($bucket as $row) {
                        $bareme = (float) ($row->bareme ?: 20);
                        $noteSur20 = $bareme > 0 ? ((float) $row->valeur * 20.0) / $bareme : (float) $row->valeur;
                        if ($row->type === TypeEvaluation::INTERROGATION->value) {
                            $interros[] = $noteSur20;
                        } else {
                            $devoirs[] = $noteSur20;
                        }
                    }

                    $composantes = [];
                    if ($interros !== []) {
                        $composantes[] = array_sum($interros) / count($interros);
                    }
                    foreach (array_slice($devoirs, 0, 2) as $d) {
                        $composantes[] = $d;
                    }
                    if ($composantes === []) {
                        continue;
                    }

                    $moy = round(array_sum($composantes) / count($composantes), 2);
                    if ($moy < $seuil) {
                        $lignes[] = [
                            trim($insc->eleve->prenoms.' '.$insc->eleve->nom),
                            (string) ($aff->classe?->libelle ?? '-'),
                            (string) ($aff->matiere?->libelle ?? '-'),
                            number_format($moy, 2, ',', ' ').'/20',
                        ];
                    }
                }
            }
        }

        $seuilStr = number_format($seuil, 2, ',', ' ');

        return [
            'intention' => 'enseignant_eleves_difficulte',
            'contenu' => count($lignes) > 0
                ? count($lignes)." élève(s) ont une moyenne inférieure à {$seuilStr}/20 dans vos classes et matières ({$periode->libelle})."
                : "Aucun élève n'a de moyenne inférieure à {$seuilStr}/20 dans vos classes pour {$periode->libelle} (ou les notes ne sont pas encore saisies).",
            'donnees' => [
                'source' => "MoyenneService ({$periode->libelle})",
                'kpis' => [
                    ['label' => "Sous {$seuilStr}/20", 'valeur' => (string) count($lignes), 'tonalite' => count($lignes) > 0 ? 'alerte' : 'succes'],
                ],
                'tableau' => $lignes !== [] ? [
                    'colonnes' => ['Élève', 'Classe', 'Matière', 'Moyenne'],
                    'lignes' => array_slice($lignes, 0, 20),
                ] : null,
            ],
        ];
    }

    /**
     * @return array{contenu: string, intention: string, donnees: array<string, mixed>}
     */
    protected function repondreEncadrement(User $user, Role $role, string $questionBrute, string $q): array
    {
        $etabId = (int) $user->etablissement_id;
        if (! $etabId) {
            return [
                'intention' => 'direction_sans_etab',
                'contenu' => 'Votre compte n\'est rattaché à aucun établissement.',
                'donnees' => ['source' => 'Administration Scolaris'],
            ];
        }

        // 0. Recherche d'une fiche élève précise (nom, prénom ou matricule dans cet établissement)
        if ($this->estDemandeFicheEleve($q)) {
            return $this->rechercherFicheEleve($user, $role, $questionBrute, $q);
        }

        // 0b. Faits actuels / conduite / incidents / félicitations de l'établissement
        if (preg_match('/\b(fait|faits|conduite|incident|incidents|sanction|sanctions|felicitation|felicitations|comportement|signale|signales)\b/', $q)) {
            $faits = FaitEleve::withoutGlobalScopes()
                ->where('etablissement_id', $etabId)
                ->with('eleve')
                ->orderByDesc('date_fait')
                ->orderByDesc('id')
                ->limit(12)
                ->get();

            $lignes = $faits->map(fn (FaitEleve $f) => [
                $f->date_fait?->format('d/m/Y') ?? '-',
                trim(($f->eleve?->prenoms ?? '').' '.($f->eleve?->nom ?? '')),
                ucfirst((string) $f->type),
                ucfirst((string) $f->gravite),
                (string) $f->titre,
            ])->all();

            return [
                'intention' => 'direction_faits',
                'contenu' => count($lignes) > 0
                    ? 'Voici les '.count($lignes).' dernier(s) fait(s) de suivi et discipline enregistrés dans l\'établissement :'
                    : 'Aucun fait de discipline ou de suivi individuel n\'est encore enregistré.',
                'donnees' => [
                    'source' => 'Vie scolaire & Discipline Scolaris',
                    'kpis' => [
                        ['label' => 'Faits récents', 'valeur' => (string) count($lignes), 'tonalite' => 'info'],
                    ],
                    'tableau' => $lignes !== [] ? [
                        'colonnes' => ['Date', 'Élève', 'Catégorie', 'Gravité', 'Titre'],
                        'lignes' => $lignes,
                    ] : null,
                ],
            ];
        }

        // A. Finances & impayés (permission déjà vérifiée par verifierGardeFou)
        if (preg_match('/\b(impaye|impayes|paiement|paiements|recette|recettes|caisse|recouvrement|finances|frais|fcfa|solde)\b/', $q)) {
            $fin = $this->dashboardService->finances($etabId);
            $attendu = (int) ($fin['total_attendu'] ?? 0);
            $encaisse = (int) ($fin['total_encaisse'] ?? 0);
            $reste = (int) ($fin['reste_a_recouvrer'] ?? 0);
            $tauxVal = $fin['taux_recouvrement'] ?? null;
            $taux = $tauxVal !== null ? number_format((float) $tauxVal, 2, ',', ' ').' %' : '-';
            $nbImpayes = (int) ($fin['eleves_en_impaye_count'] ?? $fin['nombre_eleves_impayes'] ?? 0);

            $lignes = [];
            foreach (array_slice($fin['par_classe'] ?? [], 0, 10) as $c) {
                $lignes[] = [
                    (string) ($c['libelle'] ?? $c['classe'] ?? $c['classe_libelle'] ?? '-'),
                    $this->formatFCFA((int) ($c['total_attendu'] ?? 0)),
                    $this->formatFCFA((int) ($c['total_encaisse'] ?? 0)),
                    $this->formatFCFA((int) ($c['reste_a_recouvrer'] ?? 0)),
                ];
            }

            return [
                'intention' => 'direction_finances',
                'contenu' => "Bilan financier de l'établissement : {$this->formatFCFA($encaisse)} encaissés sur {$this->formatFCFA($attendu)} attendus (taux de recouvrement : {$taux}). Il reste {$this->formatFCFA($reste)} à recouvrer auprès de {$nbImpayes} élève(s) en situation d'impayé.",
                'donnees' => [
                    'source' => 'DashboardService - Finances (FCFA)',
                    'kpis' => [
                        ['label' => 'Encaissé', 'valeur' => $this->formatFCFA($encaisse), 'tonalite' => 'succes'],
                        ['label' => 'Reste à recouvrer', 'valeur' => $this->formatFCFA($reste), 'tonalite' => $reste > 0 ? 'alerte' : 'succes'],
                        ['label' => 'Élèves en impayé', 'valeur' => (string) $nbImpayes, 'tonalite' => $nbImpayes > 0 ? 'alerte' : 'succes'],
                    ],
                    'tableau' => $lignes !== [] ? [
                        'colonnes' => ['Classe', 'Attendu', 'Encaissé', 'Reste'],
                        'lignes' => $lignes,
                    ] : null,
                ],
            ];
        }

        // B. Assiduité / absences
        if (preg_match('/\b(absence|absences|absent|absenteisme|assiduite|seuil|discipline|retard)\b/', $q)) {
            $ass = $this->dashboardService->assiduite($etabId);
            $tauxVal = $ass['taux_absenteisme'] ?? null;
            $taux = $tauxVal !== null ? number_format((float) $tauxVal, 2, ',', ' ').' %' : '0 %';
            $total = (int) ($ass['total_absences'] ?? 0);
            $nj = (int) ($ass['total_absences_non_justifiees'] ?? $ass['absences_non_justifiees'] ?? 0);
            $seuilCount = (int) ($ass['eleves_seuil_franchi_count'] ?? $ass['eleves_au_dessus_seuil'] ?? 0);

            $lignes = [];
            $topAbsents = $ass['top_10_eleves_absents'] ?? $ass['top_absents'] ?? [];
            foreach (array_slice($topAbsents, 0, 8) as $el) {
                $lignes[] = [
                    (string) ($el['eleve'] ?? trim(($el['prenoms'] ?? '').' '.($el['nom'] ?? ''))),
                    (string) ($el['classe'] ?? '-'),
                    (string) ($el['cumul_non_justifie'] ?? $el['absences_non_justifiees'] ?? $el['total'] ?? 0),
                ];
            }

            return [
                'intention' => 'direction_assiduite',
                'contenu' => "Assiduité de l'établissement : {$total} absence(s) enregistrées dont {$nj} non justifiée(s) (taux d'absentéisme non justifié : {$taux}). {$seuilCount} élève(s) dépassent le seuil d'alerte.",
                'donnees' => [
                    'source' => 'DashboardService - Assiduité',
                    'kpis' => [
                        ['label' => 'Taux absentéisme', 'valeur' => $taux, 'tonalite' => 'info'],
                        ['label' => 'Non justifiées', 'valeur' => (string) $nj, 'tonalite' => $nj > 0 ? 'alerte' : 'succes'],
                        ['label' => 'Au-dessus du seuil', 'valeur' => (string) $seuilCount, 'tonalite' => $seuilCount > 0 ? 'alerte' : 'succes'],
                    ],
                    'tableau' => $lignes !== [] ? [
                        'colonnes' => ['Élève', 'Classe', 'Absences NJ'],
                        'lignes' => $lignes,
                    ] : null,
                ],
            ];
        }

        // C. Académique / moyennes / réussite / bulletins
        if (preg_match('/\b(moyenne|moyennes|reussite|academique|bulletin|bulletins|classement|note)\b/', $q)) {
            $acad = $this->dashboardService->academique($etabId);
            $parClasse = $acad['par_classe'] ?? [];
            $lignes = [];
            foreach (array_slice($parClasse, 0, 10) as $c) {
                $moyVal = $c['moyenne_generale'] ?? $c['moyenne'] ?? null;
                $tauxVal = $c['taux_reussite'] ?? null;
                $moy = $moyVal !== null ? number_format((float) $moyVal, 2, ',', ' ').'/20' : '-';
                $taux = $tauxVal !== null ? number_format((float) $tauxVal, 1, ',', ' ').' %' : '-';
                $lignes[] = [(string) ($c['libelle'] ?? $c['classe'] ?? '-'), $moy, $taux];
            }

            $moyGlobal = $acad['moyenne_generale_etablissement'] ?? null;
            $tauxGlobal = $acad['taux_reussite_global'] ?? null;

            return [
                'intention' => 'direction_academique',
                'contenu' => 'Voici les performances académiques par classe (calculées hors examens blancs selon les coefficients officiels MESTFP 2024) :',
                'donnees' => [
                    'source' => 'DashboardService - Académique',
                    'kpis' => [
                        [
                            'label' => 'Moyenne établissement',
                            'valeur' => $moyGlobal !== null ? number_format((float) $moyGlobal, 2, ',', ' ').'/20' : '-',
                            'tonalite' => 'info',
                        ],
                        [
                            'label' => 'Taux de réussite global',
                            'valeur' => $tauxGlobal !== null ? number_format((float) $tauxGlobal, 1, ',', ' ').' %' : '-',
                            'tonalite' => 'succes',
                        ],
                    ],
                    'tableau' => $lignes !== [] ? [
                        'colonnes' => ['Classe', 'Moyenne générale', 'Taux de réussite'],
                        'lignes' => $lignes,
                    ] : null,
                ],
            ];
        }

        // D. Effectifs (y compris filtrage par niveau : "Combien d'élèves sont inscrits en 3ème ?")
        $eff = $this->dashboardService->effectifs($etabId);
        $totalInscrits = (int) ($eff['total_actifs'] ?? $eff['total_inscrits'] ?? 0);
        $parNiveau = $eff['par_niveau'] ?? [];

        // Vérifier si un niveau précis est mentionné (6eme, 5eme, 4eme, 3eme, 2nde, 1ere, terminale)
        foreach ($parNiveau as $niv) {
            $libelleNiv = (string) ($niv['niveau'] ?? $niv['libelle'] ?? '');
            if ($libelleNiv !== '' && str_contains($q, $this->normaliser($libelleNiv))) {
                $nb = (int) ($niv['total'] ?? $niv['effectif'] ?? 0);

                return [
                    'intention' => 'direction_effectifs_niveau',
                    'contenu' => "Il y a actuellement {$nb} élève(s) inscrit(s) actif(s) en {$libelleNiv} sur un total de {$totalInscrits} élèves dans l'établissement.",
                    'donnees' => [
                        'source' => 'DashboardService - Effectifs',
                        'kpis' => [
                            ['label' => "Effectif {$libelleNiv}", 'valeur' => (string) $nb, 'tonalite' => 'info'],
                            ['label' => 'Total établissement', 'valeur' => (string) $totalInscrits, 'tonalite' => 'succes'],
                        ],
                    ],
                ];
            }
        }

        $lignes = [];
        foreach ($parNiveau as $niv) {
            $lignes[] = [
                (string) ($niv['niveau'] ?? $niv['libelle'] ?? '-'),
                (string) ($niv['total'] ?? $niv['effectif'] ?? 0),
            ];
        }

        return [
            'intention' => 'direction_effectifs',
            'contenu' => "L'établissement compte actuellement {$totalInscrits} élève(s) inscrit(s) actif(s) pour l'année scolaire en cours.",
            'donnees' => [
                'source' => 'DashboardService - Effectifs',
                'kpis' => [
                    ['label' => 'Total inscrits', 'valeur' => (string) $totalInscrits, 'tonalite' => 'info'],
                    ['label' => 'Niveaux actifs', 'valeur' => (string) count($parNiveau), 'tonalite' => 'succes'],
                ],
                'tableau' => $lignes !== [] ? [
                    'colonnes' => ['Niveau', 'Élèves inscrits'],
                    'lignes' => $lignes,
                ] : null,
                'suggestions_suivi' => array_column($this->suggestionsEncadrement($user), 'prompt'),
            ],
        ];
    }

    /**
     * @return array{contenu: string, intention: string, donnees: array<string, mixed>}
     */
    protected function repondreAdmin(User $user, string $questionBrute, string $q): array
    {
        if ($user->etablissement_id && preg_match('/\b(impaye|absence|moyenne|3eme|6eme|5eme|4eme|2nde|1ere|terminale)\b/', $q)) {
            return $this->repondreEncadrement($user, Role::ADMIN, $questionBrute, $q);
        }

        $nbEtabs = Etablissement::count();
        $nbActifs = Etablissement::where('actif', true)->count();
        $nbUsers = User::count();
        $nbEleves = Eleve::withoutGlobalScopes()->count();

        $etabs = Etablissement::orderBy('nom')->limit(10)->get();
        $lignes = $etabs->map(function ($e) {
            $typeStr = $e->type instanceof \BackedEnum ? (string) $e->type->value : (string) ($e->type ?? '-');

            return [(string) $e->nom, (string) $e->code, strtoupper($typeStr), $e->actif ? 'Actif' : 'Inactif'];
        })->all();

        return [
            'intention' => 'admin_synthese',
            'contenu' => "Synthèse plateforme Scolaris : {$nbEtabs} établissement(s) enregistré(s) ({$nbActifs} actif(s)), {$nbUsers} compte(s) utilisateurs et {$nbEleves} élève(s) recensés.",
            'donnees' => [
                'source' => 'Administration globale Scolaris',
                'kpis' => [
                    ['label' => 'Établissements', 'valeur' => (string) $nbEtabs, 'tonalite' => 'info'],
                    ['label' => 'Utilisateurs', 'valeur' => (string) $nbUsers, 'tonalite' => 'info'],
                    ['label' => 'Élèves total', 'valeur' => (string) $nbEleves, 'tonalite' => 'succes'],
                ],
                'tableau' => $lignes !== [] ? [
                    'colonnes' => ['Établissement', 'Code', 'Type', 'Statut'],
                    'lignes' => $lignes,
                ] : null,
            ],
        ];
    }

    /**
     * Répond aux demandes pédagogiques (explication de cours, préparation d'exercice).
     * Utilise Gemini si GEMINI_API_KEY est configurée, sinon un moteur pédagogique local structuré.
     *
     * @return array{contenu: string, intention: string, donnees: array<string, mixed>}
     */
    protected function repondrePedagogie(
        User $user,
        Role $role,
        string $questionBrute,
        string $q,
        ?int $conversationId = null
    ): array {
        $classeEleve = $this->resoudreClasseEleve($user, $role);

        $reponseGemini = $this->appelerGeminiSiConfigure($user, $role, $questionBrute, $classeEleve, $conversationId);
        if ($reponseGemini !== null) {
            return [
                'intention' => 'pedagogie_ia',
                'contenu' => $reponseGemini,
                'donnees' => [
                    'source' => 'ScolaBot Tuteur IA (Gemini - Programme Bénin MESTFP)' . ($classeEleve ? " · {$classeEleve}" : ''),
                    'suggestions_suivi' => [
                        'Donne-moi un exercice d\'entraînement corrigé sur ce sujet.',
                        'Explique plus simplement avec un autre exemple.',
                    ],
                ],
            ];
        }

        // Moteur pédagogique autonome multi-matières (fonctionne même hors ligne / sans clé API)
        if (str_contains($q, 'fraction')) {
            return [
                'intention' => 'pedagogie_notion',
                'contenu' => "Mathématiques — Comprendre les fractions simplement :\n\n1. Définition : une fraction a/b représente une part d'un tout divisé en b parts égales. Le nombre du haut (a) est le numérateur, celui du bas (b) est le dénominateur (jamais égal à 0).\n2. Exemple concret : si un gâteau est coupé en 4 parts égales et que tu en manges 3, tu as mangé 3/4 du gâteau.\n3. Additionner deux fractions :\n   - Même dénominateur : 2/5 + 1/5 = 3/5.\n   - Dénominateurs différents : on met d'abord au même dénominateur (ex. 1/2 + 1/4 = 2/4 + 1/4 = 3/4).\n4. Multiplier : on multiplie les numérateurs entre eux et les dénominateurs entre eux (ex. 2/3 × 4/5 = 8/15).",
                'donnees' => [
                    'source' => 'ScolaBot Tuteur · Mathématiques',
                    'suggestions_suivi' => [
                        'Aide-moi à préparer un exercice de mathématiques niveau 5ème.',
                        'Explique-moi le théorème de Pythagore simplement.',
                    ],
                ],
            ];
        }

        if (str_contains($q, 'pythagore')) {
            return [
                'intention' => 'pedagogie_notion',
                'contenu' => "Mathématiques — Le théorème de Pythagore :\n\n1. Condition : le triangle doit être rectangle (il possède un angle droit de 90°). Le côté opposé à l'angle droit est l'hypoténuse (le plus long côté).\n2. Formule : dans un triangle ABC rectangle en A, BC² = AB² + AC².\n3. Exemple concret : si AB = 3 cm et AC = 4 cm, alors BC² = 3² + 4² = 9 + 16 = 25, donc BC = √25 = 5 cm.\n4. Réciproque : si dans un triangle BC² = AB² + AC², alors le triangle est rectangle en A.",
                'donnees' => [
                    'source' => 'ScolaBot Tuteur · Mathématiques (4ème / 3ème)',
                    'suggestions_suivi' => [
                        'Explique-moi le théorème de Thalès.',
                        'Donne-moi un exercice de mathématiques niveau 3ème.',
                    ],
                ],
            ];
        }

        if (str_contains($q, 'thales')) {
            return [
                'intention' => 'pedagogie_notion',
                'contenu' => "Mathématiques — Le théorème de Thalès :\n\n1. Condition : deux droites sécantes coupées par deux droites parallèles (MN) // (BC).\n2. Formule : AM / AB = AN / AC = MN / BC.\n3. Utilisation : permet de calculer une longueur inconnue par produit en croix.\n4. Exemple : si AM = 2, AB = 6 et AC = 9, alors AN = (2 × 9) / 6 = 3 cm.",
                'donnees' => ['source' => 'ScolaBot Tuteur · Mathématiques (3ème)'],
            ];
        }

        if (preg_match('/\b(equation|equations|inconnue|resous|resoudre)\b/', $q)) {
            return [
                'intention' => 'pedagogie_notion',
                'contenu' => "Mathématiques — Résoudre une équation du 1er degré (ax + b = c) :\n\n1. Objectif : isoler l'inconnue x d'un côté du signe =.\n2. Règle d'or : toute opération effectuée d'un côté doit être faite de l'autre côté.\n3. Exemple : 2x + 5 = 13\n   - Étape 1 : on soustrait 5 des deux côtés -> 2x = 8\n   - Étape 2 : on divise par 2 -> x = 8 / 2 = 4.\n4. Vérification : 2(4) + 5 = 8 + 5 = 13 (juste).",
                'donnees' => ['source' => 'ScolaBot Tuteur · Mathématiques'],
            ];
        }

        if (preg_match('/\b(ohm|electricite|tension|intensite|resistance|pct|physique|chimie|atome|molecule)\b/', $q)) {
            return [
                'intention' => 'pedagogie_notion',
                'contenu' => "PCT (Physique-Chimie et Technologie) — L'essentiel sur la loi d'Ohm et l'électricité :\n\n1. Loi d'Ohm : U = R × I\n   - U : tension en Volts (V)\n   - R : résistance en Ohms (Ω)\n   - I : intensité du courant en Ampères (A)\n2. Exemple : si un résistor de R = 20 Ω est traversé par un courant I = 0,5 A, alors U = 20 × 0,5 = 10 V.\n3. Astuce : pour trouver I, on fait I = U / R ; pour trouver R, on fait R = U / I.",
                'donnees' => [
                    'source' => 'ScolaBot Tuteur · PCT (Programme MESTFP)',
                    'suggestions_suivi' => [
                        'Qu\'est-ce que la photosynthèse en SVT ?',
                        'Explique-moi le théorème de Pythagore.',
                    ],
                ],
            ];
        }

        if (preg_match('/\b(photosynthese|svt|cellule|mitose|adn|biologie|plante|chlorophylle|respiration|digestion)\b/', $q)) {
            return [
                'intention' => 'pedagogie_notion',
                'contenu' => "SVT (Sciences de la Vie et de la Terre) — Comprendre la photosynthèse :\n\n1. Définition : la photosynthèse est le processus par lequel les plantes vertes (chlorophylliennes) fabriquent leur propre matière organique (glucose) grâce à la lumière du soleil.\n2. Ce dont la plante a besoin : eau (H2O) + sels minéraux (par les racines) + dioxyde de carbone (CO2) + lumière.\n3. Ce qu'elle produit : matière organique (glucose/amidon) + dioxygène (O2) rejeté dans l'air.\n4. Lieu : dans les chloroplastes des feuilles contenant la chlorophylle.",
                'donnees' => [
                    'source' => 'ScolaBot Tuteur · SVT (Programme MESTFP)',
                    'suggestions_suivi' => [
                        'Explique-moi la loi d\'Ohm en PCT.',
                        'Fais-moi une fiche sur l\'indépendance du Bénin.',
                    ],
                ],
            ];
        }

        if (preg_match('/\b(independance|dahomey|behanzin|histoire|geographie|benin|colonisation|climat)\b/', $q)) {
            return [
                'intention' => 'pedagogie_notion',
                'contenu' => "Histoire-Géographie — L'indépendance du Bénin (ex-Dahomey) :\n\n1. Date clé : 1er août 1960 (proclamation de l'indépendance de la République du Dahomey).\n2. Premier président : Hubert Maga.\n3. Changement de nom : le 30 novembre 1975, le Dahomey devient la République Populaire du Bénin, puis République du Bénin après la Conférence Nationale de février 1990.\n4. Repères géographiques : 114 763 km², 12 départements, capitale officielle Porto-Novo, capitale économique Cotonou, bordé par le Togo, le Burkina Faso, le Niger, le Nigeria et l'Océan Atlantique.",
                'donnees' => [
                    'source' => 'ScolaBot Tuteur · Histoire-Géographie Bénin',
                ],
            ];
        }

        if (preg_match('/\b(conjugaison|grammaire|orthographe|francais|figure de style|metaphore|dissertation|commentaire compose|redaction)\b/', $q)) {
            return [
                'intention' => 'pedagogie_notion',
                'contenu' => "Français — Méthode de rédaction / dissertation (BEPC & BAC Bénin) :\n\n1. Introduction (3 étapes) : amener le sujet (contexte), poser la problématique, annoncer le plan.\n2. Développement (2 ou 3 parties) : chaque paragraphe suit l'ordre Idée directrice -> Argument -> Exemple précis (tiré d'œuvres ou de la réalité) -> Transition.\n3. Conclusion : bilan répondant clairement à la problématique + ouverture.\n4. Vigilance : vérifie les accords sujet-verbe, la ponctuation et les connecteurs logiques (d'abord, cependant, en effet, enfin).",
                'donnees' => [
                    'source' => 'ScolaBot Tuteur · Français (Lecture & Comm. écrite)',
                ],
            ];
        }

        if (preg_match('/\b(anglais|english|traduis|traduire|verbe irregulier|present simple|past simple)\b/', $q)) {
            return [
                'intention' => 'pedagogie_notion',
                'contenu' => "Anglais — Les 3 temps indispensables à maîtriser :\n\n1. Present Simple (habitudes, vérités) : I go to school every day. (Attention au -s à la 3e personne : He/She goes).\n2. Present Continuous (action en cours) : Be + V-ing -> She is revising her lesson.\n3. Past Simple (action terminée dans le passé) : V + -ed (réguliers) ou 2e colonne des verbes irréguliers (go -> went, do -> did, have -> had).\nEx. : Yesterday, we went to Cotonou.",
                'donnees' => [
                    'source' => 'ScolaBot Tuteur · Anglais',
                ],
            ];
        }

        if (preg_match('/\b(philosophie|philo|platon|kant|descartes|conscience|liberte|etat)\b/', $q)) {
            return [
                'intention' => 'pedagogie_notion',
                'contenu' => "Philosophie (2nde à Terminale) — Réussir une dissertation philosophique :\n\n1. Analyser les termes du sujet : définis chaque concept clé et repère le paradoxe.\n2. Problématique : reformule le sujet sous forme de question qui met en tension deux thèses.\n3. Plan dialectique classique : Thèse (oui, dans une certaine mesure) -> Antithèse (limites / nuance) -> Synthèse (dépassement).\n4. Mobilise 2 à 3 références précises (Platon, Descartes, Kant, Rousseau, Paulin Hountondji) sans réciter de citations hors sujet.",
                'donnees' => [
                    'source' => 'ScolaBot Tuteur · Philosophie',
                ],
            ];
        }

        if (preg_match('/\b(exercice|exercices|sujet|quiz|qcm|preparer)\b/', $q)) {
            $niveau = $classeEleve ?: '5ème';
            foreach (['ci' => 'CI', 'cp' => 'CP', 'ce1' => 'CE1', 'ce2' => 'CE2', 'cm1' => 'CM1', 'cm2' => 'CM2', '6eme' => '6ème', '5eme' => '5ème', '4eme' => '4ème', '3eme' => '3ème', '2nde' => '2nde', '1ere' => '1ère', 'terminale' => 'Terminale'] as $k => $v) {
                if (preg_match('/\b'.$k.'\b/', $q)) {
                    $niveau = $v;
                    break;
                }
            }

            return [
                'intention' => 'pedagogie_exercice',
                'contenu' => "Proposition d'exercice d'entraînement (niveau {$niveau}, programme officiel béninois) :\n\nÉnoncé (sur 10 points) :\nUn commerçant de Cotonou achète un lot de cahiers à 12 000 FCFA. Il vend 2/5 du lot le matin et 1/3 du lot l'après-midi.\n1. Quelle fraction totale du lot a-t-il vendue dans la journée ? (3 pts)\n2. Quelle fraction du lot lui reste-t-il le soir ? (3 pts)\n3. Sachant que le lot contenait 60 cahiers, combien de cahiers lui reste-t-il ? (4 pts)\n\nCorrigé rapide :\n1. 2/5 + 1/3 = 6/15 + 5/15 = 11/15.\n2. 1 - 11/15 = 4/15.\n3. (4/15) × 60 = 16 cahiers restants.",
                'donnees' => [
                    'source' => "ScolaBot Tuteur (Exercice · {$niveau})",
                ],
            ];
        }

        return [
            'intention' => 'pedagogie_conseil',
            'contenu' => "Je peux t'aider à apprendre et réviser n'importe quelle matière du programme béninois (Maths, PCT, SVT, Français, Anglais, Histoire-Géo, Philosophie, Économie, Informatique, Primaire CI–CM2).\n\nExemples de questions que tu peux me poser :\n- « Explique-moi le théorème de Pythagore simplement »\n- « Qu'est-ce que la photosynthèse en SVT ? »\n- « Explique-moi la loi d'Ohm en PCT »\n- « Fais-moi une fiche sur l'indépendance du Bénin »\n- « Comment réussir une dissertation en français ou philosophie ? »",
            'donnees' => [
                'source' => 'ScolaBot Tuteur · Toutes matières',
                'suggestions_suivi' => [
                    'Explique-moi le théorème de Pythagore simplement.',
                    'Qu\'est-ce que la photosynthèse en SVT ?',
                    'Explique-moi la loi d\'Ohm en PCT.',
                ],
            ],
        ];
    }

    protected function resoudreClasseEleve(User $user, Role $role): ?string
    {
        if ($role !== Role::ELEVE) {
            return null;
        }
        $eleve = Eleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
        if (! $eleve) {
            return null;
        }
        $inscription = Inscription::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->with(['classe' => fn ($c) => $c->withoutGlobalScopes()])
            ->latest('id')
            ->first();

        return $inscription?->classe?->libelle;
    }

    protected function appelerGeminiSiConfigure(
        User $user,
        Role $role,
        string $questionBrute,
        ?string $classeEleve = null,
        ?int $conversationId = null
    ): ?string {
        $apiKey = config('services.gemini.key');
        if (empty($apiKey)) {
            return null;
        }

        try {
            $model = config('services.gemini.model', 'gemini-2.0-flash');
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

            $contexteClasse = $classeEleve ? " L'élève est actuellement en classe de {$classeEleve} : adapte le niveau d'explication à cette classe." : '';

            $systemPrompt = "Tu es ScolaBot, le tuteur pédagogique officiel de la plateforme Scolaris au Bénin (programme national MESTFP, du Primaire CI–CM2 au Secondaire 6ème–Terminale, toutes les 14 séries A1 à G3). "
                ."Tu aides les élèves à apprendre, comprendre et réviser N'IMPORTE QUELLE matière (Mathématiques, PCT, SVT, Français, Anglais, Espagnol, Allemand, Histoire-Géographie, Philosophie, Économie, Comptabilité, Informatique, Technologie, Musique, Dessin, etc.). "
                ."Réponds en français clair, pédagogique, bien structuré (1. Explication simple, 2. Exemple concret adapté au Bénin/FCFA si pertinent, 3. Petit exercice ou question de vérification quand c'est utile), sans aucun émoji. "
                ."Tu t'adresses à un utilisateur ayant le rôle : {$role->label()}.{$contexteClasse} Ne divulgue jamais de données privées.";

            $contents = [];

            // Injecter les 6 derniers messages de la conversation pour un vrai suivi pédagogique multi-tours
            if ($conversationId !== null && $conversationId > 0 && Schema::hasTable('scolabot_messages')) {
                $historique = ScolaBotMessage::where('conversation_id', $conversationId)
                    ->whereHas('conversation', fn ($q) => $q->where('user_id', $user->id))
                    ->orderByDesc('id')
                    ->limit(6)
                    ->get()
                    ->reverse();

                foreach ($historique as $msg) {
                    $contents[] = [
                        'role' => $msg->auteur === 'user' ? 'user' : 'model',
                        'parts' => [['text' => (string) $msg->contenu]],
                    ];
                }
            }

            $contents[] = [
                'role' => 'user',
                'parts' => [['text' => $questionBrute]],
            ];

            $response = Http::timeout(15)->post($url, [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.45,
                    'maxOutputTokens' => 1200,
                ],
            ]);

            if ($response->successful()) {
                $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
                if (is_string($text) && trim($text) !== '') {
                    return trim($text);
                }
            }
        } catch (\Throwable) {
            // Repli silencieux sur le moteur pédagogique local
        }

        return null;
    }

    /**
     * @return list<array{label: string, categorie: string, prompt: string}>
     */
    protected function suggestionsEncadrement(User $user): array
    {
        $suggestions = [
            ['label' => 'Effectifs par niveau', 'categorie' => 'Effectifs', 'prompt' => 'Combien d\'élèves sont inscrits par niveau ?'],
        ];

        if ($this->permissionService->possedePermission($user, Permission::FINANCES_GERER)) {
            $suggestions[] = ['label' => 'Impayés & recouvrement', 'categorie' => 'Finances', 'prompt' => 'Quels paiements sont encore impayés ?'];
        }
        if ($this->permissionService->possedePermission($user, Permission::VIE_SCOLAIRE_GERER)
            || $this->permissionService->possedePermission($user, Permission::DISCIPLINE_GERER)) {
            $suggestions[] = ['label' => 'Taux d\'absence', 'categorie' => 'Assiduite', 'prompt' => 'Donne-moi le taux d\'absence et les élèves au-dessus du seuil.'];
            $suggestions[] = ['label' => 'Faits & discipline', 'categorie' => 'Assiduite', 'prompt' => 'Quels sont les derniers faits de discipline signalés ?'];
        }
        if ($this->permissionService->possedePermission($user, Permission::PEDAGOGIE_GERER)) {
            $suggestions[] = ['label' => 'Moyennes par classe', 'categorie' => 'Academique', 'prompt' => 'Quelles sont les moyennes générales par classe ?'];
        }

        return $suggestions;
    }

    protected function estDemandePedagogique(string $q): bool
    {
        // Ne pas intercepter les questions sur les données personnelles/scolaires ou la plateforme
        if (preg_match('/\b(ma moyenne|mes notes|mon bulletin|mes absences|mes devoirs|mon emploi du temps|impaye|impayes|effectif|effectifs|eleves inscrits|absents cette semaine|inferieure a \d+|etablissement|etablissements|utilisateurs|plateforme)\b/', $q)) {
            return false;
        }

        return (bool) preg_match(
            '/\b(explique|expliquer|apprendre|comprendre|c est quoi|qu est ce que|defini|definition|resous|resoudre|calcule|calculer|traduis|traduire|conjugue|conjuguer|resume de|resumer un|resumer le|resumer la|fiche de revision|reviser|revision|quiz|qcm|preparer un exercice|exercice de|exercice sur|cours de|cours sur|lecon sur|dissertation|commentaire compose|redaction|formule|theoreme|loi d|fraction|fractions|pythagore|thales|equation|equations|photosynthese|mitose|cellule|adn|ohm|atome|molecule|independance|behanzin|dahomey|platon|kant|descartes|algorithme)\b/',
            $q
        );
    }

    protected function estDemandeFicheEleve(string $q): bool
    {
        return (bool) preg_match('/\b(fiche|dossier|infos? sur|situation de|profil de|matricule)\b/', $q)
            || (bool) preg_match('/\b20\d{2}-\d{4,6}\b/', $q);
    }

    /**
     * Recherche un élève précis dans le périmètre autorisé (établissement ou classes affectées).
     *
     * @param  list<int>|null  $classesAutoriseesIds
     * @return array{contenu: string, intention: string, donnees: array<string, mixed>}
     */
    protected function rechercherFicheEleve(
        User $user,
        Role $role,
        string $questionBrute,
        string $q,
        ?array $classesAutoriseesIds = null
    ): array {
        $etabId = (int) $user->etablissement_id;
        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('est_courante', true)
            ->first();

        $query = Eleve::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->with(['inscriptions' => function ($iq) use ($annee): void {
                if ($annee) {
                    $iq->where('annee_scolaire_id', $annee->id)
                        ->where('statut', StatutInscription::ACTIVE->value);
                }
            }, 'inscriptions.classe']);

        if ($classesAutoriseesIds !== null) {
            if ($classesAutoriseesIds === []) {
                return [
                    'intention' => 'fiche_eleve_introuvable',
                    'contenu' => 'Vous n\'avez aucune classe affectée pour rechercher un élève.',
                    'donnees' => ['source' => 'Recherche élève (périmètre enseignant)'],
                ];
            }
            $query->whereHas('inscriptions', fn ($iq) => $iq
                ->whereIn('classe_id', $classesAutoriseesIds)
                ->where('statut', StatutInscription::ACTIVE->value)
            );
        }

        // Recherche par matricule explicite si présent
        $eleve = null;
        if (preg_match('/\b(20\d{2}-\d{4,6})\b/', $questionBrute, $m)) {
            $eleve = (clone $query)->where('matricule', $m[1])->first();
        }

        // Sinon recherche par correspondance de mots significatifs (nom ou prénom)
        if (! $eleve) {
            $motsIgnores = ['donne', 'moi', 'fiche', 'dossier', 'info', 'infos', 'eleve', 'apprenant', 'sur', 'de', 'du', 'la', 'le', 'les', 'situation', 'profil', 'matricule', 'conduite', 'voir', 'cherche', 'trouve', 'pour', 'est'];
            $mots = array_values(array_filter(
                preg_split('/[^a-z0-9]+/', $q) ?: [],
                fn ($w) => strlen($w) >= 3 && ! in_array($w, $motsIgnores, true)
            ));

            if ($mots !== []) {
                $candidats = $query->limit(250)->get();
                foreach ($candidats as $cand) {
                    $identite = $this->normaliser($cand->prenoms.' '.$cand->nom.' '.$cand->matricule);
                    $score = 0;
                    foreach ($mots as $mot) {
                        if (str_contains($identite, $mot)) {
                            $score++;
                        }
                    }
                    if ($score > 0) {
                        $eleve = $cand;
                        break;
                    }
                }
            }
        }

        if (! $eleve) {
            return [
                'intention' => 'fiche_eleve_introuvable',
                'contenu' => $classesAutoriseesIds !== null
                    ? 'Aucun élève correspondant n\'a été trouvé dans vos classes affectées. Précisez son nom, prénom ou matricule.'
                    : 'Aucun élève correspondant n\'a été trouvé dans votre établissement. Précisez son nom, prénom ou matricule.',
                'donnees' => ['source' => 'Recherche élève Scolaris'],
            ];
        }

        $nomComplet = trim($eleve->prenoms.' '.$eleve->nom);
        $classeLibelle = $eleve->inscriptions->first()?->classe?->libelle ?? 'Non inscrit';

        // Dernier bulletin publié
        $dernierBulletin = Bulletin::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->where('statut', StatutBulletin::PUBLIE->value)
            ->orderByDesc('publie_le')
            ->orderByDesc('id')
            ->first();
        $moyStr = isset($dernierBulletin?->snapshot['moyenne_generale'])
            ? number_format((float) $dernierBulletin->snapshot['moyenne_generale'], 2, ',', ' ').'/20'
            : 'Non publié';

        // Absences non justifiées
        $absNj = Absence::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->where('type', TypeAbsence::ABSENCE->value)
            ->where('justifiee', false)
            ->count();

        // Faits récents
        $faits = FaitEleve::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->orderByDesc('date_fait')
            ->limit(5)
            ->get();

        $kpis = [
            ['label' => 'Classe', 'valeur' => $classeLibelle, 'tonalite' => 'info'],
            ['label' => 'Dernière moyenne', 'valeur' => $moyStr, 'tonalite' => 'info'],
            ['label' => 'Absences NJ', 'valeur' => (string) $absNj, 'tonalite' => $absNj > 0 ? 'alerte' : 'succes'],
        ];

        // Finances UNIQUEMENT si l'utilisateur a la permission finances.gerer (jamais pour enseignant ni surveillant)
        $ligneFinance = '';
        if ($role !== Role::ENSEIGNANT && $this->permissionService->possedePermission($user, Permission::FINANCES_GERER) && $annee) {
            $sitFin = $this->financeService->situationEleve($eleve, $annee);
            $solde = (int) ($sitFin['solde'] ?? 0);
            $kpis[] = ['label' => 'Reste à payer', 'valeur' => $this->formatFCFA($solde), 'tonalite' => $solde > 0 ? 'alerte' : 'succes'];
            $ligneFinance = "\nSituation financière : reste à payer {$this->formatFCFA($solde)}.";
        }

        $lignesFaits = $faits->map(fn (FaitEleve $f) => [
            $f->date_fait?->format('d/m/Y') ?? '-',
            ucfirst((string) $f->type),
            ucfirst((string) $f->gravite),
            (string) $f->titre,
        ])->all();

        return [
            'intention' => 'fiche_eleve',
            'contenu' => "Fiche de {$nomComplet} (Matricule : {$eleve->matricule}, Classe : {$classeLibelle}).\nDernière moyenne publiée : {$moyStr} | Absences non justifiées : {$absNj} | Faits enregistrés : ".count($lignesFaits).'.'.$ligneFinance,
            'donnees' => [
                'source' => 'Dossier Élève Scolaris (données autorisées)',
                'kpis' => $kpis,
                'tableau' => $lignesFaits !== [] ? [
                    'colonnes' => ['Date', 'Catégorie', 'Gravité', 'Fait signalé'],
                    'lignes' => $lignesFaits,
                ] : null,
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $enfants
     * @return array<string, mixed>|null
     */
    protected function detecterEnfantDansQuestion(array $enfants, string $q): ?array
    {
        foreach ($enfants as $e) {
            $prenom = $this->normaliser((string) ($e['prenoms'] ?? ''));
            $nom = $this->normaliser((string) ($e['nom'] ?? ''));
            if ($prenom !== '' && str_contains($q, $prenom)) {
                return $e;
            }
            if ($nom !== '' && str_contains($q, $nom)) {
                return $e;
            }
        }

        return null;
    }

    /**
     * @return array{contenu: string, intention: string, donnees: array<string, mixed>}
     */
    protected function reponseAccesRefuse(string $message): array
    {
        return [
            'intention' => 'acces_refuse',
            'contenu' => $message,
            'donnees' => [
                'source' => 'Contrôle d\'accès Scolaris',
                'acces_refuse' => true,
            ],
        ];
    }

    protected function resoudreRole(User $user): Role
    {
        return $user->role instanceof Role
            ? $user->role
            : (Role::tryFrom((string) $user->role) ?? Role::PARENT);
    }

    protected function extrairePrenom(User $user): string
    {
        $nomComplet = trim((string) ($user->name ?? ''));
        if ($nomComplet === '') {
            return 'Utilisateur';
        }

        return explode(' ', $nomComplet)[0];
    }

    protected function normaliser(string $texte): string
    {
        return Str::lower(Str::ascii($texte));
    }

    protected function formatFCFA(int $montant): string
    {
        return number_format($montant, 0, ',', ' ').' FCFA';
    }

    protected function libelleClasse(mixed $classe): string
    {
        if (is_array($classe)) {
            return (string) ($classe['libelle'] ?? $classe['nom'] ?? 'Non affecté');
        }
        if (is_string($classe) && $classe !== '') {
            return $classe;
        }

        return 'Non affecté';
    }

    /**
     * @return array<string, mixed>
     */
    public function formaterMessage(ScolaBotMessage $msg): array
    {
        return [
            'id' => $msg->id,
            'auteur' => $msg->auteur,
            'contenu' => $msg->contenu,
            'intention' => $msg->intention,
            'donnees' => $msg->donnees,
            'created_at' => $msg->created_at?->toIso8601String(),
        ];
    }
}
