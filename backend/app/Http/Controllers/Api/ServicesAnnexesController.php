<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Eleve;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServicesAnnexesController extends Controller
{
    /**
     * GET /api/services-annexes/synthese
     * Retourne Bibliothèque (livres + prêts), Cantine (abonnements) et Transport (lignes + abonnements).
     */
    public function synthese(Request $request): JsonResponse
    {
        $etabId = (int) $request->user()->etablissement_id;

        $livres = DB::table('livres')
            ->where('etablissement_id', $etabId)
            ->orderBy('titre')
            ->get();

        $prets = DB::table('prets_livres as p')
            ->join('livres as l', 'l.id', '=', 'p.livre_id')
            ->join('eleves as e', 'e.id', '=', 'p.eleve_id')
            ->where('p.etablissement_id', $etabId)
            ->select([
                'p.*',
                'l.titre as livre_titre',
                'e.nom as eleve_nom',
                'e.prenoms as eleve_prenoms',
                'e.matricule as eleve_matricule',
            ])
            ->orderByDesc('p.created_at')
            ->limit(150)
            ->get();

        $cantine = DB::table('abonnements_cantine as c')
            ->join('eleves as e', 'e.id', '=', 'c.eleve_id')
            ->where('c.etablissement_id', $etabId)
            ->select([
                'c.*',
                'e.nom as eleve_nom',
                'e.prenoms as eleve_prenoms',
                'e.matricule as eleve_matricule',
            ])
            ->orderByDesc('c.created_at')
            ->limit(150)
            ->get();

        $lignes = DB::table('lignes_transport')
            ->where('etablissement_id', $etabId)
            ->orderBy('nom')
            ->get();

        $abonnementsTransport = DB::table('abonnements_transport as t')
            ->join('lignes_transport as l', 'l.id', '=', 't.ligne_transport_id')
            ->join('eleves as e', 'e.id', '=', 't.eleve_id')
            ->where('t.etablissement_id', $etabId)
            ->select([
                't.*',
                'l.nom as ligne_nom',
                'l.tarif_mensuel_fcfa',
                'e.nom as eleve_nom',
                'e.prenoms as eleve_prenoms',
                'e.matricule as eleve_matricule',
            ])
            ->orderByDesc('t.created_at')
            ->limit(150)
            ->get();

        return response()->json([
            'bibliotheque' => ['livres' => $livres, 'prets' => $prets],
            'cantine' => ['abonnements' => $cantine],
            'transport' => ['lignes' => $lignes, 'abonnements' => $abonnementsTransport],
        ]);
    }

    public function storeLivre(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'titre' => ['required', 'string', 'max:180'],
            'auteur' => ['nullable', 'string', 'max:140'],
            'isbn' => ['nullable', 'string', 'max:40'],
            'categorie' => ['nullable', 'string', 'max:80'],
            'exemplaires_total' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $etabId = (int) $request->user()->etablissement_id;
        $id = DB::table('livres')->insertGetId([
            'etablissement_id' => $etabId,
            'titre' => trim($validated['titre']),
            'auteur' => $validated['auteur'] ?? null,
            'isbn' => $validated['isbn'] ?? null,
            'categorie' => $validated['categorie'] ?? 'Général',
            'exemplaires_total' => (int) $validated['exemplaires_total'],
            'exemplaires_disponibles' => (int) $validated['exemplaires_total'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Ouvrage ajouté à la bibliothèque.', 'data' => DB::table('livres')->find($id)], 201);
    }

    public function storePret(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'livre_id' => ['required', 'integer', 'exists:livres,id'],
            'eleve_id' => ['required', 'integer', 'exists:eleves,id'],
            'date_emprunt' => ['required', 'date'],
            'date_retour_prevue' => ['required', 'date', 'after_or_equal:date_emprunt'],
        ]);

        $etabId = (int) $request->user()->etablissement_id;
        $livre = DB::table('livres')->where('id', $validated['livre_id'])->where('etablissement_id', $etabId)->first();
        if (! $livre || $livre->exemplaires_disponibles < 1) {
            return response()->json(['message' => 'Aucun exemplaire disponible pour cet ouvrage.'], 422);
        }

        Eleve::withoutGlobalScopes()->where('id', $validated['eleve_id'])->where('etablissement_id', $etabId)->firstOrFail();

        $id = DB::transaction(function () use ($etabId, $validated, $livre) {
            DB::table('livres')->where('id', $livre->id)->decrement('exemplaires_disponibles');
            return DB::table('prets_livres')->insertGetId([
                'etablissement_id' => $etabId,
                'livre_id' => $livre->id,
                'eleve_id' => $validated['eleve_id'],
                'date_emprunt' => $validated['date_emprunt'],
                'date_retour_prevue' => $validated['date_retour_prevue'],
                'statut' => 'en_cours',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return response()->json(['message' => 'Prêt enregistré.', 'data' => DB::table('prets_livres')->find($id)], 201);
    }

    public function retournerPret(Request $request, int $pretId): JsonResponse
    {
        $etabId = (int) $request->user()->etablissement_id;
        $pret = DB::table('prets_livres')->where('id', $pretId)->where('etablissement_id', $etabId)->first();
        if (! $pret) {
            return response()->json(['message' => 'Prêt introuvable.'], 404);
        }
        if ($pret->statut === 'rendu') {
            return response()->json(['message' => 'Ouvrage déjà restitué.']);
        }

        DB::transaction(function () use ($pret) {
            DB::table('prets_livres')->where('id', $pret->id)->update([
                'statut' => 'rendu',
                'date_retour_effective' => now()->toDateString(),
                'updated_at' => now(),
            ]);
            DB::table('livres')->where('id', $pret->livre_id)->increment('exemplaires_disponibles');
        });

        return response()->json(['message' => 'Retour d\'ouvrage enregistré.']);
    }

    public function storeCantine(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'eleve_id' => ['required', 'integer', 'exists:eleves,id'],
            'formule' => ['required', 'string', 'max:40'],
            'montant_fcfa' => ['required', 'integer', 'min:0'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after_or_equal:date_debut'],
            'regime_alimentaire' => ['nullable', 'string', 'max:180'],
        ]);

        $etabId = (int) $request->user()->etablissement_id;
        Eleve::withoutGlobalScopes()->where('id', $validated['eleve_id'])->where('etablissement_id', $etabId)->firstOrFail();

        $id = DB::table('abonnements_cantine')->insertGetId([
            'etablissement_id' => $etabId,
            'eleve_id' => $validated['eleve_id'],
            'formule' => $validated['formule'],
            'montant_fcfa' => (int) $validated['montant_fcfa'],
            'date_debut' => $validated['date_debut'],
            'date_fin' => $validated['date_fin'],
            'regime_alimentaire' => $validated['regime_alimentaire'] ?? null,
            'statut' => 'actif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Abonnement cantine enregistré.', 'data' => DB::table('abonnements_cantine')->find($id)], 201);
    }

    public function storeLigneTransport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nom' => ['required', 'string', 'max:120'],
            'quartiers_desservis' => ['required', 'string', 'max:255'],
            'chauffeur_nom' => ['nullable', 'string', 'max:120'],
            'chauffeur_telephone' => ['nullable', 'string', 'max:40'],
            'tarif_mensuel_fcfa' => ['required', 'integer', 'min:0'],
            'capacite' => ['required', 'integer', 'min:1', 'max:200'],
        ]);

        $etabId = (int) $request->user()->etablissement_id;
        $id = DB::table('lignes_transport')->insertGetId(array_merge($validated, [
            'etablissement_id' => $etabId,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return response()->json(['message' => 'Ligne de transport ajoutée.', 'data' => DB::table('lignes_transport')->find($id)], 201);
    }

    public function storeAbonnementTransport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ligne_transport_id' => ['required', 'integer', 'exists:lignes_transport,id'],
            'eleve_id' => ['required', 'integer', 'exists:eleves,id'],
            'point_arret' => ['nullable', 'string', 'max:140'],
        ]);

        $etabId = (int) $request->user()->etablissement_id;
        DB::table('lignes_transport')->where('id', $validated['ligne_transport_id'])->where('etablissement_id', $etabId)->firstOrFail();
        Eleve::withoutGlobalScopes()->where('id', $validated['eleve_id'])->where('etablissement_id', $etabId)->firstOrFail();

        $id = DB::table('abonnements_transport')->insertGetId([
            'etablissement_id' => $etabId,
            'ligne_transport_id' => $validated['ligne_transport_id'],
            'eleve_id' => $validated['eleve_id'],
            'point_arret' => $validated['point_arret'] ?? null,
            'statut' => 'actif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Élève inscrit au transport scolaire.', 'data' => DB::table('abonnements_transport')->find($id)], 201);
    }
}
