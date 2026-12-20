<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\BackupExportController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BackupEtablissementsCommand extends Command
{
    protected $signature = 'scolaris:backup';

    protected $description = 'Génère une sauvegarde JSON automatique de chaque établissement actif.';

    public function handle(): int
    {
        $etabs = DB::table('etablissements')->where('est_actif', true)->pluck('id');
        $count = 0;

        foreach ($etabs as $etabId) {
            $snapshot = BackupExportController::construireSnapshotEtablissement((int) $etabId);
            $filename = sprintf('backup-%s.json', now()->format('Y-m-d'));
            Storage::disk('local')->put(
                "backups/etab-{$etabId}/{$filename}",
                json_encode($snapshot, JSON_UNESCAPED_UNICODE) ?: '{}'
            );
            $count++;
        }

        $this->info("{$count} établissement(s) sauvegardé(s) avec succès.");

        return self::SUCCESS;
    }
}
