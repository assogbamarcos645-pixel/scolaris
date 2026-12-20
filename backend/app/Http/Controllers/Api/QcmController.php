<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutEvaluation;
use App\Enums\StatutInscription;
use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Evaluation;
use App\Models\Note;
use App\Models\Periode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QcmController extends Controller
{
    /**
     * GET /api/qcms
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) $user->etablissement_id;

        $query = DB::table('qcms as q')
            ->join('classes as c', 'c.id', '=', 'q.classe_id')
            ->join('matieres as m', 'm.id', '=', 'q.matiere_id')
            ->leftJoin('users as u', 'u.id', '=', 'q.auteur_user_id')
            ->where('q.etablissement_id', $etabId)
            ->whereNull('q.deleted_at')
            ->select([
                'q.*',
                'c.libelle as classe_libelle',
                'm.libelle as matiere_libelle',
                'u.name as auteur_nom',
                DB::raw('(SELECT COUNT(*) FROM qcm_questions qq WHERE qq.qcm_id = q.id) as nb_questions'),
                DB::raw('(SELECT COUNT(*) FROM qcm_tentatives qt WHERE qt.qcm_id = q.id) as nb_tentatives'),
            ]);

        $eleveId = null;
        if ($user->hasRole(Role::ELEVE)) {
            $eleve = Eleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $eleveId = $eleve?->id;
            $classeId = $eleve?->inscriptions()
                ->withoutGlobalScopes()
                ->where('statut', StatutInscription::ACTIVE->value)
                ->latest('id')
                ->value('classe_id');

            if (! $classeId) {
                return response()->json(['data' => []]);
            }
            $query->where('q.classe_id', $classeId)->where('q.publie', true);
        } elseif ($request->filled('classe_id')) {
            $query->where('q.classe_id', (int) $request->query('classe_id'));
        }

        $qcms = $query->orderByDesc('q.created_at')->limit(80)->get()->map(function ($q) use ($eleveId) {
            $item = (array) $q;
            if ($eleveId) {
                $tentative = DB::table('qcm_tentatives')
                    ->where('qcm_id', $q->id)
                    ->where('eleve_id', $eleveId)
                    ->first();
                $item['ma_tentative'] = $tentative;
            }
            return $item;
        })->values();

        return response()->json(['data' => $qcms]);
    }

    /**
     * GET /api/qcms/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) $user->etablissement_id;

        $qcm = DB::table('qcms')
            ->where('id', $id)
            ->where('etablissement_id', $etabId)
            ->whereNull('deleted_at')
            ->first();

        if (! $qcm) {
            return response()->json(['message' => 'QCM introuvable.'], 404);
        }

        $isEleve = $user->hasRole(Role::ELEVE);
        $maTentative = null;
        if ($isEleve) {
            $eleve = Eleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            if ($eleve) {
                $maTentative = DB::table('qcm_tentatives')
                    ->where('qcm_id', $qcm->id)
                    ->where('eleve_id', $eleve->id)
                    ->first();
            }
        }

        $questions = DB::table('qcm_questions')
            ->where('qcm_id', $qcm->id)
            ->orderBy('ordre')
            ->get()
            ->map(function ($q) use ($isEleve, $maTentative) {
                $row = [
                    'id' => $q->id,
                    'ordre' => $q->ordre,
                    'enonce' => $q->enonce,
                    'options' => json_decode((string) $q->options, true) ?: [],
                    'points' => (float) $q->points,
                ];
                if (! $isEleve || $maTentative !== null) {
                    $row['bonne_reponse_index'] = (int) $q->bonne_reponse_index;
                }
                return $row;
            })->values();

        return response()->json([
            'qcm' => $qcm,
            'questions' => $questions,
            'ma_tentative' => $maTentative,
        ]);
    }

    /**
     * POST /api/qcms
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'classe_id' => ['required', 'integer', 'exists:classes,id'],
            'matiere_id' => ['required', 'integer', 'exists:matieres,id'],
            'periode_id' => ['nullable', 'integer', 'exists:periodes,id'],
            'titre' => ['required', 'string', 'max:180'],
            'consignes' => ['nullable', 'string', 'max:2000'],
            'duree_minutes' => ['sometimes', 'integer', 'min:5', 'max:180'],
            'bareme' => ['sometimes', 'numeric', 'min:1', 'max:100'],
            'date_limite' => ['nullable', 'date'],
            'questions' => ['required', 'array', 'min:1', 'max:50'],
            'questions.*.enonce' => ['required', 'string', 'max:1000'],
            'questions.*.options' => ['required', 'array', 'min:2', 'max:6'],
            'questions.*.bonne_reponse_index' => ['required', 'integer', 'min:0'],
            'questions.*.points' => ['sometimes', 'numeric', 'min:0.25', 'max:20'],
        ]);

        $user = $request->user();
        $etabId = (int) $user->etablissement_id;

        // Sécurité multi-tenant : la classe et la matière doivent appartenir à l'établissement
        $classeOk = DB::table('classes')->where('id', $validated['classe_id'])->where('etablissement_id', $etabId)->exists();
        $matiereOk = DB::table('matieres')->where('id', $validated['matiere_id'])->where('etablissement_id', $etabId)->exists();
        if (! $classeOk || ! $matiereOk) {
            return response()->json(['message' => 'Classe ou matière non autorisée pour votre établissement.'], 403);
        }

        $qcmId = DB::transaction(function () use ($validated, $user, $etabId) {
            $id = DB::table('qcms')->insertGetId([
                'etablissement_id' => $etabId,
                'classe_id' => $validated['classe_id'],
                'matiere_id' => $validated['matiere_id'],
                'periode_id' => $validated['periode_id'] ?? null,
                'auteur_user_id' => $user->id,
                'titre' => trim($validated['titre']),
                'consignes' => $validated['consignes'] ?? null,
                'duree_minutes' => (int) ($validated['duree_minutes'] ?? 30),
                'bareme' => (float) ($validated['bareme'] ?? 20),
                'publie' => true,
                'date_limite' => $validated['date_limite'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($validated['questions'] as $idx => $q) {
                DB::table('qcm_questions')->insert([
                    'qcm_id' => $id,
                    'ordre' => $idx + 1,
                    'enonce' => trim($q['enonce']),
                    'options' => json_encode(array_values($q['options']), JSON_UNESCAPED_UNICODE),
                    'bonne_reponse_index' => (int) $q['bonne_reponse_index'],
                    'points' => (float) ($q['points'] ?? 1),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $id;
        });

        return response()->json([
            'message' => 'QCM publié avec succès.',
            'data' => DB::table('qcms')->find($qcmId),
        ], 201);
    }

    /**
     * POST /api/qcms/{id}/soumettre
     * L'élève soumet ses réponses : correction automatique instantanée.
     */
    public function soumettre(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $eleve = Eleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
        if (! $eleve) {
            return response()->json(['message' => 'Profil élève requis pour composer ce QCM.'], 403);
        }

        $qcm = DB::table('qcms')
            ->where('id', $id)
            ->where('etablissement_id', $eleve->etablissement_id)
            ->whereNull('deleted_at')
            ->first();

        if (! $qcm) {
            return response()->json(['message' => 'QCM introuvable.'], 404);
        }

        // Vérifier que l'élève appartient bien à la classe du QCM
        $inscritClasse = DB::table('inscriptions')
            ->where('eleve_id', $eleve->id)
            ->where('classe_id', $qcm->classe_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->exists();
        if (! $inscritClasse) {
            return response()->json(['message' => 'Ce QCM n\'est pas destiné à votre classe.'], 403);
        }

        $existing = DB::table('qcm_tentatives')
            ->where('qcm_id', $qcm->id)
            ->where('eleve_id', $eleve->id)
            ->first();
        if ($existing) {
            return response()->json(['message' => 'Vous avez déjà soumis ce QCM.', 'data' => $existing], 422);
        }

        $validated = $request->validate([
            'reponses' => ['required', 'array'],
        ]);

        $questions = DB::table('qcm_questions')->where('qcm_id', $qcm->id)->get();
        $scoreBrut = 0.0;
        $scoreMax = 0.0;

        foreach ($questions as $q) {
            $pts = (float) $q->points;
            $scoreMax += $pts;
            $rep = $validated['reponses'][(string) $q->id] ?? $validated['reponses'][$q->id] ?? null;
            if ($rep !== null && (int) $rep === (int) $q->bonne_reponse_index) {
                $scoreBrut += $pts;
            }
        }

        $bareme = (float) ($qcm->bareme ?: 20);
        $noteSurBareme = $scoreMax > 0 ? round(($scoreBrut / $scoreMax) * $bareme, 2) : 0.0;

        $tentativeId = DB::table('qcm_tentatives')->insertGetId([
            'qcm_id' => $qcm->id,
            'eleve_id' => $eleve->id,
            'reponses' => json_encode($validated['reponses']),
            'score_brut' => $scoreBrut,
            'score_max' => $scoreMax,
            'note_sur_bareme' => $noteSurBareme,
            'soumis_le' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => "QCM corrigé automatiquement : {$noteSurBareme}/{$bareme}.",
            'data' => DB::table('qcm_tentatives')->find($tentativeId),
        ], 201);
    }

    /**
     * POST /api/qcms/{id}/importer-notes
     * Crée/réutilise une évaluation et importe automatiquement les notes des tentatives QCM dans le carnet de notes.
     */
    public function importerDansNotes(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) $user->etablissement_id;

        $qcm = DB::table('qcms')
            ->where('id', $id)
            ->where('etablissement_id', $etabId)
            ->whereNull('deleted_at')
            ->first();

        if (! $qcm) {
            return response()->json(['message' => 'QCM introuvable.'], 404);
        }

        $tentatives = DB::table('qcm_tentatives')->where('qcm_id', $qcm->id)->get();
        if ($tentatives->isEmpty()) {
            return response()->json(['message' => 'Aucune copie soumise à importer pour ce QCM.'], 422);
        }

        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('est_courante', true)
            ->first();

        $periodeId = $qcm->periode_id
            ?? Periode::withoutGlobalScopes()
                ->where('etablissement_id', $etabId)
                ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
                ->orderBy('numero')
                ->value('id');

        if (! $periodeId) {
            return response()->json(['message' => 'Aucune période scolaire configurée pour importer les notes.'], 422);
        }

        $enseignantId = Enseignant::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('user_id', $user->id)
            ->value('id')
            ?? Enseignant::withoutGlobalScopes()
                ->where('etablissement_id', $etabId)
                ->value('id');

        $evaluationId = $qcm->evaluation_id;
        if (! $evaluationId) {
            $eval = Evaluation::create([
                'etablissement_id' => $etabId,
                'annee_scolaire_id' => $annee?->id,
                'classe_id' => $qcm->classe_id,
                'matiere_id' => $qcm->matiere_id,
                'periode_id' => $periodeId,
                'enseignant_id' => $enseignantId,
                'type' => 'interrogation',
                'titre' => '[QCM] ' . $qcm->titre,
                'date_evaluation' => now()->toDateString(),
                'bareme' => $qcm->bareme,
                'statut' => StatutEvaluation::BROUILLON,
            ]);
            $evaluationId = $eval->id;
            DB::table('qcms')->where('id', $qcm->id)->update(['evaluation_id' => $evaluationId]);
        }

        $importees = 0;
        foreach ($tentatives as $t) {
            Note::updateOrCreate(
                [
                    'evaluation_id' => $evaluationId,
                    'eleve_id' => $t->eleve_id,
                ],
                [
                    'valeur' => (float) $t->note_sur_bareme,
                    'absent' => false,
                    'saisi_par' => $user->id,
                ]
            );
            DB::table('qcm_tentatives')->where('id', $t->id)->update(['importe_dans_notes' => true]);
            $importees++;
        }

        return response()->json([
            'message' => "{$importees} note(s) QCM importée(s) directement dans le carnet de notes.",
            'evaluation_id' => $evaluationId,
            'notes_importees' => $importees,
        ]);
    }
}
