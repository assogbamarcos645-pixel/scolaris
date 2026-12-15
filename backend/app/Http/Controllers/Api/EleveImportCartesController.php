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
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class EleveImportCartesController extends Controller
{
    private function genererMatriculeUnique(int $etabId): string
    {
        $annee = date('Y');
        $seq = Eleve::withoutGlobalScopes()
            ->withTrashed()
            ->where('etablissement_id', $etabId)
            ->count() + 1;

        do {
            $candidat = sprintf('%s-%05d', $annee, $seq);
            $existe = Eleve::withoutGlobalScopes()
                ->withTrashed()
                ->where('etablissement_id', $etabId)
                ->where('matricule', $candidat)
                ->exists();
            $seq++;
        } while ($existe);

        return $candidat;
    }

    /**
     * POST /api/eleves/import-csv
     * Importe des élèves en masse depuis un fichier CSV (séparateur ; ou ,).
     * Colonnes attendues : nom, prenoms, sexe (M/F), date_naissance (YYYY-MM-DD), lieu_naissance, adresse (opt), classe (opt)
     */
    public function importCsv(Request $request): JsonResponse
    {
        $request->validate([
            'fichier' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'classe_id' => ['nullable', 'integer', 'exists:classes,id'],
        ]);

        $user = $request->user();
        $etabId = (int) $user->etablissement_id;
        if (! $etabId) {
            return response()->json(['message' => 'Établissement requis pour l\'import.'], 422);
        }

        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('est_courante', true)
            ->first();

        $classeParDefaut = $request->filled('classe_id')
            ? Classe::withoutGlobalScopes()->where('etablissement_id', $etabId)->find((int) $request->input('classe_id'))
            : null;

        $classesMap = Classe::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->get()
            ->keyBy(fn (Classe $c) => mb_strtolower(trim($c->libelle)));

        $raw = file_get_contents($request->file('fichier')->getRealPath());
        if ($raw === false || trim($raw) === '') {
            return response()->json(['message' => 'Le fichier CSV est vide.'], 422);
        }

        // Retirer BOM UTF-8 éventuel
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $lignes = preg_split('/\r\n|\r|\n/', trim($raw)) ?: [];
        if (count($lignes) < 2) {
            return response()->json(['message' => 'Le fichier CSV doit contenir une ligne d\'en-tête et au moins un élève.'], 422);
        }

        $headerLine = array_shift($lignes);
        $delim = substr_count($headerLine, ';') >= substr_count($headerLine, ',') ? ';' : ',';
        $headers = array_map(
            fn ($h) => mb_strtolower(trim(str_replace(['"', "'", ' '], ['', '', '_'], $h))),
            str_getcsv($headerLine, $delim)
        );

        $importes = [];
        $erreurs = [];

        DB::transaction(function () use ($lignes, $delim, $headers, $etabId, $annee, $classeParDefaut, $classesMap, &$importes, &$erreurs) {
            foreach ($lignes as $idx => $ligneBrute) {
                $numLigne = $idx + 2;
                if (trim($ligneBrute) === '') {
                    continue;
                }

                $cols = str_getcsv($ligneBrute, $delim);
                $row = [];
                foreach ($headers as $i => $key) {
                    $row[$key] = isset($cols[$i]) ? trim($cols[$i]) : '';
                }

                $nom = $row['nom'] ?? '';
                $prenoms = $row['prenoms'] ?? ($row['prenom'] ?? '');
                $sexe = strtoupper($row['sexe'] ?? 'M');
                $dateNaiss = $row['date_naissance'] ?? '';
                $lieuNaiss = $row['lieu_naissance'] ?? 'Cotonou';
                $adresse = $row['adresse'] ?? null;

                if ($nom === '' || $prenoms === '') {
                    $erreurs[] = "Ligne {$numLigne} : nom et prénoms obligatoires.";
                    continue;
                }
                if (! in_array($sexe, ['M', 'F'], true)) {
                    $erreurs[] = "Ligne {$numLigne} : sexe invalide ({$sexe}), attendu M ou F.";
                    continue;
                }

                // Accepter JJ/MM/AAAA ou AAAA-MM-JJ
                if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $dateNaiss, $m)) {
                    $dateNaiss = "{$m[3]}-{$m[2]}-{$m[1]}";
                } elseif (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateNaiss)) {
                    $dateNaiss = '2012-01-01';
                }

                $matricule = $this->genererMatriculeUnique($etabId);

                $eleve = Eleve::create([
                    'etablissement_id' => $etabId,
                    'matricule' => $matricule,
                    'nom' => mb_strtoupper($nom),
                    'prenoms' => $prenoms,
                    'sexe' => $sexe,
                    'date_naissance' => $dateNaiss,
                    'lieu_naissance' => $lieuNaiss ?: 'Cotonou',
                    'adresse' => $adresse ?: null,
                ]);

                $classeCible = $classeParDefaut;
                if (! $classeCible && ! empty($row['classe'])) {
                    $classeCible = $classesMap->get(mb_strtolower(trim($row['classe'])));
                }

                if ($classeCible && $annee) {
                    Inscription::create([
                        'etablissement_id' => $etabId,
                        'eleve_id' => $eleve->id,
                        'classe_id' => $classeCible->id,
                        'annee_scolaire_id' => $annee->id,
                        'type' => 'nouvelle',
                        'statut' => StatutInscription::ACTIVE->value,
                        'date_inscription' => now()->toDateString(),
                    ]);
                }

                $importes[] = [
                    'id' => $eleve->id,
                    'matricule' => $eleve->matricule,
                    'nom_complet' => "{$eleve->nom} {$eleve->prenoms}",
                    'classe' => $classeCible?->libelle,
                ];
            }
        });

        return response()->json([
            'message' => count($importes).' élève(s) importé(s) avec succès.',
            'data' => [
                'importes_count' => count($importes),
                'erreurs_count' => count($erreurs),
                'erreurs' => $erreurs,
                'eleves' => $importes,
            ],
        ], 201);
    }

    /**
     * GET /api/classes/{classe}/cartes-scolaires/pdf
     * Génère une planche A4 (8 cartes par page) prête à imprimer et découper.
     */
    public function plancheCartesPdf(Request $request, Classe $classe): Response
    {
        $user = $request->user();
        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== (int) $classe->etablissement_id) {
            abort(403, 'Accès refusé pour cette classe.');
        }

        $etablissement = Etablissement::findOrFail($classe->etablissement_id);
        $annee = AnneeScolaire::withoutGlobalScopes()->find($classe->annee_scolaire_id);

        $eleves = Inscription::withoutGlobalScopes()
            ->where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $classe->annee_scolaire_id)
            ->where('statut', StatutInscription::ACTIVE->value)
            ->whereNull('deleted_at')
            ->with(['eleve' => fn ($q) => $q->withoutGlobalScopes()])
            ->get()
            ->pluck('eleve')
            ->filter()
            ->sortBy('nom')
            ->values();

        $pdf = Pdf::loadView('documents.planche_cartes_scolaires', [
            'etablissement' => $etablissement,
            'classe' => $classe,
            'annee' => $annee,
            'eleves' => $eleves,
        ])->setPaper('a4', 'portrait');

        $slugClasse = preg_replace('/[^a-zA-Z0-9_-]/', '-', $classe->libelle);

        return $pdf->download("scolaris-cartes-{$slugClasse}.pdf");
    }
}
