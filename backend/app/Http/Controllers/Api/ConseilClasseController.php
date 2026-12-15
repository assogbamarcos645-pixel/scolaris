<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutBulletin;
use App\Enums\StatutInscription;
use App\Enums\TypeAbsence;
use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\FaitEleve;
use App\Models\Inscription;
use App\Models\Periode;
use App\Services\BulletinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConseilClasseController extends Controller
{
    public function __construct(
        protected BulletinService $bulletinService
    ) {}

    /**
     * GET /api/periodes
     * Retourne les périodes de l'année scolaire courante de l'établissement.
     */
    public function periodes(Request $request): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) ($user->etablissement_id ?: $request->query('etablissement_id'));

        $annee = \App\Models\AnneeScolaire::withoutGlobalScopes()
            ->when($etabId, fn ($q) => $q->where('etablissement_id', $etabId))
            ->where('est_courante', true)
            ->first();

        if (! $annee) {
            return response()->json(['data' => []]);
        }

        $periodes = Periode::withoutGlobalScopes()
            ->where('annee_scolaire_id', $annee->id)
            ->orderBy('numero')
            ->get()
            ->map(fn (Periode $p) => [
                'id' => $p->id,
                'libelle' => $p->libelle,
                'numero' => $p->numero,
                'date_debut' => $p->date_debut?->format('Y-m-d'),
                'date_fin' => $p->date_fin?->format('Y-m-d'),
                'est_cloturee' => (bool) $p->est_cloturee,
            ])
            ->values();

        return response()->json(['data' => $periodes]);
    }

    /**
     * GET /api/conseil-classe?classe_id=...&periode_id=...
     */
    public function show(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'classe_id' => ['required', 'integer', 'exists:classes,id'],
            'periode_id' => ['required', 'integer', 'exists:periodes,id'],
        ]);

        $user = $request->user();
        $classe = Classe::withoutGlobalScopes()->with('niveau')->findOrFail($validated['classe_id']);
        $periode = Periode::withoutGlobalScopes()->findOrFail($validated['periode_id']);

        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== (int) $classe->etablissement_id) {
            return response()->json(['message' => 'Accès refusé pour cette classe.'], 403);
        }

        $inscriptions = Inscription::withoutGlobalScopes()
            ->where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $classe->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->with(['eleve' => fn ($q) => $q->withoutGlobalScopes()])
            ->get();

        $eleveIds = $inscriptions->pluck('eleve_id')->filter()->values();

        $bulletins = Bulletin::withoutGlobalScopes()
            ->where('classe_id', $classe->id)
            ->where('periode_id', $periode->id)
            ->whereNull('deleted_at')
            ->get()
            ->keyBy('eleve_id');

        $absencesParEleve = Absence::withoutGlobalScopes()
            ->whereIn('eleve_id', $eleveIds)
            ->where('periode_id', $periode->id)
            ->where('type', TypeAbsence::ABSENCE->value)
            ->where('justifiee', false)
            ->whereNull('deleted_at')
            ->selectRaw('eleve_id, COUNT(*) as total')
            ->groupBy('eleve_id')
            ->pluck('total', 'eleve_id');

        $faitsParEleve = FaitEleve::withoutGlobalScopes()
            ->whereIn('eleve_id', $eleveIds)
            ->whereNull('deleted_at')
            ->selectRaw('eleve_id, COUNT(*) as total')
            ->groupBy('eleve_id')
            ->pluck('total', 'eleve_id');

        $lignes = $inscriptions->map(function (Inscription $ins) use ($bulletins, $absencesParEleve, $faitsParEleve) {
            $eleve = $ins->eleve;
            if (! $eleve) {
                return null;
            }
            /** @var Bulletin|null $b */
            $b = $bulletins->get($eleve->id);
            $snap = is_array($b?->snapshot) ? $b->snapshot : [];
            $moyenne = isset($snap['moyenne_generale']) ? (float) $snap['moyenne_generale'] : null;
            $absNj = (int) ($absencesParEleve[$eleve->id] ?? 0);

            return [
                'eleve_id' => $eleve->id,
                'matricule' => $eleve->matricule,
                'nom_complet' => trim($eleve->nom.' '.$eleve->prenoms),
                'sexe' => $eleve->sexe instanceof \BackedEnum ? $eleve->sexe->value : (string) $eleve->sexe,
                'bulletin_id' => $b?->id,
                'statut_bulletin' => $b ? ($b->statut instanceof \BackedEnum ? $b->statut->value : (string) $b->statut) : 'non_genere',
                'moyenne_generale' => $moyenne,
                'rang' => $snap['rang'] ?? null,
                'absences_nj' => $absNj,
                'faits_count' => (int) ($faitsParEleve[$eleve->id] ?? 0),
                'mention_suggeree' => $this->suggererMention($moyenne, $absNj),
                'decision' => $b?->decision ?? ($snap['decision'] ?? null),
                'appreciation_generale' => $b?->appreciation_generale ?? '',
            ];
        })->filter()->sortBy([
            fn ($a, $b) => ($b['moyenne_generale'] ?? -1) <=> ($a['moyenne_generale'] ?? -1),
            ['nom_complet', 'asc'],
        ])->values();

        $moyennesValides = $lignes->pluck('moyenne_generale')->filter(fn ($v) => $v !== null);
        $nbAdmis = $moyennesValides->filter(fn ($v) => $v >= 10)->count();

        return response()->json([
            'data' => [
                'classe' => [
                    'id' => $classe->id,
                    'libelle' => $classe->libelle,
                    'niveau' => $classe->niveau?->libelle,
                    'effectif' => $lignes->count(),
                ],
                'periode' => [
                    'id' => $periode->id,
                    'libelle' => $periode->libelle,
                ],
                'synthese' => [
                    'moyenne_classe' => $moyennesValides->count() > 0 ? round($moyennesValides->avg(), 2) : null,
                    'taux_reussite' => $moyennesValides->count() > 0 ? round(($nbAdmis / $moyennesValides->count()) * 100, 1) : null,
                    'nb_bulletins_generes' => $bulletins->count(),
                    'nb_bulletins_publies' => $bulletins->filter(fn ($b) => $b->estPublie())->count(),
                ],
                'eleves' => $lignes,
            ],
        ]);
    }

    /**
     * POST /api/conseil-classe/enregistrer
     * Enregistre en lot les décisions et appréciations du conseil (et peut publier toute la classe).
     */
    public function enregistrer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'decisions' => ['required', 'array', 'min:1'],
            'decisions.*.bulletin_id' => ['required', 'integer', 'exists:bulletins,id'],
            'decisions.*.decision' => ['nullable', 'string', 'max:120'],
            'decisions.*.appreciation_generale' => ['nullable', 'string', 'max:1000'],
            'publier_tout' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        $publierTout = (bool) ($validated['publier_tout'] ?? false);
        $majCount = 0;
        $publiesCount = 0;

        foreach ($validated['decisions'] as $item) {
            /** @var Bulletin|null $bulletin */
            $bulletin = Bulletin::withoutGlobalScopes()->find($item['bulletin_id']);
            if (! $bulletin) {
                continue;
            }
            if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== (int) $bulletin->etablissement_id) {
                continue;
            }
            if ($bulletin->estPublie()) {
                continue;
            }

            $bulletin->update([
                'decision' => $item['decision'] ?? $bulletin->decision,
                'appreciation_generale' => $item['appreciation_generale'] ?? $bulletin->appreciation_generale,
            ]);
            $majCount++;

            if ($publierTout) {
                $this->bulletinService->publier($bulletin);
                $publiesCount++;
            }
        }

        return response()->json([
            'message' => $publierTout
                ? "{$majCount} décision(s) enregistrée(s) et {$publiesCount} bulletin(s) publié(s)."
                : "{$majCount} appréciation(s) du conseil de classe enregistrée(s).",
            'data' => [
                'mis_a_jour' => $majCount,
                'publies' => $publiesCount,
            ],
        ]);
    }

    protected function suggererMention(?float $moyenne, int $absencesNj): string
    {
        if ($moyenne === null) {
            return 'Notes incomplètes';
        }
        if ($moyenne >= 16 && $absencesNj <= 1) {
            return 'Félicitations';
        }
        if ($moyenne >= 14 && $absencesNj <= 2) {
            return 'Tableau d\'honneur';
        }
        if ($moyenne >= 12) {
            return 'Encouragements';
        }
        if ($moyenne >= 10) {
            return 'Passable';
        }
        if ($moyenne >= 8) {
            return 'Insuffisant — Doit redoubler d\'efforts';
        }

        return 'Avertissement travail';
    }
}
