<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutInscription;
use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Models\Niveau;
use App\Models\ParentEleve;
use App\Models\PreInscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PreInscriptionController extends Controller
{
    /**
     * GET /api/public/etablissements/{code}
     * Informations publiques d'un établissement pour le formulaire de pré-inscription en ligne.
     */
    public function infoEtablissement(string $code): JsonResponse
    {
        $etab = Etablissement::where('code', $code)->where('actif', true)->firstOrFail();
        $niveaux = Niveau::withoutGlobalScopes()
            ->where('etablissement_id', $etab->id)
            ->orderBy('ordre')
            ->get(['id', 'libelle', 'cycle']);

        return response()->json([
            'data' => [
                'id' => $etab->id,
                'code' => $etab->code,
                'nom' => $etab->nom,
                'adresse' => $etab->adresse,
                'telephone' => $etab->telephone,
                'logo_url' => $etab->logo_url,
                'niveaux' => $niveaux,
            ],
        ]);
    }

    /**
     * POST /api/public/pre-inscriptions/{code}
     * Dépôt public d'une demande de pré-inscription en ligne (avec pièce justificative optionnelle).
     */
    public function soumettre(Request $request, string $code): JsonResponse
    {
        $etab = Etablissement::where('code', $code)->where('actif', true)->firstOrFail();

        $validated = $request->validate([
            'niveau_souhaite_id' => ['nullable', 'integer', 'exists:niveaux,id'],
            'nom_eleve' => ['required', 'string', 'max:100'],
            'prenoms_eleve' => ['required', 'string', 'max:120'],
            'sexe' => ['required', 'string', Rule::in(['M', 'F'])],
            'date_naissance' => ['required', 'date'],
            'lieu_naissance' => ['required', 'string', 'max:120'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'nom_parent' => ['required', 'string', 'max:100'],
            'prenoms_parent' => ['required', 'string', 'max:120'],
            'telephone_parent' => ['required', 'string', 'min:8', 'max:30'],
            'email_parent' => ['nullable', 'email', 'max:150'],
            'piece_justificative' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:1024'],
        ]);

        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etab->id)
            ->where('est_courante', true)
            ->first();

        $pieceNom = null;
        $pieceData = null;
        $pieceMime = null;
        if ($request->hasFile('piece_justificative')) {
            $file = $request->file('piece_justificative');
            $pieceNom = $file->getClientOriginalName();
            $pieceMime = $file->getMimeType() ?: 'application/octet-stream';
            $raw = file_get_contents($file->getRealPath());
            if ($raw !== false) {
                $pieceData = base64_encode($raw);
            }
        }

        $reference = 'PRE-'.now()->format('Y').'-'.strtoupper(Str::random(6));

        $pre = PreInscription::create([
            'etablissement_id' => $etab->id,
            'annee_scolaire_id' => $annee?->id,
            'niveau_souhaite_id' => $validated['niveau_souhaite_id'] ?? null,
            'reference' => $reference,
            'nom_eleve' => mb_strtoupper(trim($validated['nom_eleve'])),
            'prenoms_eleve' => trim($validated['prenoms_eleve']),
            'sexe' => $validated['sexe'],
            'date_naissance' => $validated['date_naissance'],
            'lieu_naissance' => trim($validated['lieu_naissance']),
            'adresse' => $validated['adresse'] ?? null,
            'nom_parent' => mb_strtoupper(trim($validated['nom_parent'])),
            'prenoms_parent' => trim($validated['prenoms_parent']),
            'telephone_parent' => trim($validated['telephone_parent']),
            'email_parent' => $validated['email_parent'] ?? null,
            'piece_justificative_nom' => $pieceNom,
            'piece_justificative_data' => $pieceData,
            'piece_justificative_mime' => $pieceMime,
            'statut' => 'en_attente',
        ]);

        return response()->json([
            'message' => 'Votre demande de pré-inscription a bien été enregistrée.',
            'data' => [
                'id' => $pre->id,
                'reference' => $pre->reference,
                'statut' => $pre->statut,
                'etablissement' => $etab->nom,
            ],
        ], 201);
    }

    /**
     * GET /api/pre-inscriptions (Direction)
     */
    public function index(Request $request): JsonResponse
    {
        $etabId = (int) ($request->user()->etablissement_id ?: $request->query('etablissement_id'));
        $statut = $request->query('statut');

        $list = PreInscription::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->when($statut, fn ($q) => $q->where('statut', $statut))
            ->with(['niveauSouhaite' => fn ($q) => $q->withoutGlobalScopes()])
            ->orderByDesc('id')
            ->get()
            ->map(fn (PreInscription $p) => [
                'id' => $p->id,
                'reference' => $p->reference,
                'nom_eleve' => $p->nom_eleve,
                'prenoms_eleve' => $p->prenoms_eleve,
                'sexe' => $p->sexe,
                'date_naissance' => $p->date_naissance?->format('Y-m-d'),
                'lieu_naissance' => $p->lieu_naissance,
                'niveau_souhaite' => $p->niveauSouhaite?->libelle,
                'nom_parent' => $p->nom_parent,
                'prenoms_parent' => $p->prenoms_parent,
                'telephone_parent' => $p->telephone_parent,
                'email_parent' => $p->email_parent,
                'piece_justificative_nom' => $p->piece_justificative_nom,
                'statut' => $p->statut,
                'motif_refus' => $p->motif_refus,
                'eleve_id' => $p->eleve_id,
                'created_at' => $p->created_at?->format('Y-m-d H:i'),
            ])->values();

        return response()->json(['data' => $list]);
    }

    /**
     * POST /api/pre-inscriptions/{preInscription}/valider
     * Valide la demande en 1 clic : crée l'Élève (+ matricule), le Parent et l'Inscription si classe_id fourni.
     */
    public function valider(Request $request, PreInscription $preInscription): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== (int) $preInscription->etablissement_id) {
            return response()->json(['message' => 'Demande introuvable.'], 404);
        }

        if ($preInscription->statut !== 'en_attente') {
            return response()->json(['message' => 'Cette demande a déjà été traitée.'], 422);
        }

        $validated = $request->validate([
            'classe_id' => ['nullable', 'integer', 'exists:classes,id'],
        ]);

        $etabId = (int) $preInscription->etablissement_id;

        $result = DB::transaction(function () use ($preInscription, $validated, $etabId, $user) {
            $annee = AnneeScolaire::withoutGlobalScopes()
                ->where('etablissement_id', $etabId)
                ->where('est_courante', true)
                ->first();

            // Génération matricule unique
            $seq = Eleve::withoutGlobalScopes()->withTrashed()->where('etablissement_id', $etabId)->count() + 1;
            $yearPrefix = date('Y');
            do {
                $matricule = sprintf('%s-%05d', $yearPrefix, $seq);
                $seq++;
            } while (Eleve::withoutGlobalScopes()->withTrashed()->where('etablissement_id', $etabId)->where('matricule', $matricule)->exists());

            $eleve = Eleve::create([
                'etablissement_id' => $etabId,
                'matricule' => $matricule,
                'nom' => $preInscription->nom_eleve,
                'prenoms' => $preInscription->prenoms_eleve,
                'sexe' => $preInscription->sexe,
                'date_naissance' => $preInscription->date_naissance,
                'lieu_naissance' => $preInscription->lieu_naissance,
                'adresse' => $preInscription->adresse,
            ]);

            $parent = ParentEleve::withoutGlobalScopes()->firstOrCreate(
                [
                    'etablissement_id' => $etabId,
                    'telephone' => $preInscription->telephone_parent,
                ],
                [
                    'nom' => $preInscription->nom_parent,
                    'prenoms' => $preInscription->prenoms_parent,
                    'email' => $preInscription->email_parent,
                ]
            );
            $eleve->parents()->syncWithoutDetaching([$parent->id => ['lien' => 'tuteur', 'est_contact_principal' => true]]);

            if (! empty($validated['classe_id']) && $annee) {
                $classe = Classe::withoutGlobalScopes()->where('etablissement_id', $etabId)->find($validated['classe_id']);
                if ($classe) {
                    Inscription::create([
                        'etablissement_id' => $etabId,
                        'eleve_id' => $eleve->id,
                        'classe_id' => $classe->id,
                        'annee_scolaire_id' => $annee->id,
                        'type' => 'nouvelle',
                        'statut' => StatutInscription::ACTIVE->value,
                        'date_inscription' => now()->toDateString(),
                    ]);
                }
            }

            $preInscription->update([
                'statut' => 'validee',
                'eleve_id' => $eleve->id,
                'traite_par_user_id' => $user->id,
                'traite_le' => now(),
            ]);

            return $eleve;
        });

        return response()->json([
            'message' => "Pré-inscription validée ! Élève {$result->nom} {$result->prenoms} créé (Matricule {$result->matricule}).",
            'data' => [
                'eleve_id' => $result->id,
                'matricule' => $result->matricule,
            ],
        ]);
    }

    /**
     * POST /api/pre-inscriptions/{preInscription}/refuser
     */
    public function refuser(Request $request, PreInscription $preInscription): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== (int) $preInscription->etablissement_id) {
            return response()->json(['message' => 'Demande introuvable.'], 404);
        }

        $validated = $request->validate([
            'motif_refus' => ['nullable', 'string', 'max:255'],
        ]);

        $preInscription->update([
            'statut' => 'refusee',
            'motif_refus' => $validated['motif_refus'] ?? 'Dossier incomplet',
            'traite_par_user_id' => $user->id,
            'traite_le' => now(),
        ]);

        return response()->json(['message' => 'Demande de pré-inscription refusée.']);
    }
}
