<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatutInscription;
use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Models\SessionExamenBlanc;
use App\Services\ExamenBlancService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ExamenInspectionController extends Controller
{
    public function __construct(
        private readonly ExamenBlancService $examenBlancService
    ) {}

    /**
     * GET /api/examens/statistiques-officielles
     * Statistiques consolidées BEPC (3ème) / BAC (Terminale) + synthèse toutes classes pour l'inspection (DDESTFP).
     */
    public function statistiquesOfficielles(Request $request): JsonResponse
    {
        $etabId = (int) $request->user()->etablissement_id;
        $sessionId = $request->filled('session_id') ? (int) $request->query('session_id') : null;

        $rapport = $this->construireDonneesInspection($etabId, $sessionId);

        return response()->json($rapport);
    }

    /**
     * GET /api/examens/rapport-inspection/pdf
     * Génère le Rapport Pédagogique & Statistique Officiel (BEPC / BAC / Effectifs) pour l'Inspection (DDESTFP).
     */
    public function rapportInspectionPdf(Request $request): Response
    {
        $etabId = (int) $request->user()->etablissement_id;
        $sessionId = $request->filled('session_id') ? (int) $request->query('session_id') : null;

        $donnees = $this->construireDonneesInspection($etabId, $sessionId);
        $etablissement = Etablissement::withoutGlobalScopes()->find($etabId);

        $pdf = Pdf::loadView('pdf.rapport_inspection', [
            'etablissement' => $etablissement,
            'donnees' => $donnees,
            'date_generation' => now()->format('d/m/Y à H:i'),
        ])->setPaper('a4', 'portrait');

        $filename = sprintf('rapport-inspection-ddestfp-%s.pdf', now()->format('Y-m-d'));

        return $pdf->download($filename);
    }

    /**
     * @return array<string, mixed>
     */
    private function construireDonneesInspection(int $etabId, ?int $sessionId): array
    {
        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('est_courante', true)
            ->first()
            ?? AnneeScolaire::withoutGlobalScopes()
                ->where('etablissement_id', $etabId)
                ->latest('id')
                ->first();

        $classes = Classe::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->whereNull('deleted_at')
            ->with(['niveau' => fn ($q) => $q->withoutGlobalScopes()])
            ->orderBy('libelle')
            ->get();

        $session = $sessionId
            ? SessionExamenBlanc::withoutGlobalScopes()
                ->where('etablissement_id', $etabId)
                ->where('id', $sessionId)
                ->first()
            : SessionExamenBlanc::withoutGlobalScopes()
                ->where('etablissement_id', $etabId)
                ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
                ->latest('id')
                ->first();

        $classeIds = $classes->pluck('id')->all();

        // Préchargement en lot (2 requêtes au lieu de 2*N requêtes par classe)
        $inscriptionsParClasse = ! empty($classeIds)
            ? Inscription::withoutGlobalScopes()
                ->where('etablissement_id', $etabId)
                ->whereIn('classe_id', $classeIds)
                ->where('statut', StatutInscription::ACTIVE->value)
                ->whereNull('deleted_at')
                ->with(['eleve' => fn ($q) => $q->withoutGlobalScopes()->select('id', 'nom', 'prenoms', 'sexe')])
                ->get()
                ->groupBy('classe_id')
            : collect();

        $bulletinsParClasse = ! empty($classeIds)
            ? Bulletin::withoutGlobalScopes()
                ->where('etablissement_id', $etabId)
                ->whereIn('classe_id', $classeIds)
                ->whereNotNull('snapshot')
                ->whereNull('deleted_at')
                ->orderByDesc('periode_id')
                ->get()
                ->groupBy('classe_id')
            : collect();

        $bepc = $this->initExamBucket('BEPC (Classes de 3ème)');
        $bac = $this->initExamBucket('BAC (Classes de Terminale)');
        $classesStats = [];
        $totalEleves = 0;
        $totalGarcons = 0;
        $totalFilles = 0;

        foreach ($classes as $classe) {
            $inscriptions = $inscriptionsParClasse->get($classe->id, collect());

            $sexeOf = static function ($eleve): string {
                $s = $eleve?->sexe;
                return strtoupper($s instanceof \BackedEnum ? (string) $s->value : (string) $s);
            };

            $effectif = $inscriptions->count();
            $garcons = $inscriptions->filter(fn ($i) => $sexeOf($i->eleve) === 'M')->count();
            $filles = $inscriptions->filter(fn ($i) => $sexeOf($i->eleve) === 'F')->count();

            $totalEleves += $effectif;
            $totalGarcons += $garcons;
            $totalFilles += $filles;

            // Source de moyennes : session d'examen blanc si disponible et notée, sinon derniers bulletins générés
            $elevesMoyennes = [];
            $source = 'bulletins';

            if ($session) {
                $resBlanc = $this->examenBlancService->calculerResultatsClasse($classe, $session);
                $resultats = $resBlanc['resultats'] ?? [];
                $avecMoyenne = array_filter($resultats, fn ($r) => isset($r['moyenne']) && $r['moyenne'] !== null);
                if (count($avecMoyenne) > 0) {
                    $source = 'examen_blanc';
                    $sexeByEleve = $inscriptions->mapWithKeys(fn ($i) => [$i->eleve_id => $sexeOf($i->eleve)]);
                    foreach ($avecMoyenne as $r) {
                        $elevesMoyennes[] = [
                            'moyenne' => (float) $r['moyenne'],
                            'sexe' => $sexeByEleve[$r['eleve_id']] ?? 'M',
                        ];
                    }
                }
            }

            if (count($elevesMoyennes) === 0) {
                $bulletins = $bulletinsParClasse->get($classe->id, collect())->unique('eleve_id');

                $sexeByEleve = $inscriptions->mapWithKeys(fn ($i) => [$i->eleve_id => $sexeOf($i->eleve)]);
                foreach ($bulletins as $b) {
                    $snap = is_array($b->snapshot) ? $b->snapshot : [];
                    $moy = $snap['moyenne_generale'] ?? ($snap['synthese']['moyenne_generale'] ?? ($snap['moyenne'] ?? null));
                    if ($moy !== null && is_numeric($moy)) {
                        $elevesMoyennes[] = [
                            'moyenne' => (float) $moy,
                            'sexe' => $sexeByEleve[$b->eleve_id] ?? 'M',
                        ];
                    }
                }
            }

            $evalues = count($elevesMoyennes);
            $admis = count(array_filter($elevesMoyennes, fn ($e) => $e['moyenne'] >= 10.0));
            $admisG = count(array_filter($elevesMoyennes, fn ($e) => $e['sexe'] === 'M' && $e['moyenne'] >= 10.0));
            $evaluesG = count(array_filter($elevesMoyennes, fn ($e) => $e['sexe'] === 'M'));
            $admisF = count(array_filter($elevesMoyennes, fn ($e) => $e['sexe'] === 'F' && $e['moyenne'] >= 10.0));
            $evaluesF = count(array_filter($elevesMoyennes, fn ($e) => $e['sexe'] === 'F'));
            $moyenneClasse = $evalues > 0
                ? round(array_sum(array_column($elevesMoyennes, 'moyenne')) / $evalues, 2)
                : null;
            $tauxReussite = $evalues > 0 ? round(($admis / $evalues) * 100, 1) : null;

            $examTag = $this->detectExamTag($classe->libelle, $classe->niveau?->libelle);

            $row = [
                'classe_id' => $classe->id,
                'classe_libelle' => $classe->libelle,
                'niveau_libelle' => $classe->niveau?->libelle ?? '',
                'examen' => $examTag,
                'effectif' => $effectif,
                'garcons' => $garcons,
                'filles' => $filles,
                'evalues' => $evalues,
                'admis' => $admis,
                'taux_reussite' => $tauxReussite,
                'moyenne_classe' => $moyenneClasse,
                'source' => $source,
            ];
            $classesStats[] = $row;

            if ($examTag === 'BEPC') {
                $this->accumulateBucket($bepc, $classe->libelle, $effectif, $garcons, $filles, $elevesMoyennes, $evaluesG, $admisG, $evaluesF, $admisF);
            } elseif ($examTag === 'BAC') {
                $this->accumulateBucket($bac, $classe->libelle, $effectif, $garcons, $filles, $elevesMoyennes, $evaluesG, $admisG, $evaluesF, $admisF);
            }
        }

        $this->finalizeBucket($bepc);
        $this->finalizeBucket($bac);

        return [
            'annee_scolaire' => $annee?->libelle ?? 'Année en cours',
            'session_examen_blanc' => $session ? [
                'id' => $session->id,
                'nom' => $session->nom,
                'date_debut' => $session->date_debut?->format('Y-m-d'),
                'date_fin' => $session->date_fin?->format('Y-m-d'),
            ] : null,
            'synthese_etablissement' => [
                'nb_classes' => $classes->count(),
                'total_eleves' => $totalEleves,
                'total_garcons' => $totalGarcons,
                'total_filles' => $totalFilles,
                'ratio_filles_pct' => $totalEleves > 0 ? round(($totalFilles / $totalEleves) * 100, 1) : 0,
            ],
            'bepc' => $bepc,
            'bac' => $bac,
            'classes' => $classesStats,
        ];
    }

    private function detectExamTag(string $classeLibelle, ?string $niveauLibelle): ?string
    {
        $txt = mb_strtolower($classeLibelle . ' ' . ($niveauLibelle ?? ''));
        if (str_contains($txt, '3ème') || str_contains($txt, '3eme') || preg_match('/\b3e\b/u', $txt)) {
            return 'BEPC';
        }
        if (str_contains($txt, 'terminale') || str_contains($txt, 'tle')) {
            return 'BAC';
        }
        return null;
    }

    /** @return array<string, mixed> */
    private function initExamBucket(string $titre): array
    {
        return [
            'titre' => $titre,
            'classes' => [],
            'effectif' => 0,
            'garcons' => 0,
            'filles' => 0,
            'evalues' => 0,
            'admis' => 0,
            'evalues_garcons' => 0,
            'admis_garcons' => 0,
            'evalues_filles' => 0,
            'admis_filles' => 0,
            'taux_reussite' => null,
            'taux_garcons' => null,
            'taux_filles' => null,
            'moyenne_generale' => null,
            'mentions' => [
                'tres_bien' => 0,
                'bien' => 0,
                'assez_bien' => 0,
                'passable' => 0,
                'insuffisant' => 0,
            ],
            '_somme_moyennes' => 0.0,
        ];
    }

    /**
     * @param  array<string, mixed>  $bucket
     * @param  list<array{moyenne: float, sexe: string}>  $elevesMoyennes
     */
    private function accumulateBucket(
        array &$bucket,
        string $classeLibelle,
        int $effectif,
        int $garcons,
        int $filles,
        array $elevesMoyennes,
        int $evaluesG,
        int $admisG,
        int $evaluesF,
        int $admisF
    ): void {
        $bucket['classes'][] = $classeLibelle;
        $bucket['effectif'] += $effectif;
        $bucket['garcons'] += $garcons;
        $bucket['filles'] += $filles;
        $bucket['evalues'] += count($elevesMoyennes);
        $bucket['evalues_garcons'] += $evaluesG;
        $bucket['admis_garcons'] += $admisG;
        $bucket['evalues_filles'] += $evaluesF;
        $bucket['admis_filles'] += $admisF;

        foreach ($elevesMoyennes as $item) {
            $m = $item['moyenne'];
            $bucket['_somme_moyennes'] += $m;
            if ($m >= 10.0) {
                $bucket['admis']++;
            }
            if ($m >= 16.0) {
                $bucket['mentions']['tres_bien']++;
            } elseif ($m >= 14.0) {
                $bucket['mentions']['bien']++;
            } elseif ($m >= 12.0) {
                $bucket['mentions']['assez_bien']++;
            } elseif ($m >= 10.0) {
                $bucket['mentions']['passable']++;
            } else {
                $bucket['mentions']['insuffisant']++;
            }
        }
    }

    /** @param  array<string, mixed>  $bucket */
    private function finalizeBucket(array &$bucket): void
    {
        if ($bucket['evalues'] > 0) {
            $bucket['taux_reussite'] = round(($bucket['admis'] / $bucket['evalues']) * 100, 1);
            $bucket['moyenne_generale'] = round($bucket['_somme_moyennes'] / $bucket['evalues'], 2);
        }
        if ($bucket['evalues_garcons'] > 0) {
            $bucket['taux_garcons'] = round(($bucket['admis_garcons'] / $bucket['evalues_garcons']) * 100, 1);
        }
        if ($bucket['evalues_filles'] > 0) {
            $bucket['taux_filles'] = round(($bucket['admis_filles'] / $bucket['evalues_filles']) * 100, 1);
        }
        unset($bucket['_somme_moyennes']);
    }
}
