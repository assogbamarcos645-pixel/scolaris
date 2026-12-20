<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport Pédagogique et Statistique — Inspection DDESTFP</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1a1f36; margin: 22px; }
        .header { border-bottom: 2px solid #2329A8; padding-bottom: 10px; margin-bottom: 16px; }
        .republic { text-transform: uppercase; font-size: 9px; letter-spacing: 0.6px; color: #4e546d; }
        .title { font-size: 16px; font-weight: bold; color: #2329A8; margin: 6px 0 2px; }
        .subtitle { font-size: 11px; color: #5a607a; }
        .kpi-row { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .kpi-cell { border: 1px solid #d9dce8; background: #f8f9fc; padding: 8px 10px; width: 25%; }
        .kpi-label { font-size: 9px; text-transform: uppercase; color: #5a607a; }
        .kpi-value { font-size: 15px; font-weight: bold; color: #181b2e; margin-top: 2px; }
        h2 { font-size: 12px; color: #2329A8; border-left: 3px solid #FF6624; padding-left: 8px; margin: 16px 0 8px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.data th, table.data td { border: 1px solid #d9dce8; padding: 5px 7px; text-align: left; }
        table.data th { background: #eef1fb; font-size: 10px; color: #2329A8; }
        .num { text-align: right; }
        .badge-ok { color: #047857; font-weight: bold; }
        .badge-warn { color: #c2410c; font-weight: bold; }
        .footer { margin-top: 24px; border-top: 1px solid #d9dce8; padding-top: 10px; font-size: 9px; color: #5a607a; }
    </style>
</head>
<body>
    <div class="header">
        <div class="republic">République du Bénin — Ministère des Enseignements Secondaire, Technique et de la Formation Professionnelle (MESTFP / DDESTFP)</div>
        <div class="title">Rapport Pédagogique &amp; Statistiques d'Examens (BEPC / BAC)</div>
        <div class="subtitle">
            Établissement : <strong>{{ $etablissement?->nom ?? 'Établissement Scolaris' }}</strong>
            @if($etablissement?->ville) — {{ $etablissement->ville }} @endif
            | Année scolaire : <strong>{{ $donnees['annee_scolaire'] }}</strong>
            @if(!empty($donnees['session_examen_blanc']))
                | Session : <strong>{{ $donnees['session_examen_blanc']['nom'] }}</strong>
            @endif
        </div>
    </div>

    <table class="kpi-row">
        <tr>
            <td class="kpi-cell">
                <div class="kpi-label">Effectif total</div>
                <div class="kpi-value">{{ $donnees['synthese_etablissement']['total_eleves'] }}</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Garçons / Filles</div>
                <div class="kpi-value">{{ $donnees['synthese_etablissement']['total_garcons'] }} / {{ $donnees['synthese_etablissement']['total_filles'] }}</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Classes actives</div>
                <div class="kpi-value">{{ $donnees['synthese_etablissement']['nb_classes'] }}</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Part des filles</div>
                <div class="kpi-value">{{ $donnees['synthese_etablissement']['ratio_filles_pct'] }} %</div>
            </td>
        </tr>
    </table>

    <h2>1. Synthèse des classes d'examens officiels (BEPC &amp; BAC)</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Examen</th>
                <th class="num">Effectif</th>
                <th class="num">Évalués</th>
                <th class="num">Admis (&ge; 10)</th>
                <th class="num">Taux global</th>
                <th class="num">Taux Garçons</th>
                <th class="num">Taux Filles</th>
                <th class="num">Moyenne</th>
                <th class="num">TB / B / AB / P</th>
            </tr>
        </thead>
        <tbody>
            @foreach([$donnees['bepc'], $donnees['bac']] as $ex)
                <tr>
                    <td><strong>{{ $ex['titre'] }}</strong></td>
                    <td class="num">{{ $ex['effectif'] }}</td>
                    <td class="num">{{ $ex['evalues'] }}</td>
                    <td class="num">{{ $ex['admis'] }}</td>
                    <td class="num {{ ($ex['taux_reussite'] ?? 0) >= 50 ? 'badge-ok' : 'badge-warn' }}">
                        {{ $ex['taux_reussite'] !== null ? $ex['taux_reussite'] . ' %' : '—' }}
                    </td>
                    <td class="num">{{ $ex['taux_garcons'] !== null ? $ex['taux_garcons'] . ' %' : '—' }}</td>
                    <td class="num">{{ $ex['taux_filles'] !== null ? $ex['taux_filles'] . ' %' : '—' }}</td>
                    <td class="num">{{ $ex['moyenne_generale'] !== null ? $ex['moyenne_generale'] . '/20' : '—' }}</td>
                    <td class="num">
                        {{ $ex['mentions']['tres_bien'] }} / {{ $ex['mentions']['bien'] }} / {{ $ex['mentions']['assez_bien'] }} / {{ $ex['mentions']['passable'] }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>2. Détail par classe et répartition par sexe</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Classe</th>
                <th>Niveau</th>
                <th>Examen</th>
                <th class="num">Effectif</th>
                <th class="num">Garçons</th>
                <th class="num">Filles</th>
                <th class="num">Évalués</th>
                <th class="num">Admis</th>
                <th class="num">Taux réussite</th>
                <th class="num">Moyenne</th>
            </tr>
        </thead>
        <tbody>
            @forelse($donnees['classes'] as $c)
                <tr>
                    <td><strong>{{ $c['classe_libelle'] }}</strong></td>
                    <td>{{ $c['niveau_libelle'] }}</td>
                    <td>{{ $c['examen'] ?? '—' }}</td>
                    <td class="num">{{ $c['effectif'] }}</td>
                    <td class="num">{{ $c['garcons'] }}</td>
                    <td class="num">{{ $c['filles'] }}</td>
                    <td class="num">{{ $c['evalues'] }}</td>
                    <td class="num">{{ $c['admis'] }}</td>
                    <td class="num">{{ $c['taux_reussite'] !== null ? $c['taux_reussite'] . ' %' : '—' }}</td>
                    <td class="num">{{ $c['moyenne_classe'] !== null ? $c['moyenne_classe'] . '/20' : '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10">Aucune classe active enregistrée pour cette année scolaire.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Document officiel généré via Scolaris le {{ $date_generation }} — Visa de la Direction et Cachet de l'établissement requis pour transmission à la DDESTFP.
    </div>
</body>
</html>
