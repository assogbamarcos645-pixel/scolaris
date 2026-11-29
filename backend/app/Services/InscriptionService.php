<?php

namespace App\Services;

use App\Enums\StatutInscription;
use App\Enums\TypeInscription;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Inscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InscriptionService
{
    public function __construct(
        private readonly MatriculeGenerator $matriculeGenerator
    ) {}

    /**
     * Inscrit un élève dans une classe pour une année scolaire donnée (en transaction).
     * Génère le matricule si l'élève n'en possède pas encore.
     *
     * @param  array<string, mixed>  $data
     */
    public function inscrire(
        Eleve $eleve,
        Classe $classe,
        AnneeScolaire $anneeScolaire,
        array $data = []
    ): Inscription {
        return DB::transaction(function () use ($eleve, $classe, $anneeScolaire, $data): Inscription {
            $type = isset($data['type'])
                ? ($data['type'] instanceof TypeInscription ? $data['type'] : TypeInscription::from((string) $data['type']))
                : TypeInscription::NOUVELLE;

            $dejaInscrit = Inscription::withoutGlobalScopes()
                ->where('eleve_id', $eleve->id)
                ->where('annee_scolaire_id', $anneeScolaire->id)
                ->where('statut', StatutInscription::ACTIVE->value)
                ->whereNull('deleted_at')
                ->exists();

            if ($dejaInscrit) {
                throw ValidationException::withMessages([
                    'eleve_id' => ['Cet élève possède déjà une inscription active pour cette année scolaire.'],
                ]);
            }

            if (in_array($type, [TypeInscription::REINSCRIPTION, TypeInscription::REDOUBLEMENT], true)) {
                $aInscriptionAnterieure = Inscription::withoutGlobalScopes()
                    ->where('eleve_id', $eleve->id)
                    ->where('statut', StatutInscription::ACTIVE->value)
                    ->whereNull('deleted_at')
                    ->whereHas('anneeScolaire', function ($query) use ($anneeScolaire): void {
                        $query->withoutGlobalScopes()
                            ->where('id', '!=', $anneeScolaire->id)
                            ->where('date_debut', '<', $anneeScolaire->date_debut);
                    })
                    ->exists();

                if (! $aInscriptionAnterieure) {
                    throw ValidationException::withMessages([
                        'type' => ['Une réinscription ou un redoublement exige que l\'élève ait une inscription active sur une année scolaire antérieure.'],
                    ]);
                }
            }

            if (empty($eleve->matricule)) {
                $this->matriculeGenerator->genererPourEleve($eleve, $anneeScolaire);
            }

            return Inscription::create([
                'etablissement_id' => $eleve->etablissement_id,
                'eleve_id' => $eleve->id,
                'classe_id' => $classe->id,
                'annee_scolaire_id' => $anneeScolaire->id,
                'type' => $type,
                'statut' => StatutInscription::ACTIVE,
                'date_inscription' => $data['date_inscription'] ?? CarbonImmutable::today()->toDateString(),
                'observations' => $data['observations'] ?? null,
            ]);
        });
    }

    /**
     * Réinscrit en masse les élèves d'une classe source (année précédente) vers une classe cible (année cible).
     *
     * @param  list<int>|null  $eleveIds
     * @return array{inscrits: int, ignorees: list<array{eleve_id: int, raison: string}>}
     */
    public function reinscrireEnMasse(
        Classe $classeSource,
        Classe $classeCible,
        ?array $eleveIds,
        TypeInscription $type,
        ?string $dateInscription = null
    ): array {
        return DB::transaction(function () use ($classeSource, $classeCible, $eleveIds, $type, $dateInscription): array {
            $anneeCible = AnneeScolaire::withoutGlobalScopes()->findOrFail($classeCible->annee_scolaire_id);

            $inscriptionsSourceQuery = Inscription::withoutGlobalScopes()
                ->with('eleve')
                ->where('classe_id', $classeSource->id)
                ->where('statut', StatutInscription::ACTIVE->value)
                ->whereNull('deleted_at');

            if (is_array($eleveIds) && $eleveIds !== []) {
                $inscriptionsSourceQuery->whereIn('eleve_id', $eleveIds);
            }

            $inscriptionsSource = $inscriptionsSourceQuery->get();

            $inscrits = 0;
            $ignorees = [];

            foreach ($inscriptionsSource as $inscriptionSource) {
                $eleve = $inscriptionSource->eleve;
                if (! $eleve) {
                    continue;
                }

                $dejaInscritCible = Inscription::withoutGlobalScopes()
                    ->where('eleve_id', $eleve->id)
                    ->where('annee_scolaire_id', $anneeCible->id)
                    ->where('statut', StatutInscription::ACTIVE->value)
                    ->whereNull('deleted_at')
                    ->exists();

                if ($dejaInscritCible) {
                    $ignorees[] = [
                        'eleve_id' => (int) $eleve->id,
                        'raison' => 'Élève déjà inscrit sur l\'année scolaire cible.',
                    ];

                    continue;
                }

                if (empty($eleve->matricule)) {
                    $this->matriculeGenerator->genererPourEleve($eleve, $anneeCible);
                }

                Inscription::create([
                    'etablissement_id' => $classeCible->etablissement_id,
                    'eleve_id' => $eleve->id,
                    'classe_id' => $classeCible->id,
                    'annee_scolaire_id' => $anneeCible->id,
                    'type' => $type,
                    'statut' => StatutInscription::ACTIVE,
                    'date_inscription' => $dateInscription ?? CarbonImmutable::today()->toDateString(),
                    'observations' => null,
                ]);

                $inscrits++;
            }

            return [
                'inscrits' => $inscrits,
                'ignorees' => $ignorees,
            ];
        });
    }

    /**
     * Change la classe d'une inscription dans la même année scolaire et le même établissement.
     */
    public function changerClasse(Inscription $inscription, Classe $nouvelleClasse): Inscription
    {
        return DB::transaction(function () use ($inscription, $nouvelleClasse): Inscription {
            $inscription->update([
                'classe_id' => $nouvelleClasse->id,
            ]);

            return $inscription->fresh(['eleve', 'classe.niveau', 'anneeScolaire']);
        });
    }

    /**
     * Annule une inscription (statut = annulee + soft delete).
     */
    public function annuler(Inscription $inscription): void
    {
        DB::transaction(function () use ($inscription): void {
            $inscription->update([
                'statut' => StatutInscription::ANNULEE,
            ]);

            $inscription->delete();
        });
    }
}
