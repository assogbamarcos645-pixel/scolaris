<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\FaitEleve;
use App\Models\ParentEleve;
use App\Models\User;
use App\Notifications\SanctionDisciplinaireNotification;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FaitEleveController extends Controller
{
    /**
     * GET /api/eleves/{eleve}/faits
     * Chronologie des faits actuels sur un apprenant.
     * Les parents ne voient que les faits de leurs propres enfants marqués `visible_parent = true`.
     */
    public function index(Request $request, Eleve $eleve): JsonResponse
    {
        $user = $request->user();
        $estParent = $user && $user->hasRole(Role::PARENT);

        if ($estParent) {
            $parent = ParentEleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $estSonEnfant = $parent && DB::table('eleve_parent')
                ->where('parent_id', $parent->id)
                ->where('eleve_id', $eleve->id)
                ->exists();

            if (! $estSonEnfant) {
                abort(403, 'Accès refusé. Vous ne pouvez consulter que le suivi de vos enfants.');
            }
        }

        $query = FaitEleve::withoutGlobalScopes()
            ->where('etablissement_id', $eleve->etablissement_id)
            ->where('eleve_id', $eleve->id)
            ->whereNull('deleted_at')
            ->with('auteur:id,name,role')
            ->orderByDesc('date_fait')
            ->orderByDesc('id');

        if ($estParent) {
            $query->where('visible_parent', true);
        }

        if ($request->filled('type') && in_array($request->query('type'), FaitEleve::TYPES, true)) {
            $query->where('type', $request->query('type'));
        }

        $faits = $query->get()->map(fn (FaitEleve $f) => $this->formatFait($f))->values();

        return response()->json([
            'data' => $faits,
        ]);
    }

    /**
     * GET /api/discipline/sanctions
     * Liste consolidée des sanctions et faits disciplinaires de l'établissement (Direction, Censeur, Surveillant, Préfet).
     */
    public function sanctionsEtablissement(Request $request): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) $user->etablissement_id;

        $query = FaitEleve::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->whereNull('deleted_at')
            ->where(function ($q): void {
                $q->where('type', 'discipline')->orWhereNotNull('type_sanction');
            })
            ->with([
                'auteur:id,name,role',
                'eleve' => fn ($q) => $q->withoutGlobalScopes()->select('id', 'nom', 'prenoms', 'matricule'),
            ])
            ->orderByDesc('date_fait')
            ->orderByDesc('id');

        if ($request->filled('type_sanction') && in_array($request->query('type_sanction'), FaitEleve::TYPES_SANCTION, true)) {
            $query->where('type_sanction', $request->query('type_sanction'));
        }

        if ($request->filled('eleve_id')) {
            $query->where('eleve_id', (int) $request->query('eleve_id'));
        }

        $items = $query->limit(150)->get()->map(function (FaitEleve $f) {
            $data = $this->formatFait($f);
            $data['eleve'] = $f->eleve ? [
                'id' => $f->eleve->id,
                'nom_complet' => trim($f->eleve->prenoms . ' ' . $f->eleve->nom),
                'matricule' => $f->eleve->matricule,
            ] : null;
            return $data;
        })->values();

        return response()->json(['data' => $items]);
    }

    /**
     * POST /api/eleves/{eleve}/faits
     * Enregistre un nouveau fait ou une sanction disciplinaire formelle sur un apprenant,
     * avec notification automatique aux parents si demandé (par défaut pour les sanctions).
     */
    public function store(Request $request, Eleve $eleve): JsonResponse
    {
        $validated = $request->validate([
            'date_fait' => ['required', 'date'],
            'type' => ['required', 'string', Rule::in(FaitEleve::TYPES)],
            'gravite' => ['required', 'string', Rule::in(FaitEleve::GRAVITES)],
            'type_sanction' => ['nullable', 'string', Rule::in(FaitEleve::TYPES_SANCTION)],
            'decision_prise' => ['nullable', 'string', 'max:255'],
            'titre' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:5000'],
            'visible_parent' => ['sometimes', 'boolean'],
            'notifier_parents' => ['sometimes', 'boolean'],
        ], [
            'date_fait.required' => 'La date du fait est obligatoire.',
            'titre.required' => 'Le titre du fait est obligatoire.',
            'description.required' => 'La description est obligatoire.',
        ]);

        $typeSanction = $validated['type_sanction'] ?? null;
        $estSanction = $validated['type'] === 'discipline' && $typeSanction !== null;
        $notifierParents = array_key_exists('notifier_parents', $validated)
            ? (bool) $validated['notifier_parents']
            : $estSanction;
        $visibleParent = $notifierParents ? true : (bool) ($validated['visible_parent'] ?? false);

        $fait = FaitEleve::create([
            'etablissement_id' => $eleve->etablissement_id,
            'eleve_id' => $eleve->id,
            'auteur_user_id' => $request->user()?->id,
            'date_fait' => $validated['date_fait'],
            'type' => $validated['type'],
            'gravite' => $validated['gravite'],
            'type_sanction' => $typeSanction,
            'decision_prise' => $validated['decision_prise'] ?? null,
            'titre' => $validated['titre'],
            'description' => $validated['description'],
            'visible_parent' => $visibleParent,
        ]);

        $parentsNotifies = 0;
        if ($notifierParents) {
            $parentsNotifies = $this->notifierParentsSanction($fait, $eleve);
            if ($parentsNotifies > 0) {
                $fait->update(['parent_notifie_le' => now()]);
            }
        }

        AuditService::enregistrer(
            action: $estSanction ? 'sanction.enregistree' : 'fait.enregistre',
            entiteType: $estSanction ? 'sanction' : 'fait_eleve',
            entiteId: $fait->id,
            resume: sprintf(
                '%s pour %s %s : %s',
                $typeSanction ? strtoupper($typeSanction) : ucfirst($validated['type']),
                $eleve->prenoms,
                $eleve->nom,
                $validated['titre']
            ),
            details: [
                'eleve_id' => $eleve->id,
                'type_sanction' => $typeSanction,
                'gravite' => $validated['gravite'],
                'parents_notifies' => $parentsNotifies,
            ],
            user: $request->user(),
            etablissementId: (int) $eleve->etablissement_id
        );

        $fait->load('auteur:id,name,role');

        return response()->json([
            'message' => $parentsNotifies > 0
                ? "Mesure enregistrée et {$parentsNotifies} parent(s) notifié(s) automatiquement."
                : 'Fait enregistré avec succès sur la fiche de l\'apprenant.',
            'parents_notifies' => $parentsNotifies,
            'data' => $this->formatFait($fait),
        ], 201);
    }

    /**
     * PUT /api/eleves/{eleve}/faits/{fait}
     * Modifie un fait existant sur la fiche de l'apprenant.
     */
    public function update(Request $request, Eleve $eleve, FaitEleve $fait): JsonResponse
    {
        if ((int) $fait->eleve_id !== (int) $eleve->id) {
            abort(404, 'Fait introuvable pour cet apprenant.');
        }

        $validated = $request->validate([
            'date_fait' => ['sometimes', 'required', 'date'],
            'type' => ['sometimes', 'required', 'string', Rule::in(FaitEleve::TYPES)],
            'gravite' => ['sometimes', 'required', 'string', Rule::in(FaitEleve::GRAVITES)],
            'titre' => ['sometimes', 'required', 'string', 'max:180'],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
            'visible_parent' => ['sometimes', 'boolean'],
        ]);

        $fait->update($validated);
        $fait->load('auteur:id,name,role');

        return response()->json([
            'message' => 'Fait mis à jour avec succès.',
            'data' => $this->formatFait($fait),
        ]);
    }

    /**
     * DELETE /api/eleves/{eleve}/faits/{fait}
     * Supprime un fait de la fiche de l'apprenant.
     */
    public function destroy(Eleve $eleve, FaitEleve $fait): JsonResponse
    {
        if ((int) $fait->eleve_id !== (int) $eleve->id) {
            abort(404, 'Fait introuvable pour cet apprenant.');
        }

        $fait->delete();

        return response()->json([
            'message' => 'Fait supprimé avec succès.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatFait(FaitEleve $fait): array
    {
        return [
            'id' => $fait->id,
            'eleve_id' => $fait->eleve_id,
            'date_fait' => $fait->date_fait?->format('Y-m-d'),
            'type' => $fait->type,
            'gravite' => $fait->gravite,
            'type_sanction' => $fait->type_sanction,
            'decision_prise' => $fait->decision_prise,
            'titre' => $fait->titre,
            'description' => $fait->description,
            'visible_parent' => (bool) $fait->visible_parent,
            'parent_notifie_le' => $fait->parent_notifie_le?->format('Y-m-d H:i'),
            'auteur' => $fait->auteur ? [
                'id' => $fait->auteur->id,
                'name' => $fait->auteur->name,
                'role' => $fait->auteur->role instanceof Role ? $fait->auteur->role->value : $fait->auteur->role,
            ] : null,
            'created_at' => $fait->created_at?->toISOString(),
            'updated_at' => $fait->updated_at?->toISOString(),
        ];
    }

    /**
     * Notifie tous les parents liés à l'élève (in-app + e-mail) lors d'une sanction disciplinaire.
     */
    private function notifierParentsSanction(FaitEleve $fait, Eleve $eleve): int
    {
        $parentIds = DB::table('eleve_parent')
            ->where('eleve_id', $eleve->id)
            ->pluck('parent_id');

        if ($parentIds->isEmpty()) {
            return 0;
        }

        $userIds = ParentEleve::withoutGlobalScopes()
            ->whereIn('id', $parentIds)
            ->whereNotNull('user_id')
            ->pluck('user_id')
            ->unique();

        if ($userIds->isEmpty()) {
            return 0;
        }

        $etabNom = Etablissement::withoutGlobalScopes()
            ->where('id', $eleve->etablissement_id)
            ->value('nom') ?? 'Scolaris';

        $users = User::whereIn('id', $userIds)->where('actif', true)->get();
        $count = 0;

        foreach ($users as $parentUser) {
            try {
                $parentUser->notify(new SanctionDisciplinaireNotification($fait, $eleve, (string) $etabNom));
                $count++;
            } catch (\Throwable) {
                // Ne pas bloquer si l'envoi mail échoue
            }
        }

        return $count;
    }
}
