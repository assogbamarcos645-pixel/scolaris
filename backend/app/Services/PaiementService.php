<?php

namespace App\Services;

use App\Enums\StatutInscription;
use App\Enums\StatutPaiement;
use App\Models\Echeance;
use App\Models\Eleve;
use App\Models\Frais;
use App\Models\Inscription;
use App\Models\Paiement;
use App\Models\Remise;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaiementService
{
    public function __construct(
        protected NumeroRecuGenerator $numeroRecuGenerator
    ) {}

    /**
     * Enregistre un paiement de frais scolaire pour un élève dans une transaction.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function enregistrer(array $data, User $user): Paiement
    {
        return DB::transaction(function () use ($data, $user): Paiement {
            $eleveId = (int) $data['eleve_id'];
            $fraisId = (int) $data['frais_id'];
            $montantPaiement = (int) $data['montant'];

            if ($montantPaiement <= 0) {
                throw ValidationException::withMessages([
                    'montant' => ['Le montant du paiement doit être supérieur à zéro.'],
                ]);
            }

            /** @var Eleve $eleve */
            $eleve = Eleve::findOrFail($eleveId);

            /** @var Frais $frais */
            $frais = Frais::with('anneeScolaire')->findOrFail($fraisId);
            $anneeScolaire = $frais->anneeScolaire;

            if (! $anneeScolaire) {
                throw ValidationException::withMessages([
                    'frais_id' => ["Le frais n'est rattaché à aucune année scolaire valide."],
                ]);
            }

            // 1. Vérification que l'élève est inscrit activement pour cette année scolaire
            $inscription = Inscription::where('eleve_id', $eleve->id)
                ->where('annee_scolaire_id', $anneeScolaire->id)
                ->where('statut', StatutInscription::ACTIVE)
                ->with('classe')
                ->first();

            if (! $inscription) {
                throw ValidationException::withMessages([
                    'eleve_id' => ["L'élève n'a pas d'inscription active pour l'année scolaire de ce frais."],
                ]);
            }

            // 2. Vérification que le frais s'applique à son niveau
            $niveauEleveId = $inscription->classe?->niveau_id;
            if ($frais->niveau_id !== null && $frais->niveau_id !== $niveauEleveId) {
                throw ValidationException::withMessages([
                    'frais_id' => ["Ce frais ne s'applique pas au niveau de l'élève ({$inscription->classe?->libelle})."],
                ]);
            }

            // 3. Vérification de l'échéance si fournie
            if (! empty($data['echeance_id'])) {
                $echeanceExiste = Echeance::where('frais_id', $frais->id)
                    ->where('id', (int) $data['echeance_id'])
                    ->exists();

                if (! $echeanceExiste) {
                    throw ValidationException::withMessages([
                        'echeance_id' => ["L'échéance sélectionnée n'appartient pas à ce frais."],
                    ]);
                }
            }

            // 4. Vérification que le montant ne dépasse pas le solde restant dû
            $soldeRestant = $this->calculerSoldeRestant($eleve, $frais);

            if ($montantPaiement > $soldeRestant) {
                throw ValidationException::withMessages([
                    'montant' => [
                        "Le montant du paiement (" . number_format($montantPaiement, 0, ',', ' ') . " FCFA) dépasse le solde restant dû (" . number_format($soldeRestant, 0, ',', ' ') . " FCFA) sur ce frais.",
                    ],
                ]);
            }

            // 5. Génération atomique du numéro de reçu
            $numeroRecu = $this->numeroRecuGenerator->generer((int) $eleve->etablissement_id, $anneeScolaire);

            // 6. Création du paiement
            $paiement = Paiement::create([
                'etablissement_id' => $eleve->etablissement_id,
                'annee_scolaire_id' => $anneeScolaire->id,
                'eleve_id' => $eleve->id,
                'frais_id' => $frais->id,
                'echeance_id' => $data['echeance_id'] ?? null,
                'montant' => $montantPaiement,
                'mode' => $data['mode'],
                'reference' => $data['reference'] ?? null,
                'date_paiement' => $data['date_paiement'] ?? now()->toDateString(),
                'numero_recu' => $numeroRecu,
                'statut' => StatutPaiement::VALIDE,
                'recu_par_user_id' => $user->id,
            ]);

            return $paiement->load(['eleve', 'frais', 'echeance', 'recuPar', 'anneeScolaire']);
        });
    }

    /**
     * Annule un paiement existant avec un motif obligatoire.
     * Le paiement n'est jamais supprimé, il passe simplement à « annule ».
     *
     * @throws ValidationException
     */
    public function annuler(Paiement $paiement, User $user, string $motif): Paiement
    {
        $motifNettoye = trim($motif);

        if ($motifNettoye === '') {
            throw ValidationException::withMessages([
                'motif' => ["Le motif d'annulation est obligatoire."],
            ]);
        }

        if ($paiement->statut === StatutPaiement::ANNULE) {
            throw ValidationException::withMessages([
                'statut' => ['Ce paiement est déjà annulé.'],
            ]);
        }

        $paiement->update([
            'statut' => StatutPaiement::ANNULE,
            'annule_par_user_id' => $user->id,
            'motif_annulation' => $motifNettoye,
            'annule_le' => now(),
        ]);

        return $paiement->fresh(['eleve', 'frais', 'echeance', 'recuPar', 'annulePar', 'anneeScolaire']);
    }

    /**
     * Calcule le solde restant dû d'un élève pour un frais donné (frais - remises - paiements valides).
     */
    public function calculerSoldeRestant(Eleve $eleve, Frais $frais): int
    {
        $montantFrais = (int) $frais->montant;

        $totalRemises = (int) Remise::where('eleve_id', $eleve->id)
            ->where('frais_id', $frais->id)
            ->where('annee_scolaire_id', $frais->annee_scolaire_id)
            ->sum('montant');

        $totalPaiementsValides = (int) Paiement::where('eleve_id', $eleve->id)
            ->where('frais_id', $frais->id)
            ->where('annee_scolaire_id', $frais->annee_scolaire_id)
            ->where('statut', StatutPaiement::VALIDE)
            ->sum('montant');

        return max($montantFrais - $totalRemises - $totalPaiementsValides, 0);
    }

    /**
     * Génère le reçu au format PDF.
     */
    public function genererPdfRecu(Paiement $paiement): Response
    {
        $paiement->loadMissing([
            'eleve.inscriptions.classe',
            'frais',
            'echeance',
            'recuPar',
            'annulePar',
            'anneeScolaire',
            'etablissement',
        ]);

        $inscription = $paiement->eleve->inscriptions
            ->where('annee_scolaire_id', $paiement->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE)
            ->first();

        $classe = $inscription?->classe;
        $soldeRestant = $this->calculerSoldeRestant($paiement->eleve, $paiement->frais);
        $montantEnLettres = NombreEnLettres::convertir((int) $paiement->montant);

        $pdf = Pdf::loadView('pdf.recu', [
            'paiement' => $paiement,
            'classe' => $classe,
            'soldeRestant' => $soldeRestant,
            'montantEnLettres' => $montantEnLettres,
        ])->setPaper('a5', 'landscape');

        $nomFichier = 'recu_' . str_replace('-', '_', $paiement->numero_recu) . '.pdf';

        return new Response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nomFichier . '"',
        ]);
    }
}
