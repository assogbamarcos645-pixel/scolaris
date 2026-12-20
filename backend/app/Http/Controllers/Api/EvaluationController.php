<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutEvaluation;
use App\Enums\TypeEvaluation;
use App\Http\Controllers\Controller;
use App\Http\Requests\RouvrirEvaluationRequest;
use App\Http\Requests\StoreEvaluationRequest;
use App\Http\Requests\UpdateEvaluationRequest;
use App\Http\Resources\EvaluationResource;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Periode;
use App\Models\SessionExamenBlanc;
use App\Notifications\DevoirSurveilleNotification;
use App\Services\NoteService;
use App\Services\NotificationDispatcherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EvaluationController extends Controller
{
    public function __construct(
        private readonly NoteService $noteService
    ) {}

    /**
     * Liste paginée des évaluations (filtres : classe_id, matiere_id, periode_id, session_examen_blanc_id, type, statut).
     * Un enseignant ne voit que ses propres évaluations.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $user = $request->user();

        $query = Evaluation::query()->with(['classe', 'matiere', 'periode', 'sessionExamenBlanc', 'enseignant']);

        if ($user && $user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::where('user_id', $user->id)->first();
            if (! $enseignant) {
                return response()->json(
                    Evaluation::query()->whereRaw('1 = 0')->paginate($perPage)
                );
            }
            $query->where('enseignant_id', $enseignant->id);
        }

        foreach (['classe_id', 'matiere_id', 'periode_id', 'session_examen_blanc_id'] as $intFilter) {
            if ($request->filled($intFilter)) {
                $query->where($intFilter, (int) $request->query($intFilter));
            }
        }

        foreach (['type', 'statut'] as $strFilter) {
            if ($request->filled($strFilter)) {
                $query->where($strFilter, (string) $request->query($strFilter));
            }
        }

        $evaluations = $query->orderByDesc('date_evaluation')
            ->orderByDesc('id')
            ->paginate($perPage);

        $evaluations->setCollection(
            $evaluations->getCollection()->map(
                fn (Evaluation $evaluation): array => (new EvaluationResource($evaluation))->resolve($request)
            )
        );

        return response()->json($evaluations);
    }

    /**
     * Crée une évaluation en vérifiant :
     * - appartenance de la classe, matière, période ou session d'examen blanc à l'établissement et à l'année courante ;
     * - affectation active de l'enseignant sur (classe, matière) pour l'année courante (sinon 403 pour enseignant) ;
     * - si examen_blanc : session_examen_blanc_id obligatoire, periode_id interdit, classe.est_classe_examen === true, unicité (classe, matiere, session) ;
     * - si interrogation/devoir : periode_id obligatoire, session_examen_blanc_id interdit ;
     * - maximum 2 devoirs par (classe, matière, période).
     */
    public function store(StoreEvaluationRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $classe = Classe::findOrFail((int) $validated['classe_id']);
        $matiere = Matiere::where('etablissement_id', $classe->etablissement_id)
            ->findOrFail((int) $validated['matiere_id']);

        $anneeCourante = AnneeScolaire::where('etablissement_id', $classe->etablissement_id)
            ->where('est_courante', true)
            ->first();

        if ((int) $classe->annee_scolaire_id !== (int) $anneeCourante?->id) {
            return response()->json([
                'message' => 'La classe sélectionnée doit appartenir à l\'année scolaire courante.',
                'errors' => [
                    'classe_id' => ['La classe sélectionnée doit appartenir à l\'année scolaire courante.'],
                ],
            ], 422);
        }

        $type = TypeEvaluation::from((string) $validated['type']);
        $periode = null;
        $session = null;

        if ($type === TypeEvaluation::EXAMEN_BLANC) {
            if (! empty($validated['periode_id'])) {
                return response()->json([
                    'message' => 'Une évaluation d\'examen blanc ne peut pas avoir de période rattachée.',
                    'errors' => [
                        'periode_id' => ['La période doit être absente ou null pour un examen blanc.'],
                    ],
                ], 422);
            }

            if (empty($validated['session_examen_blanc_id'])) {
                return response()->json([
                    'message' => 'La session d\'examen blanc est obligatoire pour un examen blanc.',
                    'errors' => [
                        'session_examen_blanc_id' => ['La session d\'examen blanc est obligatoire pour un examen blanc.'],
                    ],
                ], 422);
            }

            $session = SessionExamenBlanc::where('etablissement_id', $classe->etablissement_id)
                ->findOrFail((int) $validated['session_examen_blanc_id']);

            if (! $classe->est_classe_examen) {
                return response()->json([
                    'message' => 'Les examens blancs ne sont autorisés que pour les classes d\'examen.',
                    'errors' => [
                        'classe_id' => ['Cette classe n\'est pas configurée comme une classe d\'examen (est_classe_examen = false).'],
                    ],
                ], 422);
            }

            $dejaExistant = Evaluation::where('classe_id', $classe->id)
                ->where('matiere_id', $matiere->id)
                ->where('session_examen_blanc_id', $session->id)
                ->where('type', TypeEvaluation::EXAMEN_BLANC->value)
                ->exists();

            if ($dejaExistant) {
                return response()->json([
                    'message' => 'Une évaluation d\'examen blanc existe déjà pour cette classe, matière et session.',
                    'errors' => [
                        'session_examen_blanc_id' => ['Une seule évaluation d\'examen blanc est autorisée par classe, matière et session.'],
                    ],
                ], 422);
            }
        } else {
            // interrogation ou devoir
            if (! empty($validated['session_examen_blanc_id'])) {
                return response()->json([
                    'message' => 'Une interrogation ou un devoir ne peut pas être rattaché à une session d\'examen blanc.',
                    'errors' => [
                        'session_examen_blanc_id' => ['La session d\'examen blanc doit être absente ou null pour une interrogation ou un devoir.'],
                    ],
                ], 422);
            }

            if (empty($validated['periode_id'])) {
                return response()->json([
                    'message' => 'La période est obligatoire pour une interrogation ou un devoir.',
                    'errors' => [
                        'periode_id' => ['La période est obligatoire pour une interrogation ou un devoir.'],
                    ],
                ], 422);
            }

            $periode = Periode::where('etablissement_id', $classe->etablissement_id)
                ->findOrFail((int) $validated['periode_id']);

            if (! $anneeCourante || (int) $periode->annee_scolaire_id !== (int) $anneeCourante->id) {
                return response()->json([
                    'message' => 'La période sélectionnée doit appartenir à l\'année scolaire courante de l\'établissement.',
                    'errors' => [
                        'periode_id' => ['La période sélectionnée doit appartenir à l\'année scolaire courante de l\'établissement.'],
                    ],
                ], 422);
            }

            if ($type === TypeEvaluation::DEVOIR) {
                $nbDevoirs = Evaluation::where('classe_id', $classe->id)
                    ->where('matiere_id', $matiere->id)
                    ->where('periode_id', $periode->id)
                    ->where('type', TypeEvaluation::DEVOIR->value)
                    ->count();

                if ($nbDevoirs >= 2) {
                    return response()->json([
                        'message' => 'Le nombre maximum de 2 devoirs par matière et par période est déjà atteint pour cette classe.',
                        'errors' => [
                            'type' => ['Maximum 2 évaluations de type devoir par classe, matière et période.'],
                        ],
                    ], 422);
                }
            }
        }

        if ($user && $user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::where('user_id', $user->id)->first();

            $estAffecte = $enseignant && Affectation::where('enseignant_id', $enseignant->id)
                ->where('classe_id', $classe->id)
                ->where('matiere_id', $matiere->id)
                ->where('annee_scolaire_id', $anneeCourante->id)
                ->exists();

            if (! $estAffecte) {
                return response()->json([
                    'message' => 'Accès refusé. Vous n\'êtes pas affecté à cette classe et cette matière pour l\'année en cours.',
                ], 403);
            }

            $enseignantId = $enseignant->id;
        } else {
            if (! empty($validated['enseignant_id'])) {
                $enseignant = Enseignant::where('etablissement_id', $classe->etablissement_id)
                    ->findOrFail((int) $validated['enseignant_id']);
                $enseignantId = $enseignant->id;
            } else {
                $affectation = Affectation::where('classe_id', $classe->id)
                    ->where('matiere_id', $matiere->id)
                    ->where('annee_scolaire_id', $anneeCourante->id)
                    ->first();

                if (! $affectation) {
                    return response()->json([
                        'message' => 'Aucun enseignant affecté n\'a été trouvé pour cette classe et cette matière. Veuillez préciser enseignant_id.',
                        'errors' => [
                            'enseignant_id' => ['L\'identifiant de l\'enseignant est requis lorsqu\'aucune affectation n\'existe.'],
                        ],
                    ], 422);
                }

                $enseignantId = $affectation->enseignant_id;
            }
        }

        $statut = ($user && $user->hasRole(Role::ENSEIGNANT))
            ? StatutEvaluation::BROUILLON
            : (isset($validated['statut']) ? StatutEvaluation::from((string) $validated['statut']) : StatutEvaluation::BROUILLON);

        $evaluation = Evaluation::create([
            'etablissement_id' => $classe->etablissement_id,
            'annee_scolaire_id' => $anneeCourante->id,
            'periode_id' => $periode?->id,
            'session_examen_blanc_id' => $session?->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
            'enseignant_id' => $enseignantId,
            'type' => $type,
            'titre' => $validated['titre'] ?? null,
            'date_evaluation' => $validated['date_evaluation'],
            'bareme' => $validated['bareme'] ?? 20.00,
            'statut' => $statut,
        ]);

        $evaluation->load(['classe', 'matiere', 'periode', 'sessionExamenBlanc', 'enseignant', 'etablissement']);

        // Notifier automatiquement les parents lors de la programmation d'un devoir surveillé ou d'une composition
        if (in_array($type, [TypeEvaluation::DEVOIR, TypeEvaluation::COMPOSITION], true) && $periode) {
            $this->notifierParentsDevoirSurveille($evaluation, $classe, $matiere, $periode, $anneeCourante);
        }

        return response()->json(
            (new EvaluationResource($evaluation))->resolve($request),
            201
        );
    }

    /**
     * Informe les parents de tous les élèves inscrits dans la classe lorsqu'un devoir surveillé
     * (1er/2e devoir du 1er ou 2e semestre, ou devoirs des 1er/2e/3e trimestres) est programmé.
     */
    protected function notifierParentsDevoirSurveille(
        Evaluation $evaluation,
        Classe $classe,
        Matiere $matiere,
        Periode $periode,
        AnneeScolaire $anneeCourante
    ): void {
        try {
            $dispatcher = app(NotificationDispatcherService::class);

            $numeroDevoir = Evaluation::withoutGlobalScopes()
                ->where('classe_id', $classe->id)
                ->where('matiere_id', $matiere->id)
                ->where('periode_id', $periode->id)
                ->where('type', $evaluation->type->value)
                ->where('id', '<=', $evaluation->id)
                ->count();

            $inscriptions = Inscription::withoutGlobalScopes()
                ->where('classe_id', $classe->id)
                ->where('annee_scolaire_id', $anneeCourante->id)
                ->where('statut', 'active')
                ->with(['eleve' => fn ($q) => $q->withoutGlobalScopes()])
                ->get();

            $dateFormatee = $evaluation->date_evaluation
                ? \Illuminate\Support\Carbon::parse($evaluation->date_evaluation)->format('d/m/Y')
                : now()->format('d/m/Y');

            foreach ($inscriptions as $inscription) {
                if (! $inscription->eleve) {
                    continue;
                }

                $notification = new DevoirSurveilleNotification(
                    evaluation: $evaluation,
                    eleve: $inscription->eleve,
                    periodeNom: (string) $periode->libelle,
                    matiereNom: (string) $matiere->libelle,
                    classeNom: (string) $classe->libelle,
                    numeroDevoir: max(1, $numeroDevoir),
                    dateFormatee: $dateFormatee
                );

                $dispatcher->notifierParents(
                    $inscription->eleve,
                    $notification,
                    'devoir_surveille',
                    Evaluation::class,
                    $evaluation->id
                );
            }
        } catch (\Throwable $e) {
            Log::warning('Notification parents devoir surveillé échouée', [
                'evaluation_id' => $evaluation->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Affiche le détail d'une évaluation.
     * Un enseignant ne peut voir que ses propres évaluations.
     */
    public function show(Request $request, Evaluation $evaluation): JsonResponse
    {
        $user = $request->user();

        if ($user && $user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::where('user_id', $user->id)->first();
            if (! $enseignant || (int) $evaluation->enseignant_id !== (int) $enseignant->id) {
                return response()->json([
                    'message' => 'Accès refusé. Vous ne pouvez consulter que vos propres évaluations.',
                ], 403);
            }
        }

        $evaluation->load(['classe', 'matiere', 'periode', 'sessionExamenBlanc', 'enseignant']);

        return response()->json(
            (new EvaluationResource($evaluation))->resolve($request)
        );
    }

    /**
     * Met à jour une évaluation.
     * Une évaluation non brouillon ne peut plus être modifiée par un enseignant (403).
     */
    public function update(UpdateEvaluationRequest $request, Evaluation $evaluation): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if ($user && $user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::where('user_id', $user->id)->first();
            if (! $enseignant || (int) $evaluation->enseignant_id !== (int) $enseignant->id) {
                return response()->json([
                    'message' => 'Accès refusé. Vous ne pouvez modifier que vos propres évaluations.',
                ], 403);
            }

            if ($evaluation->statut !== StatutEvaluation::BROUILLON) {
                return response()->json([
                    'message' => 'Impossible de modifier cette évaluation car elle a déjà été validée ou publiée.',
                ], 403);
            }

            unset($validated['statut']);
        }

        if (isset($validated['type'])) {
            $nouveauType = TypeEvaluation::from((string) $validated['type']);
            if ($nouveauType === TypeEvaluation::DEVOIR && $evaluation->type !== TypeEvaluation::DEVOIR) {
                $nbDevoirs = Evaluation::where('classe_id', $evaluation->classe_id)
                    ->where('matiere_id', $evaluation->matiere_id)
                    ->where('periode_id', $evaluation->periode_id)
                    ->where('type', TypeEvaluation::DEVOIR->value)
                    ->where('id', '!=', $evaluation->id)
                    ->count();

                if ($nbDevoirs >= 2) {
                    return response()->json([
                        'message' => 'Le nombre maximum de 2 devoirs par matière et par période est déjà atteint pour cette classe.',
                        'errors' => [
                            'type' => ['Maximum 2 évaluations de type devoir par classe, matière et période.'],
                        ],
                    ], 422);
                }
            }
        }

        $evaluation->update($validated);
        $evaluation->load(['classe', 'matiere', 'periode', 'sessionExamenBlanc', 'enseignant']);

        return response()->json(
            (new EvaluationResource($evaluation))->resolve($request)
        );
    }

    /**
     * Supprime (soft delete) une évaluation.
     * Une évaluation non brouillon ne peut plus être supprimée par un enseignant (403).
     */
    public function destroy(Request $request, Evaluation $evaluation): JsonResponse
    {
        $user = $request->user();

        if ($user && $user->hasRole(Role::ENSEIGNANT)) {
            $enseignant = Enseignant::where('user_id', $user->id)->first();
            if (! $enseignant || (int) $evaluation->enseignant_id !== (int) $enseignant->id) {
                return response()->json([
                    'message' => 'Accès refusé. Vous ne pouvez supprimer que vos propres évaluations.',
                ], 403);
            }

            if ($evaluation->statut !== StatutEvaluation::BROUILLON) {
                return response()->json([
                    'message' => 'Impossible de supprimer cette évaluation car elle a déjà été validée ou publiée.',
                ], 403);
            }
        }

        $evaluation->delete();

        return response()->json([
            'message' => 'Évaluation supprimée avec succès.',
        ]);
    }

    /**
     * POST /api/evaluations/{evaluation}/valider
     * Valide une évaluation (enseignant propriétaire, directeur ou admin).
     */
    public function valider(Request $request, Evaluation $evaluation): JsonResponse
    {
        $evaluationValidee = $this->noteService->validerEvaluation($evaluation, $request->user());

        return response()->json(
            (new EvaluationResource($evaluationValidee))->resolve($request)
        );
    }

    /**
     * POST /api/evaluations/{evaluation}/publier
     * Publie une évaluation (directeur ou admin uniquement).
     */
    public function publier(Request $request, Evaluation $evaluation): JsonResponse
    {
        $evaluationPubliee = $this->noteService->publierEvaluation($evaluation);

        return response()->json(
            (new EvaluationResource($evaluationPubliee))->resolve($request)
        );
    }

    /**
     * POST /api/evaluations/{evaluation}/rouvrir
     * Rouvre / dépublie une évaluation avec un motif obligatoire (directeur ou admin uniquement).
     */
    public function rouvrir(RouvrirEvaluationRequest $request, Evaluation $evaluation): JsonResponse
    {
        $validated = $request->validated();
        $evaluationRouverte = $this->noteService->rouvrirEvaluation($evaluation, $validated['motif']);

        return response()->json(
            (new EvaluationResource($evaluationRouverte))->resolve($request)
        );
    }
}
