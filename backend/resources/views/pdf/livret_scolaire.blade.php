<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Livret Scolaire Cumulé &amp; Dossier de Transfert</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #181b2e; margin: 24px; }
        .header { border-bottom: 2px solid #2329A8; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 16px; font-weight: bold; color: #2329A8; margin: 4px 0; }
        .meta { font-size: 10px; color: #5a607a; }
        .box { border: 1px solid #d9dce8; background: #f8f9fc; padding: 10px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #d9dce8; padding: 6px 8px; text-align: left; }
        th { background: #eef1fb; color: #2329A8; font-size: 10px; }
        .num { text-align: right; }
        .footer { margin-top: 24px; border-top: 1px solid #d9dce8; padding-top: 10px; font-size: 9px; color: #5a607a; }
    </style>
</head>
<body>
    <div class="header">
        <div class="meta">République du Bénin — {{ $etablissement?->nom ?? 'Établissement Scolaris' }}</div>
        <div class="title">Livret Scolaire Cumulé &amp; Dossier de Transfert</div>
        <div class="meta">Document officiel établi le {{ $date_generation }}</div>
    </div>

    <div class="box">
        <strong>Identité de l'apprenant :</strong> {{ $eleve->prenoms }} {{ $eleve->nom }}<br>
        <strong>Matricule :</strong> {{ $eleve->matricule }} |
        <strong>Né(e) le :</strong> {{ $eleve->date_naissance?->format('d/m/Y') ?? '—' }} à {{ $eleve->lieu_naissance ?? '—' }}<br>
        <strong>Vie scolaire cumulée :</strong> {{ $total_absences }} absence(s) enregistrée(s) · {{ $total_sanctions }} sanction(s) disciplinaire(s)
    </div>

    <table>
        <thead>
            <tr>
                <th>Année scolaire</th>
                <th>Classe</th>
                <th>Période</th>
                <th class="num">Moyenne / 20</th>
                <th class="num">Rang</th>
                <th>Décision du conseil</th>
                <th>Appréciation</th>
            </tr>
        </thead>
        <tbody>
            @forelse($bulletins as $b)
                <tr>
                    <td>{{ $b['annee'] }}</td>
                    <td><strong>{{ $b['classe'] }}</strong></td>
                    <td>{{ $b['periode'] }}</td>
                    <td class="num"><strong>{{ $b['moyenne'] !== null ? number_format($b['moyenne'], 2, ',', ' ') : '—' }}</strong></td>
                    <td class="num">{{ $b['rang'] }} / {{ $b['effectif'] }}</td>
                    <td>{{ $b['decision'] }}</td>
                    <td>{{ $b['appreciation'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">Aucun bulletin archivé pour cet élève.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Ce livret scolaire cumulé certifie le parcours académique de l'élève au sein de {{ $etablissement?->nom ?? 'l\'établissement' }} et peut être transmis à tout établissement d'accueil ou centre d'examen.
    </div>
</body>
</html>
