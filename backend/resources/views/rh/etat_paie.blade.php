<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>État de Paie & Vacations - {{ $etat['mois'] }}</title>
    <style>
        @page { margin: 15mm; }
        body { font-family: DejaVu Sans, Helvetica, Arial, sans-serif; font-size: 9pt; color: #181b2e; }
        .header { border-bottom: 2px solid #2329A8; padding-bottom: 8px; margin-bottom: 14px; }
        .title { font-size: 13pt; font-weight: bold; color: #2329A8; margin: 0; }
        .sub { font-size: 8.5pt; color: #5a607a; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #2329A8; color: #fff; text-align: left; padding: 6px 8px; font-size: 8pt; }
        td { border-bottom: 1px solid #e5d8d0; padding: 6px 8px; font-size: 8.5pt; }
        .num { text-align: right; font-weight: bold; }
        .total-row td { background: #faf6f3; font-weight: bold; border-top: 2px solid #2329A8; }
        .footer { margin-top: 24px; font-size: 8pt; color: #5a607a; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">{{ $etablissement->nom }} — État de Paie & Vacations Enseignants</p>
        <p class="sub">Période : {{ $etat['mois'] }} · Généré le {{ now()->format('d/m/Y à H:i') }} · Devise : FCFA</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Enseignant</th>
                <th>Contrat</th>
                <th class="num">Fixe (FCFA)</th>
                <th class="num">Heures</th>
                <th class="num">Taux/h</th>
                <th class="num">Vacations</th>
                <th class="num">Net à payer</th>
            </tr>
        </thead>
        <tbody>
            @foreach($etat['lignes'] as $ligne)
                <tr>
                    <td>{{ $ligne['nom_complet'] }}</td>
                    <td>{{ ucfirst($ligne['type_contrat']) }}</td>
                    <td class="num">{{ number_format($ligne['salaire_fixe_fcfa'], 0, ',', ' ') }}</td>
                    <td class="num">{{ number_format($ligne['heures_validees'], 1, ',', ' ') }} h</td>
                    <td class="num">{{ number_format($ligne['taux_horaire_fcfa'], 0, ',', ' ') }}</td>
                    <td class="num">{{ number_format($ligne['montant_vacations_fcfa'], 0, ',', ' ') }}</td>
                    <td class="num">{{ number_format($ligne['net_a_payer_fcfa'], 0, ',', ' ') }} FCFA</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="3">TOTAL GÉNÉRAL</td>
                <td class="num">{{ number_format($etat['total_heures'], 1, ',', ' ') }} h</td>
                <td colspan="2"></td>
                <td class="num">{{ number_format($etat['masse_salariale_fcfa'], 0, ',', ' ') }} FCFA</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Document interne comptable — Le Chef d'Établissement / Comptable : {{ $etablissement->signataire_nom ?? 'Signature et Cachet' }}
    </div>
</body>
</html>
