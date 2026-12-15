<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Enseignant;
use App\Models\EnseignantContrat;
use App\Models\Etablissement;
use App\Models\PointageHeure;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class RhEnseignantController extends Controller
{
    /**
     * GET /api/rh/contrats
     */
    public function contrats(Request $request): JsonResponse
    {
        $etabId = (int) ($request->user()->etablissement_id ?: $request->query('etablissement_id'));

        $enseignants = Enseignant::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->orderBy('nom')
            ->get();

        $contrats = EnseignantContrat::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->get()
            ->keyBy('enseignant_id');

        $data = $enseignants->map(function (Enseignant $ens) use ($contrats) {
            /** @var EnseignantContrat|null $c */
            $c = $contrats->get($ens->id);

            return [
                'enseignant_id' => $ens->id,
                'nom_complet' => trim($ens->nom.' '.$ens->prenoms),
                'specialite' => $ens->specialite,
                'telephone' => $ens->telephone,
                'contrat_id' => $c?->id,
                'type_contrat' => $c?->type_contrat ?? 'vacataire',
                'salaire_mensuel_fcfa' => (int) ($c?->salaire_mensuel_fcfa ?? 0),
                'taux_horaire_fcfa' => (int) ($c?->taux_horaire_fcfa ?? 0),
                'date_debut' => $c?->date_debut?->format('Y-m-d'),
                'date_fin' => $c?->date_fin?->format('Y-m-d'),
                'actif' => $c ? (bool) $c->actif : true,
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    /**
     * POST /api/rh/contrats (création ou mise à jour du contrat d'un enseignant)
     */
    public function storeContrat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'enseignant_id' => ['required', 'integer', 'exists:enseignants,id'],
            'type_contrat' => ['required', 'string', Rule::in(['permanent', 'vacataire'])],
            'salaire_mensuel_fcfa' => ['required', 'integer', 'min:0', 'max:50000000'],
            'taux_horaire_fcfa' => ['required', 'integer', 'min:0', 'max:500000'],
            'date_debut' => ['nullable', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:date_debut'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        $ens = Enseignant::withoutGlobalScopes()->findOrFail($validated['enseignant_id']);
        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== (int) $ens->etablissement_id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        $contrat = EnseignantContrat::withoutGlobalScopes()->updateOrCreate(
            [
                'etablissement_id' => $ens->etablissement_id,
                'enseignant_id' => $ens->id,
            ],
            [
                'type_contrat' => $validated['type_contrat'],
                'salaire_mensuel_fcfa' => $validated['salaire_mensuel_fcfa'],
                'taux_horaire_fcfa' => $validated['taux_horaire_fcfa'],
                'date_debut' => $validated['date_debut'] ?? null,
                'date_fin' => $validated['date_fin'] ?? null,
                'actif' => $validated['actif'] ?? true,
            ]
        );

        return response()->json([
            'message' => 'Contrat enseignant enregistré avec succès.',
            'data' => $contrat,
        ], 201);
    }

    /**
     * GET /api/rh/heures?mois=YYYY-MM
     */
    public function heures(Request $request): JsonResponse
    {
        $etabId = (int) ($request->user()->etablissement_id ?: $request->query('etablissement_id'));
        $mois = (string) $request->query('mois', now()->format('Y-m'));

        $debut = Carbon::createFromFormat('Y-m', $mois)->startOfMonth()->toDateString();
        $fin = Carbon::createFromFormat('Y-m', $mois)->endOfMonth()->toDateString();

        $pointages = PointageHeure::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->whereBetween('date_cours', [$debut, $fin])
            ->with([
                'enseignant' => fn ($q) => $q->withoutGlobalScopes(),
                'classe' => fn ($q) => $q->withoutGlobalScopes(),
                'matiere' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->orderByDesc('date_cours')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PointageHeure $p) => [
                'id' => $p->id,
                'enseignant_id' => $p->enseignant_id,
                'enseignant_nom' => $p->enseignant ? trim($p->enseignant->nom.' '.$p->enseignant->prenoms) : '-',
                'classe_libelle' => $p->classe?->libelle ?? '-',
                'matiere_libelle' => $p->matiere?->libelle ?? '-',
                'date_cours' => $p->date_cours?->format('Y-m-d'),
                'heures' => (float) $p->heures,
                'statut' => $p->statut,
                'observation' => $p->observation,
            ])->values();

        return response()->json(['data' => $pointages]);
    }

    /**
     * POST /api/rh/heures
     */
    public function storeHeure(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'enseignant_id' => ['required', 'integer', 'exists:enseignants,id'],
            'classe_id' => ['nullable', 'integer', 'exists:classes,id'],
            'matiere_id' => ['nullable', 'integer', 'exists:matieres,id'],
            'date_cours' => ['required', 'date'],
            'heures' => ['required', 'numeric', 'min:0.5', 'max:12'],
            'observation' => ['nullable', 'string', 'max:255'],
            'valider_immediatement' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        $ens = Enseignant::withoutGlobalScopes()->findOrFail($validated['enseignant_id']);
        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== (int) $ens->etablissement_id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $ens->etablissement_id)
            ->where('est_courante', true)
            ->firstOrFail();

        $valide = (bool) ($validated['valider_immediatement'] ?? true);

        $pointage = PointageHeure::create([
            'etablissement_id' => $ens->etablissement_id,
            'annee_scolaire_id' => $annee->id,
            'enseignant_id' => $ens->id,
            'classe_id' => $validated['classe_id'] ?? null,
            'matiere_id' => $validated['matiere_id'] ?? null,
            'date_cours' => $validated['date_cours'],
            'heures' => $validated['heures'],
            'statut' => $valide ? 'valide' : 'en_attente',
            'observation' => $validated['observation'] ?? null,
            'valide_par_user_id' => $valide ? $user->id : null,
        ]);

        return response()->json([
            'message' => 'Heures de cours enregistrées.',
            'data' => $pointage,
        ], 201);
    }

    /**
     * POST /api/rh/heures/{pointage}/valider
     */
    public function validerHeure(Request $request, PointageHeure $pointage): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== (int) $pointage->etablissement_id) {
            return response()->json(['message' => 'Pointage introuvable.'], 404);
        }

        $pointage->update([
            'statut' => 'valide',
            'valide_par_user_id' => $user->id,
        ]);

        return response()->json(['message' => 'Pointage d\'heures validé.', 'data' => $pointage]);
    }

    /**
     * GET /api/rh/etat-paie?mois=YYYY-MM
     */
    public function etatPaie(Request $request): JsonResponse
    {
        $etabId = (int) ($request->user()->etablissement_id ?: $request->query('etablissement_id'));
        $mois = (string) $request->query('mois', now()->format('Y-m'));

        return response()->json(['data' => $this->calculerEtatPaie($etabId, $mois)]);
    }

    /**
     * GET /api/rh/etat-paie/pdf?mois=YYYY-MM
     */
    public function etatPaiePdf(Request $request): Response
    {
        $etabId = (int) ($request->user()->etablissement_id ?: $request->query('etablissement_id'));
        $mois = (string) $request->query('mois', now()->format('Y-m'));

        $etablissement = Etablissement::findOrFail($etabId);
        $etat = $this->calculerEtatPaie($etabId, $mois);

        $pdf = Pdf::loadView('rh.etat_paie', [
            'etablissement' => $etablissement,
            'etat' => $etat,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("scolaris-etat-paie-{$mois}.pdf");
    }

    protected function calculerEtatPaie(int $etabId, string $mois): array
    {
        $debut = Carbon::createFromFormat('Y-m', $mois)->startOfMonth()->toDateString();
        $fin = Carbon::createFromFormat('Y-m', $mois)->endOfMonth()->toDateString();

        $enseignants = Enseignant::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->orderBy('nom')
            ->get();

        $contrats = EnseignantContrat::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->get()
            ->keyBy('enseignant_id');

        $heuresParEns = PointageHeure::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('statut', 'valide')
            ->whereBetween('date_cours', [$debut, $fin])
            ->selectRaw('enseignant_id, SUM(heures) as total_heures')
            ->groupBy('enseignant_id')
            ->pluck('total_heures', 'enseignant_id');

        $totalMasseSalariale = 0;
        $totalHeures = 0.0;

        $lignes = $enseignants->map(function (Enseignant $ens) use ($contrats, $heuresParEns, &$totalMasseSalariale, &$totalHeures) {
            /** @var EnseignantContrat|null $c */
            $c = $contrats->get($ens->id);
            $type = $c?->type_contrat ?? 'vacataire';
            $salaireFixe = $type === 'permanent' ? (int) ($c?->salaire_mensuel_fcfa ?? 0) : 0;
            $tauxHoraire = (int) ($c?->taux_horaire_fcfa ?? 0);
            $heures = round((float) ($heuresParEns[$ens->id] ?? 0), 2);
            $montantVacations = (int) round($heures * $tauxHoraire);
            $netAPayer = $salaireFixe + $montantVacations;

            $totalMasseSalariale += $netAPayer;
            $totalHeures += $heures;

            return [
                'enseignant_id' => $ens->id,
                'nom_complet' => trim($ens->nom.' '.$ens->prenoms),
                'specialite' => $ens->specialite,
                'type_contrat' => $type,
                'salaire_fixe_fcfa' => $salaireFixe,
                'taux_horaire_fcfa' => $tauxHoraire,
                'heures_validees' => $heures,
                'montant_vacations_fcfa' => $montantVacations,
                'net_a_payer_fcfa' => $netAPayer,
            ];
        })->values()->all();

        return [
            'mois' => $mois,
            'total_heures' => round($totalHeures, 2),
            'masse_salariale_fcfa' => $totalMasseSalariale,
            'lignes' => $lignes,
        ];
    }
}
