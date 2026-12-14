<?php

namespace App\Services;

use App\Enums\StatutDocument;
use App\Enums\StatutInscription;
use App\Enums\TypeDocument;
use App\Models\AnneeScolaire;
use App\Models\Document;
use App\Models\Eleve;
use App\Models\Inscription;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DocumentService
{
    public function __construct(
        protected NumeroDocumentGenerator $numeroDocumentGenerator,
        protected QrCodeService $qrCodeService
    ) {}

    /**
     * Émet un nouveau document administratif officiel pour un élève et une année scolaire.
     *
     * @throws ValidationException
     */
    public function emettre(Eleve $eleve, AnneeScolaire $anneeScolaire, TypeDocument $type, User $user): Document
    {
        return DB::transaction(function () use ($eleve, $anneeScolaire, $type, $user): Document {
            // 1. Exige une inscription active pour l'élève sur cette année scolaire
            $inscription = Inscription::withoutGlobalScopes()
                ->where('eleve_id', $eleve->id)
                ->where('annee_scolaire_id', $anneeScolaire->id)
                ->where('statut', StatutInscription::ACTIVE->value)
                ->first();

            if (! $inscription) {
                throw ValidationException::withMessages([
                    'eleve_id' => ["L'élève n'a pas d'inscription active pour l'année scolaire sélectionnée."],
                ]);
            }

            // 2. Vérifie qu'il n'existe pas déjà un document valide de ce type pour cet élève
            $existant = Document::withoutGlobalScopes()
                ->where('eleve_id', $eleve->id)
                ->where('annee_scolaire_id', $anneeScolaire->id)
                ->where('type', $type->value)
                ->where('statut', StatutDocument::VALIDE->value)
                ->first();

            if ($existant) {
                throw ValidationException::withMessages([
                    'type' => [
                        "Un document valide de type {$type->libelle()} a déjà été émis pour cet élève pour cette année scolaire (N° {$existant->numero}). Veuillez révoquer le document existant avant d'en émettre un nouveau.",
                    ],
                ]);
            }

            // 3. Génération atomique du numéro de document
            $numero = $this->numeroDocumentGenerator->generer((int) $eleve->etablissement_id, $anneeScolaire, $type);

            // 4. Génération d'un token aléatoire unique de 64 caractères
            $token = Str::random(64);

            // 5. Création du document
            $document = Document::create([
                'etablissement_id' => $eleve->etablissement_id,
                'eleve_id' => $eleve->id,
                'annee_scolaire_id' => $anneeScolaire->id,
                'type' => $type,
                'numero' => $numero,
                'token_verification' => $token,
                'statut' => StatutDocument::VALIDE,
                'emis_par' => $user->id,
                'emis_le' => now(),
            ]);

            return $document->load(['eleve', 'anneeScolaire', 'etablissement', 'emisPar']);
        });
    }

    /**
     * Révoque un document existant.
     */
    public function revoquer(Document $document, ?User $user = null): Document
    {
        $document->update([
            'statut' => StatutDocument::REVOQUE,
            'revoque_le' => now(),
        ]);

        return $document->fresh(['eleve', 'anneeScolaire', 'etablissement', 'emisPar']);
    }

    /**
     * Vérification publique d'un document par son jeton unique.
     * Expose STRICTEMENT les informations minimales non sensibles.
     * Jamais adresse, parents, notes, ni matricule complet.
     *
     * @return array<string, mixed>
     */
    public function verifier(string $token): array
    {
        /** @var Document|null $document */
        $document = Document::withoutGlobalScopes()
            ->where('token_verification', $token)
            ->with(['eleve.inscriptions.classe', 'anneeScolaire', 'etablissement'])
            ->first();

        if (! $document) {
            abort(404, 'Document non trouvé ou jeton de vérification invalide.');
        }

        $inscription = $document->eleve->inscriptions
            ->where('annee_scolaire_id', $document->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->first();

        return [
            'numero' => $document->numero,
            'type' => $document->type->libelle(),
            'statut' => $document->statut->value,
            'date_emission' => $document->emis_le->format('Y-m-d'),
            'eleve' => [
                'nom' => $document->eleve->nom,
                'prenoms' => $document->eleve->prenoms,
            ],
            'classe' => $inscription?->classe?->libelle ?? '—',
            'annee_scolaire' => $document->anneeScolaire->libelle,
            'etablissement' => [
                'nom' => $document->etablissement->nom,
                'code' => $document->etablissement->code,
            ],
        ];
    }

    /**
     * Génère le document officiel en PDF avec Dompdf.
     */
    public function genererPdf(Document $document): Response
    {
        $document->loadMissing([
            'eleve.inscriptions.classe.niveau',
            'anneeScolaire',
            'etablissement',
            'emisPar',
        ]);

        $inscription = $document->eleve->inscriptions
            ->where('annee_scolaire_id', $document->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->first();

        $classe = $inscription?->classe;
        $qrCodeDataUri = $this->qrCodeService->genererDataUriPourToken($document->token_verification);

        // Préparation photo élève en base64 si existante (priorité base de données persistante)
        $photoDataUri = $document->eleve->photoDataUri();
        if (! $photoDataUri) {
            $disk = config('filesystems.default', 'public');
            if ($document->eleve->photo_path && Storage::disk($disk)->exists($document->eleve->photo_path)) {
                $content = Storage::disk($disk)->get($document->eleve->photo_path);
                $mime = str_ends_with($document->eleve->photo_path, '.png') ? 'image/png' : 'image/jpeg';
                $photoDataUri = 'data:' . $mime . ';base64,' . base64_encode($content);
            }
        }

        $donnees = [
            'document' => $document,
            'eleve' => $document->eleve,
            'classe' => $classe,
            'anneeScolaire' => $document->anneeScolaire,
            'etablissement' => $document->etablissement,
            'qrCode' => $qrCodeDataUri,
            'photo' => $photoDataUri,
        ];

        if ($document->type === TypeDocument::CARTE_SCOLAIRE) {
            // Format carte plastique ISO/IEC 7810 ID-1 : 85.6mm x 54mm (242.64pt x 153.07pt)
            $pdf = Pdf::loadView('pdf.carte_scolaire', $donnees)
                ->setPaper([0, 0, 242.64, 153.07], 'landscape');
        } elseif ($document->type === TypeDocument::ATTESTATION_INSCRIPTION) {
            $pdf = Pdf::loadView('pdf.attestation_inscription', $donnees)
                ->setPaper('a4', 'portrait');
        } else {
            $pdf = Pdf::loadView('pdf.certificat_scolarite', $donnees)
                ->setPaper('a4', 'portrait');
        }

        $nomFichier = strtolower($document->numero) . '.pdf';

        return new Response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nomFichier . '"',
        ]);
    }
}
