<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Enums\StatutInscription;
use App\Http\Controllers\Controller;
use App\Models\AnneeScolaire;
use App\Models\Bulletin;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\ParentEleve;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class SuiviPedagogiqueController extends Controller
{
    /**
     * GET /api/pedagogie/alertes-decrochage
     * Détecte automatiquement les élèves en risque de décrochage (baisse de moyenne, moyenne < 10 ou absences répétées).
     */
    public function alertesDecrochage(Request $request): JsonResponse
    {
        $etabId = (int) $request->user()->etablissement_id;
        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('est_courante', true)
            ->first();

        $inscriptions = DB::table('inscriptions as i')
            ->join('eleves as e', 'e.id', '=', 'i.eleve_id')
            ->join('classes as c', 'c.id', '=', 'i.classe_id')
            ->where('i.etablissement_id', $etabId)
            ->when($annee, fn ($q) => $q->where('i.annee_scolaire_id', $annee->id))
            ->where('i.statut', StatutInscription::ACTIVE->value)
            ->whereNull('i.deleted_at')
            ->whereNull('e.deleted_at')
            ->select([
                'e.id as eleve_id',
                'e.nom',
                'e.prenoms',
                'e.matricule',
                'c.id as classe_id',
                'c.libelle as classe_libelle',
            ])
            ->get();

        $eleveIds = $inscriptions->pluck('eleve_id')->all();
        if (empty($eleveIds)) {
            return response()->json(['data' => [], 'resume' => ['total' => 0, 'critique' => 0, 'modere' => 0]]);
        }

        // Absences non justifiées sur les 30 derniers jours
        $absencesMap = DB::table('absences')
            ->where('etablissement_id', $etabId)
            ->whereIn('eleve_id', $eleveIds)
            ->where('justifiee', false)
            ->where('date', '>=', now()->subDays(30)->toDateString())
            ->whereNull('deleted_at')
            ->select('eleve_id', DB::raw('COUNT(*) as nb_absences'))
            ->groupBy('eleve_id')
            ->pluck('nb_absences', 'eleve_id');

        // Bulletins de l'année pour détecter moyenne faible ou chute entre 2 périodes
        $bulletins = Bulletin::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->when($annee, fn ($q) => $q->where('annee_scolaire_id', $annee->id))
            ->whereIn('eleve_id', $eleveIds)
            ->whereNotNull('snapshot')
            ->whereNull('deleted_at')
            ->orderBy('periode_id')
            ->get()
            ->groupBy('eleve_id');

        $alertes = [];
        foreach ($inscriptions as $insc) {
            $eid = (int) $insc->eleve_id;
            $nbAbs = (int) ($absencesMap[$eid] ?? 0);
            $bList = $bulletins->get($eid, collect());

            $moyennes = [];
            foreach ($bList as $b) {
                $m = $this->extractMoyenne($b->snapshot);
                if ($m !== null) {
                    $moyennes[] = $m;
                }
            }

            $derniereMoy = count($moyennes) > 0 ? end($moyennes) : null;
            $delta = count($moyennes) >= 2
                ? round($moyennes[count($moyennes) - 1] - $moyennes[count($moyennes) - 2], 2)
                : null;

            $raisons = [];
            $scoreRisque = 0;

            if ($derniereMoy !== null && $derniereMoy < 10.0) {
                $raisons[] = sprintf('Moyenne insuffisante (%.2f/20)', $derniereMoy);
                $scoreRisque += $derniereMoy < 8.0 ? 3 : 2;
            }
            if ($delta !== null && $delta <= -1.5) {
                $raisons[] = sprintf('Baisse notable de %.2f pts entre périodes', abs($delta));
                $scoreRisque += 2;
            }
            if ($nbAbs >= 3) {
                $raisons[] = "{$nbAbs} absence(s) non justifiée(s) sur 30 jours";
                $scoreRisque += $nbAbs >= 6 ? 3 : 2;
            }

            if ($scoreRisque > 0) {
                $alertes[] = [
                    'eleve_id' => $eid,
                    'nom_complet' => trim($insc->prenoms . ' ' . $insc->nom),
                    'matricule' => $insc->matricule,
                    'classe_id' => $insc->classe_id,
                    'classe_libelle' => $insc->classe_libelle,
                    'derniere_moyenne' => $derniereMoy,
                    'evolution' => $delta,
                    'absences_30j' => $nbAbs,
                    'niveau_risque' => $scoreRisque >= 4 ? 'critique' : 'modere',
                    'score_risque' => $scoreRisque,
                    'raisons' => $raisons,
                ];
            }
        }

        usort($alertes, fn ($a, $b) => $b['score_risque'] <=> $a['score_risque']);

        $critiques = count(array_filter($alertes, fn ($a) => $a['niveau_risque'] === 'critique'));

        return response()->json([
            'data' => array_values($alertes),
            'resume' => [
                'total' => count($alertes),
                'critique' => $critiques,
                'modere' => count($alertes) - $critiques,
            ],
        ]);
    }

    /**
     * GET /api/eleves/{eleve}/progression
     * Courbe d'évolution des moyennes d'un élève période par période (multi-années).
     */
    public function progressionEleve(Request $request, Eleve $eleve): JsonResponse
    {
        $this->verifierAccesEleve($request->user(), $eleve);

        $bulletins = Bulletin::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->where('etablissement_id', $eleve->etablissement_id)
            ->whereNull('deleted_at')
            ->with([
                'periode' => fn ($q) => $q->withoutGlobalScopes(),
                'anneeScolaire' => fn ($q) => $q->withoutGlobalScopes(),
                'classe' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->orderBy('annee_scolaire_id')
            ->orderBy('periode_id')
            ->get();

        $points = [];
        foreach ($bulletins as $b) {
            $snap = is_array($b->snapshot) ? $b->snapshot : [];
            $moy = $this->extractMoyenne($snap);
            if ($moy === null) {
                continue;
            }
            $points[] = [
                'bulletin_id' => $b->id,
                'annee' => $b->anneeScolaire?->libelle ?? '',
                'periode' => $b->periode?->libelle ?? "Période #{$b->periode_id}",
                'label' => trim(($b->periode?->libelle ?? '') . ($b->anneeScolaire ? ' (' . $b->anneeScolaire->libelle . ')' : '')),
                'classe' => $b->classe?->libelle ?? '',
                'moyenne' => $moy,
                'rang' => $snap['rang'] ?? ($snap['synthese']['rang'] ?? null),
                'effectif' => $snap['effectif_classe'] ?? ($snap['synthese']['effectif'] ?? null),
                'decision' => $b->decision,
            ];
        }

        $tendance = null;
        if (count($points) >= 2) {
            $tendance = round($points[count($points) - 1]['moyenne'] - $points[count($points) - 2]['moyenne'], 2);
        }

        return response()->json([
            'eleve' => [
                'id' => $eleve->id,
                'nom_complet' => trim($eleve->prenoms . ' ' . $eleve->nom),
                'matricule' => $eleve->matricule,
            ],
            'points' => $points,
            'tendance' => $tendance,
        ]);
    }

    /**
     * GET /api/eleves/{eleve}/orientation
     * Analyse les moyennes par pôle disciplinaire et suggère la filière/série béninoise adaptée + avis de passage.
     */
    public function orientationEleve(Request $request, Eleve $eleve): JsonResponse
    {
        $this->verifierAccesEleve($request->user(), $eleve);

        $notes = DB::table('notes as n')
            ->join('evaluations as ev', 'ev.id', '=', 'n.evaluation_id')
            ->join('matieres as m', 'm.id', '=', 'ev.matiere_id')
            ->where('n.eleve_id', $eleve->id)
            ->where('ev.etablissement_id', $eleve->etablissement_id)
            ->whereNotNull('n.valeur')
            ->whereNull('ev.deleted_at')
            ->select(['m.libelle as matiere', 'n.valeur', 'ev.bareme'])
            ->get();

        $parMatiere = [];
        foreach ($notes as $n) {
            $bareme = (float) ($n->bareme ?: 20);
            $noteSur20 = $bareme > 0 ? ((float) $n->valeur / $bareme) * 20.0 : (float) $n->valeur;
            $parMatiere[$n->matiere][] = $noteSur20;
        }

        $moyennesMatieres = [];
        $poles = ['sciences' => [], 'lettres' => [], 'economie' => []];

        foreach ($parMatiere as $mat => $vals) {
            $moy = round(array_sum($vals) / count($vals), 2);
            $moyennesMatieres[] = ['matiere' => $mat, 'moyenne' => $moy];

            $low = mb_strtolower($mat);
            if (preg_match('/math|phys|chim|pct|svt|bio|info|scien/u', $low)) {
                $poles['sciences'][] = $moy;
            } elseif (preg_match('/econ|compt|gest|droit|comm/u', $low)) {
                $poles['economie'][] = $moy;
            } else {
                $poles['lettres'][] = $moy;
            }
        }

        $moySciences = count($poles['sciences']) ? round(array_sum($poles['sciences']) / count($poles['sciences']), 2) : null;
        $moyLettres = count($poles['lettres']) ? round(array_sum($poles['lettres']) / count($poles['lettres']), 2) : null;
        $moyEco = count($poles['economie']) ? round(array_sum($poles['economie']) / count($poles['economie']), 2) : null;

        $allVals = array_column($moyennesMatieres, 'moyenne');
        $moyGenerale = count($allVals) ? round(array_sum($allVals) / count($allVals), 2) : null;

        $filieres = [];
        if ($moySciences !== null && $moySciences >= 13.0) {
            $filieres[] = ['serie' => 'Série C (Mathématiques & Sciences Physiques)', 'score' => $moySciences, 'justification' => 'Très bon profil scientifique.'];
        }
        if ($moySciences !== null && $moySciences >= 11.0) {
            $filieres[] = ['serie' => 'Série D (Sciences Biologiques & Mathématiques)', 'score' => $moySciences, 'justification' => 'Solide maîtrise des matières scientifiques.'];
        }
        if ($moyEco !== null && $moyEco >= 11.0) {
            $filieres[] = ['serie' => 'Série B / G (Économie, Gestion & Comptabilité)', 'score' => $moyEco, 'justification' => 'Bon potentiel en sciences économiques et de gestion.'];
        }
        if ($moyLettres !== null && $moyLettres >= 11.0) {
            $filieres[] = ['serie' => 'Série A1 / A2 (Lettres, Langues & Sciences Humaines)', 'score' => $moyLettres, 'justification' => 'Points forts marqués en matières littéraires.'];
        }
        if (empty($filieres)) {
            $filieres[] = ['serie' => 'Filière Professionnelle / Technique (DT / CAP / BT) ou Renforcement général', 'score' => $moyGenerale ?? 0, 'justification' => 'Un accompagnement ciblé ou une filière technique professionnalisante est recommandé.'];
        }

        $avisPassage = $moyGenerale === null
            ? 'Données insuffisantes pour statuer'
            : ($moyGenerale >= 10.0
                ? 'Admission en classe supérieure recommandée'
                : ($moyGenerale >= 9.0 ? 'Passage sous réserve d\'avis du Conseil de classe' : 'Redoublement ou soutien intensif conseillé'));

        return response()->json([
            'eleve' => [
                'id' => $eleve->id,
                'nom_complet' => trim($eleve->prenoms . ' ' . $eleve->nom),
                'matricule' => $eleve->matricule,
            ],
            'moyenne_generale' => $moyGenerale,
            'poles' => [
                'sciences' => $moySciences,
                'lettres' => $moyLettres,
                'economie' => $moyEco,
            ],
            'avis_passage' => $avisPassage,
            'filieres_suggerees' => $filieres,
            'details_matieres' => $moyennesMatieres,
        ]);
    }

    /**
     * GET /api/eleves/{eleve}/livret-scolaire/pdf
     * Génère le Livret Scolaire Cumulé Multi-Années & Dossier de Transfert (PDF).
     */
    public function livretScolairePdf(Request $request, Eleve $eleve): Response
    {
        $this->verifierAccesEleve($request->user(), $eleve);

        $etab = Etablissement::withoutGlobalScopes()->find($eleve->etablissement_id);

        $bulletins = Bulletin::withoutGlobalScopes()
            ->where('eleve_id', $eleve->id)
            ->where('etablissement_id', $eleve->etablissement_id)
            ->whereNull('deleted_at')
            ->with([
                'periode' => fn ($q) => $q->withoutGlobalScopes(),
                'anneeScolaire' => fn ($q) => $q->withoutGlobalScopes(),
                'classe' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->orderBy('annee_scolaire_id')
            ->orderBy('periode_id')
            ->get()
            ->map(function (Bulletin $b) {
                $snap = is_array($b->snapshot) ? $b->snapshot : [];
                return [
                    'annee' => $b->anneeScolaire?->libelle ?? '—',
                    'classe' => $b->classe?->libelle ?? '—',
                    'periode' => $b->periode?->libelle ?? '—',
                    'moyenne' => $this->extractMoyenne($snap),
                    'rang' => $snap['rang'] ?? ($snap['synthese']['rang'] ?? '—'),
                    'effectif' => $snap['effectif_classe'] ?? ($snap['synthese']['effectif'] ?? '—'),
                    'decision' => $b->decision ?? '—',
                    'appreciation' => $b->appreciation_generale ?? '',
                ];
            })
            ->all();

        $totalAbsences = DB::table('absences')
            ->where('eleve_id', $eleve->id)
            ->whereNull('deleted_at')
            ->count();

        $sanctions = DB::table('faits_eleves')
            ->where('eleve_id', $eleve->id)
            ->whereNotNull('type_sanction')
            ->whereNull('deleted_at')
            ->count();

        $pdf = Pdf::loadView('pdf.livret_scolaire', [
            'etablissement' => $etab,
            'eleve' => $eleve,
            'bulletins' => $bulletins,
            'total_absences' => $totalAbsences,
            'total_sanctions' => $sanctions,
            'date_generation' => now()->format('d/m/Y'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download("livret-scolaire-{$eleve->matricule}.pdf");
    }

    /** @param  mixed  $snapshot */
    private function extractMoyenne($snapshot): ?float
    {
        if (! is_array($snapshot)) {
            return null;
        }
        $m = $snapshot['moyenne_generale'] ?? ($snapshot['synthese']['moyenne_generale'] ?? ($snapshot['moyenne'] ?? null));
        return ($m !== null && is_numeric($m)) ? round((float) $m, 2) : null;
    }

    private function verifierAccesEleve($user, Eleve $eleve): void
    {
        if (! $user) {
            abort(401);
        }
        if ($user->hasRole(Role::ELEVE)) {
            if ((int) $eleve->user_id !== (int) $user->id) {
                abort(403, 'Accès refusé.');
            }
            return;
        }
        if ($user->hasRole(Role::PARENT)) {
            $parent = ParentEleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
            $ok = $parent && DB::table('eleve_parent')
                ->where('parent_id', $parent->id)
                ->where('eleve_id', $eleve->id)
                ->exists();
            if (! $ok) {
                abort(403, 'Accès refusé.');
            }
            return;
        }
        if (! $user->hasRole(Role::ADMIN) && (int) $user->etablissement_id !== (int) $eleve->etablissement_id) {
            abort(403);
        }
    }
}
