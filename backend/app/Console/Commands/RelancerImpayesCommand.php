<?php

namespace App\Console\Commands;

use App\Models\AnneeScolaire;
use App\Models\Etablissement;
use App\Services\RelanceService;
use Illuminate\Console\Command;

class RelancerImpayesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'finances:relancer
        {--envoyer : Envoyer réellement les relances (sans cette option, mode dry-run)}
        {--classe= : Filtrer par ID de classe}
        {--niveau= : Filtrer par ID de niveau}
        {--date= : Date de référence pour les impayés (YYYY-MM-DD)}
        {--etablissement= : ID de l\'établissement}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Relance les parents d\'élèves ayant des échéances de paiement en retard';

    public function handle(RelanceService $relanceService): int
    {
        $dryRun = ! $this->option('envoyer');
        $etablissementId = $this->option('etablissement');

        $filtres = array_filter([
            'classe_id' => $this->option('classe'),
            'niveau_id' => $this->option('niveau'),
            'date' => $this->option('date'),
        ]);

        if ($dryRun) {
            $this->warn('Mode DRY-RUN actif : aucune notification ne sera envoyée. Utilisez --envoyer pour exécuter les envois.');
        } else {
            $this->info('Mode ENVOI RÉEL : les notifications seront distribuées aux parents.');
        }

        $etablissements = $etablissementId
            ? Etablissement::where('id', $etablissementId)->get()
            : Etablissement::all();

        if ($etablissements->isEmpty()) {
            $this->error('Aucun établissement trouvé.');
            return self::FAILURE;
        }

        $totalGlobalEnvoyes = 0;
        $totalGlobalIgnores = 0;

        foreach ($etablissements as $etablissement) {
            $this->line("Traitement établissement : {$etablissement->nom} (#{$etablissement->id})");

            $anneeScolaire = AnneeScolaire::withoutGlobalScopes()
                ->where('etablissement_id', $etablissement->id)
                ->where('est_courante', true)
                ->first();

            if (! $anneeScolaire) {
                $this->comment("  Aucune année scolaire active trouvée pour l'établissement #{$etablissement->id}. Ignoré.");
                continue;
            }

            $resultat = $relanceService->envoyerRelancesEnMasse(
                $anneeScolaire,
                $filtres,
                $dryRun,
                $etablissement->id
            );

            $this->line("  Impayés détectés : {$resultat['total_impayes_detectes']}");
            $this->line("  Élèves traités   : {$resultat['total_traites']}");
            $this->line("  Relances " . ($dryRun ? 'simulées' : 'envoyées') . " : {$resultat['total_envoyes']}");
            $this->line("  Ignorés          : {$resultat['total_ignores']}");

            $totalGlobalEnvoyes += $resultat['total_envoyes'];
            $totalGlobalIgnores += $resultat['total_ignores'];
        }

        $this->info("Terminé. Total " . ($dryRun ? 'simulés' : 'envoyés') . ": {$totalGlobalEnvoyes}, ignorés: {$totalGlobalIgnores}.");

        return self::SUCCESS;
    }
}
