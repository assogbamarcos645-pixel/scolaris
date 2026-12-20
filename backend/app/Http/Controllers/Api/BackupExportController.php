<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BackupExportController extends Controller
{
    /**
     * Construit l'instantané complet (JSON structuré) d'un établissement.
     *
     * @return array<string, mixed>
     */
    public static function construireSnapshotEtablissement(int $etabId): array
    {
        $etab = DB::table('etablissements')->where('id', $etabId)->first();

        return [
            'version' => '1.0',
            'genere_le' => now()->toIso8601String(),
            'etablissement' => $etab,
            'annees_scolaires' => DB::table('annees_scolaires')->where('etablissement_id', $etabId)->get(),
            'niveaux' => DB::table('niveaux')->where('etablissement_id', $etabId)->get(),
            'classes' => DB::table('classes')->where('etablissement_id', $etabId)->get(),
            'matieres' => DB::table('matieres')->where('etablissement_id', $etabId)->get(),
            'eleves' => DB::table('eleves')->where('etablissement_id', $etabId)->get(),
            'parents' => DB::table('parents')->where('etablissement_id', $etabId)->get(),
            'enseignants' => DB::table('enseignants')->where('etablissement_id', $etabId)->get(),
            'inscriptions' => DB::table('inscriptions')->where('etablissement_id', $etabId)->get(),
            'paiements' => DB::table('paiements')->where('etablissement_id', $etabId)->get(),
            'absences' => DB::table('absences')->where('etablissement_id', $etabId)->get(),
            'faits_eleves' => DB::table('faits_eleves')->where('etablissement_id', $etabId)->get(),
        ];
    }

    /**
     * GET /api/exports/complet
     * Télécharge l'export complet des données de l'établissement (JSON structuré).
     */
    public function exportComplet(Request $request): Response
    {
        $user = $request->user();
        $etabId = $user->hasRole(\App\Enums\Role::ADMIN)
            ? (int) ($request->query('etablissement_id') ?: $user->etablissement_id)
            : (int) $user->etablissement_id;

        $snapshot = self::construireSnapshotEtablissement($etabId);
        $json = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        AuditService::enregistrer(
            action: 'export.complet',
            entiteType: 'sauvegarde',
            entiteId: $etabId,
            resume: 'Export complet des données de l\'établissement téléchargé',
            user: $user,
            etablissementId: $etabId
        );

        $filename = sprintf('scolaris-export-etab-%d-%s.json', $etabId, now()->format('Y-m-d'));

        return response($json ?: '{}', 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * GET /api/exports/historique
     * Liste les sauvegardes stockées sur disque pour l'établissement.
     */
    public function historique(Request $request): JsonResponse
    {
        $etabId = (int) $request->user()->etablissement_id;
        $dir = "backups/etab-{$etabId}";
        $files = Storage::disk('local')->exists($dir)
            ? collect(Storage::disk('local')->files($dir))
                ->sortDesc()
                ->take(20)
                ->map(fn (string $f) => [
                    'nom' => basename($f),
                    'taille_octets' => Storage::disk('local')->size($f),
                    'modifie_le' => date('Y-m-d H:i', Storage::disk('local')->lastModified($f)),
                ])
                ->values()
            : collect();

        return response()->json(['data' => $files]);
    }

    /**
     * POST /api/exports/sauvegarde-maintenant
     * Déclenche une sauvegarde immédiate sur le stockage sécurisé.
     */
    public function sauvegarderMaintenant(Request $request): JsonResponse
    {
        $user = $request->user();
        $etabId = (int) $user->etablissement_id;

        $snapshot = self::construireSnapshotEtablissement($etabId);
        $filename = sprintf('backup-%s.json', now()->format('Y-m-d_His'));
        $path = "backups/etab-{$etabId}/{$filename}";

        Storage::disk('local')->put(
            $path,
            json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}'
        );

        AuditService::enregistrer(
            action: 'sauvegarde.manuelle',
            entiteType: 'sauvegarde',
            entiteId: $etabId,
            resume: "Sauvegarde instantanée créée ({$filename})",
            user: $user,
            etablissementId: $etabId
        );

        return response()->json([
            'message' => 'Sauvegarde complète générée et archivée avec succès.',
            'fichier' => $filename,
            'taille_octets' => Storage::disk('local')->size($path),
        ], 201);
    }
}
