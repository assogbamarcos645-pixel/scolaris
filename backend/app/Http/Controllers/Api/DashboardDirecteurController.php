<?php

namespace App\Http\Controllers\Api;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Periode;
use App\Services\DashboardService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardDirecteurController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    /**
     * GET /api/dashboard/directeur
     * Synthèse globale du tableau de bord directeur.
     */
    public function index(Request $request): JsonResponse
    {
        $this->verifierAutorisation($request);

        $etablissementId = $this->resoudreEtablissementId($request);
        $annee = $this->resoudreAnnee($request, $etablissementId);
        $periode = $this->resoudrePeriode($request, $etablissementId, $annee);
        $forceRefresh = $request->boolean('rafraichir');

        $data = $this->dashboardService->synthese($etablissementId, $annee, $periode, $forceRefresh);

        return response()->json([
            'message' => 'Tableau de bord directeur récupéré avec succès.',
            'data' => $data,
            'meta' => [
                'genere_le' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * GET /api/dashboard/directeur/effectifs
     * KPIs des effectifs scolaires.
     */
    public function effectifs(Request $request): JsonResponse
    {
        $this->verifierAutorisation($request);

        $etablissementId = $this->resoudreEtablissementId($request);
        $annee = $this->resoudreAnnee($request, $etablissementId);
        $forceRefresh = $request->boolean('rafraichir');

        $data = $this->dashboardService->effectifs($etablissementId, $annee, $forceRefresh);

        return response()->json([
            'data' => $data,
            'meta' => [
                'genere_le' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * GET /api/dashboard/directeur/academique
     * KPIs académiques (moyennes et taux de réussite).
     */
    public function academique(Request $request): JsonResponse
    {
        $this->verifierAutorisation($request);

        $etablissementId = $this->resoudreEtablissementId($request);
        $annee = $this->resoudreAnnee($request, $etablissementId);
        $periode = $this->resoudrePeriode($request, $etablissementId, $annee);
        $forceRefresh = $request->boolean('rafraichir');

        $data = $this->dashboardService->academique($etablissementId, $annee, $periode, $forceRefresh);

        return response()->json([
            'data' => $data,
            'meta' => [
                'genere_le' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * GET /api/dashboard/directeur/assiduite
     * KPIs d'assiduité et absentéisme.
     */
    public function assiduite(Request $request): JsonResponse
    {
        $this->verifierAutorisation($request);

        $etablissementId = $this->resoudreEtablissementId($request);
        $annee = $this->resoudreAnnee($request, $etablissementId);
        $periode = $this->resoudrePeriode($request, $etablissementId, $annee);
        $forceRefresh = $request->boolean('rafraichir');

        $data = $this->dashboardService->assiduite($etablissementId, $annee, $periode, $forceRefresh);

        return response()->json([
            'data' => $data,
            'meta' => [
                'genere_le' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * GET /api/dashboard/directeur/finances
     * KPIs financiers et recouvrement.
     */
    public function finances(Request $request): JsonResponse
    {
        $this->verifierAutorisation($request);

        $etablissementId = $this->resoudreEtablissementId($request);
        $annee = $this->resoudreAnnee($request, $etablissementId);
        $forceRefresh = $request->boolean('rafraichir');

        $data = $this->dashboardService->finances($etablissementId, $annee, $forceRefresh);

        return response()->json([
            'data' => $data,
            'meta' => [
                'genere_le' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * GET /api/dashboard/directeur/bulletins
     * Suivi de la publication des bulletins scolaires.
     */
    public function bulletins(Request $request): JsonResponse
    {
        $this->verifierAutorisation($request);

        $etablissementId = $this->resoudreEtablissementId($request);
        $annee = $this->resoudreAnnee($request, $etablissementId);
        $periode = $this->resoudrePeriode($request, $etablissementId, $annee);
        $forceRefresh = $request->boolean('rafraichir');

        $data = $this->dashboardService->bulletins($etablissementId, $annee, $periode, $forceRefresh);

        return response()->json([
            'data' => $data,
            'meta' => [
                'genere_le' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * GET /api/dashboard/directeur/export/pdf
     * Rapport de synthèse A4 en PDF.
     */
    public function exportPdf(Request $request): Response
    {
        $this->verifierAutorisation($request);

        $etablissementId = $this->resoudreEtablissementId($request);
        $annee = $this->resoudreAnnee($request, $etablissementId);
        $periode = $this->resoudrePeriode($request, $etablissementId, $annee);
        $forceRefresh = $request->boolean('rafraichir');

        $synthese = $this->dashboardService->synthese($etablissementId, $annee, $periode, $forceRefresh);
        $etablissement = \App\Models\Etablissement::find($etablissementId);

        $pdf = Pdf::loadView('pdf.dashboard-synthese', [
            'synthese' => $synthese,
            'etablissement' => $etablissement,
            'annee' => $annee,
            'periode' => $periode,
            'dateGeneration' => now()->translatedFormat('d F Y à H:i'),
        ])->setPaper('a4', 'portrait');

        $nomFichier = 'scolaris-synthese-' . now()->format('Y-m-d') . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$nomFichier}\"",
        ]);
    }

    /**
     * GET /api/dashboard/directeur/export/csv?section=effectifs|academique|assiduite|finances
     * Export CSV de la section demandée (UTF-8 avec BOM, séparateur point-virgule).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $this->verifierAutorisation($request);

        $request->validate([
            'section' => 'required|in:effectifs,academique,assiduite,finances',
        ]);

        $section = $request->input('section');
        $etablissementId = $this->resoudreEtablissementId($request);
        $annee = $this->resoudreAnnee($request, $etablissementId);
        $periode = $this->resoudrePeriode($request, $etablissementId, $annee);
        $forceRefresh = $request->boolean('rafraichir');

        $nomFichier = "scolaris-dashboard-{$section}-" . now()->format('Y-m-d') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$nomFichier}\"",
        ];

        return response()->stream(function () use ($section, $etablissementId, $annee, $periode, $forceRefresh) {
            $handle = fopen('php://output', 'w');

            // BOM UTF-8 pour Excel
            fputs($handle, "\xEF\xBB\xBF");

            match ($section) {
                'effectifs' => $this->streamCsvEffectifs($handle, $etablissementId, $annee, $forceRefresh),
                'academique' => $this->streamCsvAcademique($handle, $etablissementId, $annee, $periode, $forceRefresh),
                'assiduite' => $this->streamCsvAssiduite($handle, $etablissementId, $annee, $periode, $forceRefresh),
                'finances' => $this->streamCsvFinances($handle, $etablissementId, $annee, $forceRefresh),
            };

            fclose($handle);
        }, 200, $headers);
    }

    protected function streamCsvEffectifs($handle, int $etablissementId, ?AnneeScolaire $annee, bool $forceRefresh): void
    {
        $data = $this->dashboardService->effectifs($etablissementId, $annee, $forceRefresh);

        fputcsv($handle, $this->sanitiserLigneCsv(['INDICATEUR', 'VALEUR']), ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['Total élèves inscrits actifs', $data['total_actifs'] ?? 0]), ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['Garçons', $data['par_sexe']['masculin'] ?? 0]), ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['Filles', $data['par_sexe']['feminin'] ?? 0]), ';');
        if (isset($data['evolution_annee_precedente']['taux_evolution'])) {
            fputcsv($handle, $this->sanitiserLigneCsv(['Évolution vs année précédente (%)', $data['evolution_annee_precedente']['taux_evolution']]), ';');
        }

        fputcsv($handle, [], ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['NIVEAU', 'EFFECTIF', 'POURCENTAGE (%)']), ';');
        foreach ($data['par_niveau'] ?? [] as $item) {
            fputcsv($handle, $this->sanitiserLigneCsv([$item['libelle'] ?? '', $item['total'] ?? 0, $item['pourcentage'] ?? 0]), ';');
        }

        fputcsv($handle, [], ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['CLASSE', 'EFFECTIF']), ';');
        foreach ($data['par_classe'] ?? [] as $item) {
            fputcsv($handle, $this->sanitiserLigneCsv([
                $item['libelle'] ?? '',
                $item['total'] ?? 0,
            ]), ';');
        }
    }

    protected function streamCsvAcademique($handle, int $etablissementId, ?AnneeScolaire $annee, ?Periode $periode, bool $forceRefresh): void
    {
        $data = $this->dashboardService->academique($etablissementId, $annee, $periode, $forceRefresh);

        fputcsv($handle, $this->sanitiserLigneCsv(['INDICATEUR', 'VALEUR']), ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['Moyenne générale établissement', $data['moyenne_generale_etablissement'] ?? 'N/A']), ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['Taux de réussite global (%)', $data['taux_reussite_global'] ?? 'N/A']), ';');

        fputcsv($handle, [], ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['CLASSE', 'EFFECTIF', 'ÉVALUÉS', 'MOYENNE GÉNÉRALE', 'PLUS FORTE', 'PLUS FAIBLE', 'TAUX RÉUSSITE (%)']), ';');
        foreach ($data['par_classe'] ?? [] as $item) {
            fputcsv($handle, $this->sanitiserLigneCsv([
                $item['libelle'] ?? '',
                $item['effectif'] ?? 0,
                $item['effectif_evalue'] ?? 0,
                $item['moyenne_generale'] ?? '',
                $item['plus_forte_moyenne'] ?? '',
                $item['plus_faible_moyenne'] ?? '',
                $item['taux_reussite'] ?? '',
            ]), ';');
        }

        fputcsv($handle, [], ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['MATIÈRE', 'CODE', 'MOYENNE', 'TOTAL NOTES']), ';');
        foreach ($data['par_matiere'] ?? [] as $item) {
            fputcsv($handle, $this->sanitiserLigneCsv([
                $item['libelle'] ?? '',
                $item['code'] ?? '',
                $item['moyenne'] ?? '',
                $item['total_notes'] ?? 0,
            ]), ';');
        }
    }

    protected function streamCsvAssiduite($handle, int $etablissementId, ?AnneeScolaire $annee, ?Periode $periode, bool $forceRefresh): void
    {
        $data = $this->dashboardService->assiduite($etablissementId, $annee, $periode, $forceRefresh);

        fputcsv($handle, $this->sanitiserLigneCsv(['INDICATEUR', 'VALEUR']), ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['Total absences', $data['total_absences'] ?? 0]), ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['Absences non justifiées', $data['total_absences_non_justifiees'] ?? 0]), ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['Taux absentéisme non justifié (%)', $data['taux_absenteisme'] ?? 0]), ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['Élèves seuil franchi', $data['eleves_seuil_franchi_count'] ?? 0]), ';');

        fputcsv($handle, [], ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['CLASSE', 'TOTAL ABSENCES', 'NON JUSTIFIÉES', 'RETARDS']), ';');
        foreach ($data['cumul_par_classe'] ?? [] as $item) {
            fputcsv($handle, $this->sanitiserLigneCsv([
                $item['libelle'] ?? '',
                $item['total_absences'] ?? 0,
                $item['absences_non_justifiees'] ?? 0,
                $item['retards'] ?? 0,
            ]), ';');
        }

        fputcsv($handle, [], ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['ÉLÈVE', 'MATRICULE', 'CLASSE', 'ABSENCES NON JUSTIFIÉES']), ';');
        foreach ($data['top_10_eleves_absents'] ?? [] as $item) {
            $nomComplet = trim(($item['nom'] ?? '') . ' ' . ($item['prenoms'] ?? ''));
            fputcsv($handle, $this->sanitiserLigneCsv([
                $nomComplet,
                $item['matricule'] ?? '',
                $item['classe'] ?? '',
                $item['cumul_non_justifie'] ?? 0,
            ]), ';');
        }
    }

    protected function streamCsvFinances($handle, int $etablissementId, ?AnneeScolaire $annee, bool $forceRefresh): void
    {
        $data = $this->dashboardService->finances($etablissementId, $annee, $forceRefresh);

        fputcsv($handle, $this->sanitiserLigneCsv(['INDICATEUR', 'MONTANT (FCFA)']), ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['Total attendu', $data['total_attendu'] ?? 0]), ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['Total encaissé', $data['total_encaisse'] ?? 0]), ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['Total impayés (reste à recouvrer)', $data['reste_a_recouvrer'] ?? 0]), ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['Taux de recouvrement (%)', $data['taux_recouvrement'] ?? 0]), ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['Élèves en impayé', $data['eleves_en_impaye_count'] ?? 0]), ';');

        fputcsv($handle, [], ';');
        fputcsv($handle, $this->sanitiserLigneCsv(['CLASSE', 'EFFECTIF', 'ATTENDU (FCFA)', 'ENCAISSÉ (FCFA)', 'RESTE (FCFA)', 'TAUX RECOUVREMENT (%)']), ';');
        foreach ($data['par_classe'] ?? [] as $item) {
            fputcsv($handle, $this->sanitiserLigneCsv([
                $item['libelle'] ?? '',
                $item['effectif'] ?? 0,
                $item['total_attendu'] ?? 0,
                $item['total_encaisse'] ?? 0,
                $item['reste_a_recouvrer'] ?? 0,
                $item['taux_recouvrement'] ?? 0,
            ]), ';');
        }
    }

    /**
     * Neutralise les cellules commençant par =, +, - ou @ pour prévenir l'injection de formules CSV (CSV Injection / Formula Injection).
     *
     * @param array<int, mixed> $ligne
     * @return array<int, mixed>
     */
    protected function sanitiserLigneCsv(array $ligne): array
    {
        return array_map(function ($valeur) {
            if (is_string($valeur) && strlen($valeur) > 0) {
                $premierCaractere = $valeur[0];
                if (in_array($premierCaractere, ['=', '+', '-', '@', "\t", "\r"], true)) {
                    // Préfixer d'une apostrophe pour forcer l'interprétation littérale/texte
                    return "'" . $valeur;
                }
            }

            return $valeur;
        }, $ligne);
    }

    /**
     * Vérifie que l'utilisateur est directeur ou administrateur.
     */
    protected function verifierAutorisation(Request $request): void
    {
        $user = $request->user();

        if (! $user) {
            abort(401, 'Non authentifié.');
        }

        if (! $user->hasPermission(Permission::DASHBOARD_DIRECTEUR)) {
            abort(403, 'Accès réservé à l\'équipe de direction et à l\'administrateur.');
        }
    }

    /**
     * Résout l'identifiant de l'établissement ciblée.
     */
    protected function resoudreEtablissementId(Request $request): int
    {
        $user = $request->user();

        if ($user->etablissement_id) {
            return (int) $user->etablissement_id;
        }

        if ($request->filled('etablissement_id')) {
            return (int) $request->input('etablissement_id');
        }

        abort(422, 'Le paramètre etablissement_id est obligatoire pour un administrateur non rattaché.');
    }

    /**
     * Résout l'année scolaire ciblée.
     */
    protected function resoudreAnnee(Request $request, int $etablissementId): ?AnneeScolaire
    {
        if ($request->filled('annee_scolaire_id')) {
            return AnneeScolaire::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->find((int) $request->input('annee_scolaire_id'));
        }

        return AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etablissementId)
            ->where('est_courante', true)
            ->first();
    }

    /**
     * Résout la période ciblée.
     */
    protected function resoudrePeriode(Request $request, int $etablissementId, ?AnneeScolaire $annee): ?Periode
    {
        if ($request->filled('periode_id')) {
            return Periode::withoutGlobalScopes()
                ->where('etablissement_id', $etablissementId)
                ->find((int) $request->input('periode_id'));
        }

        return $annee?->periodes()->orderBy('numero')->first();
    }
}
