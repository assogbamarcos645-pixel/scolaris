<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Rapport de Synthèse - {{ $etablissement->nom }}</title>
    <style>
        @page {
            margin: 1.2cm 1.2cm 1.5cm 1.2cm;
            size: a4 portrait;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #111827;
            font-size: 10px;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }

        .header-table {
            width: 100%;
            border-bottom: 2px solid #111827;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .school-name {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .school-info {
            font-size: 8.5px;
            color: #4b5563;
        }

        .doc-title {
            text-align: right;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .doc-meta {
            text-align: right;
            font-size: 8.5px;
            color: #4b5563;
        }

        .section-title {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 1px solid #9ca3af;
            padding-bottom: 3px;
            margin-top: 12px;
            margin-bottom: 6px;
        }

        .kpi-grid {
            width: 100%;
            margin-bottom: 8px;
            border-collapse: collapse;
        }

        .kpi-card {
            background-color: #f9fafb;
            border: 1px solid #d1d5db;
            padding: 5px 8px;
            text-align: center;
        }

        .kpi-label {
            font-size: 7.5px;
            text-transform: uppercase;
            color: #4b5563;
            font-weight: 600;
        }

        .kpi-value {
            font-size: 13px;
            font-weight: bold;
            color: #111827;
            margin-top: 2px;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 8.5px;
        }

        table.data-table th, table.data-table td {
            border: 1px solid #d1d5db;
            padding: 3.5px 5px;
            text-align: left;
        }

        table.data-table th {
            background-color: #f3f4f6;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8px;
        }

        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .font-bold { font-weight: bold; }

        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 7.5px;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
            padding-top: 4px;
        }

        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>

    <!-- Pied de page -->
    <div class="footer">
        Scolaris &bull; Rapport de synthèse décisionnelle &bull; Généré le {{ $dateGeneration }} &bull; Page <span class="pagenum"></span>
    </div>

    <!-- En-tête -->
    <table class="header-table">
        <tr>
            @if(!empty($etablissement?->logo_url))
                <td style="width: 56px; vertical-align: middle; padding-right: 10px;">
                    <img src="{{ $etablissement->logo_url }}" alt="Logo" style="width: 48px; height: 48px; object-fit: contain;">
                </td>
            @endif
            <td style="width: {{ !empty($etablissement?->logo_url) ? '52%' : '60%' }}; vertical-align: top;">
                <div class="school-name">{{ $etablissement->nom }}</div>
                <div class="school-info">
                    Code établissement : {{ $etablissement->code }} &bull; Email : {{ $etablissement->email ?? 'N/A' }}
                </div>
            </td>
            <td style="width: 40%; vertical-align: top;" class="doc-meta">
                <div class="doc-title">Rapport de Synthèse</div>
                <div>Année scolaire : <strong>{{ $anneeScolaire?->libelle ?? 'Année courante' }}</strong></div>
                @if($periode)
                    <div>Période : <strong>{{ $periode->libelle }}</strong></div>
                @endif
                <div>Date : {{ $dateGeneration }}</div>
            </td>
        </tr>
    </table>

    <!-- SECTION 1 : EFFECTIFS -->
    <div class="section-title">1. Effectifs Scolaires</div>
    <table class="kpi-grid">
        <tr>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Inscrits Actifs</div>
                <div class="kpi-value">{{ $synthese['effectifs']['total_actifs'] }}</div>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Garçons (M)</div>
                <div class="kpi-value">{{ $synthese['effectifs']['par_sexe']['masculin'] }}</div>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Filles (F)</div>
                <div class="kpi-value">{{ $synthese['effectifs']['par_sexe']['feminin'] }}</div>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Taux de Féminité</div>
                <div class="kpi-value">{{ $synthese['effectifs']['par_sexe']['taux_feminin'] !== null ? number_format($synthese['effectifs']['par_sexe']['taux_feminin'], 2, ',', ' ') . ' %' : 'N/A' }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>Classe</th>
                <th class="text-right">Effectif</th>
                <th>Classe</th>
                <th class="text-right">Effectif</th>
            </tr>
        </thead>
        <tbody>
            @php $classes = $synthese['effectifs']['par_classe']; $half = ceil(count($classes) / 2); @endphp
            @for ($i = 0; $i < $half; $i++)
                <tr>
                    <td>{{ $classes[$i]['libelle'] ?? '' }}</td>
                    <td class="text-right">{{ isset($classes[$i]) ? $classes[$i]['total'] : '' }}</td>
                    <td>{{ $classes[$i + $half]['libelle'] ?? '-' }}</td>
                    <td class="text-right">{{ isset($classes[$i + $half]) ? $classes[$i + $half]['total'] : '-' }}</td>
                </tr>
            @endfor
        </tbody>
    </table>

    <!-- SECTION 2 : ACADÉMIQUE -->
    <div class="section-title">2. Performance Académique</div>
    <table class="kpi-grid">
        <tr>
            <td class="kpi-card" style="width: 50%;">
                <div class="kpi-label">Moyenne Générale Établissement</div>
                <div class="kpi-value">{{ $synthese['academique']['moyenne_generale_etablissement'] !== null ? number_format($synthese['academique']['moyenne_generale_etablissement'], 2, ',', ' ') . ' / 20' : 'N/A' }}</div>
            </td>
            <td class="kpi-card" style="width: 50%;">
                <div class="kpi-label">Taux de Réussite Global (Moyenne &ge; 10)</div>
                <div class="kpi-value">{{ $synthese['academique']['taux_reussite_global'] !== null ? number_format($synthese['academique']['taux_reussite_global'], 2, ',', ' ') . ' %' : 'N/A' }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>Classe</th>
                <th class="text-right">Effectif</th>
                <th class="text-right">Évalués</th>
                <th class="text-right">Moyenne</th>
                <th class="text-right">Plus Forte</th>
                <th class="text-right">Plus Faible</th>
                <th class="text-right">Taux Réussite</th>
            </tr>
        </thead>
        <tbody>
            @forelse($synthese['academique']['par_classe'] as $cl)
                <tr>
                    <td>{{ $cl['libelle'] }}</td>
                    <td class="text-right">{{ $cl['effectif'] }}</td>
                    <td class="text-right">{{ $cl['effectif_evalue'] }}</td>
                    <td class="text-right font-bold">{{ $cl['moyenne_generale'] !== null ? number_format($cl['moyenne_generale'], 2, ',', ' ') : '-' }}</td>
                    <td class="text-right">{{ $cl['plus_forte_moyenne'] !== null ? number_format($cl['plus_forte_moyenne'], 2, ',', ' ') : '-' }}</td>
                    <td class="text-right">{{ $cl['plus_faible_moyenne'] !== null ? number_format($cl['plus_faible_moyenne'], 2, ',', ' ') : '-' }}</td>
                    <td class="text-right font-bold">{{ $cl['taux_reussite'] !== null ? number_format($cl['taux_reussite'], 2, ',', ' ') . ' %' : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center">Aucune donnée académique disponible</td></tr>
            @endforelse
        </tbody>
    </table>

    <!-- SECTION 3 : ASSIDUITÉ -->
    <div class="section-title">3. Assiduité & Discipline</div>
    <table class="kpi-grid">
        <tr>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Total Absences</div>
                <div class="kpi-value">{{ $synthese['assiduite']['total_absences'] }}</div>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Non Justifiées</div>
                <div class="kpi-value">{{ $synthese['assiduite']['total_absences_non_justifiees'] }}</div>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Taux d'Absentéisme</div>
                <div class="kpi-value">{{ $synthese['assiduite']['taux_absenteisme'] !== null ? number_format($synthese['assiduite']['taux_absenteisme'], 2, ',', ' ') . ' %' : 'N/A' }}</div>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Seuil Franchi (&ge; {{ $synthese['assiduite']['seuil_etablissement'] ?? 3 }})</div>
                <div class="kpi-value">{{ $synthese['assiduite']['eleves_seuil_franchi_count'] }}</div>
            </td>
        </tr>
    </table>

    <!-- SECTION 4 : FINANCES -->
    <div class="section-title">4. Situation Financière (FCFA)</div>
    <table class="kpi-grid">
        <tr>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Total Attendu</div>
                <div class="kpi-value">{{ number_format($synthese['finances']['total_attendu'], 0, ',', ' ') }} F</div>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Total Encaissé</div>
                <div class="kpi-value">{{ number_format($synthese['finances']['total_encaisse'], 0, ',', ' ') }} F</div>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Reste à Recouvrer</div>
                <div class="kpi-value">{{ number_format($synthese['finances']['reste_a_recouvrer'], 0, ',', ' ') }} F</div>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-label">Taux de Recouvrement</div>
                <div class="kpi-value">{{ number_format($synthese['finances']['taux_recouvrement'], 2, ',', ' ') }} %</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>Classe</th>
                <th class="text-right">Effectif</th>
                <th class="text-right">Attendu (FCFA)</th>
                <th class="text-right">Encaissé (FCFA)</th>
                <th class="text-right">Reste (FCFA)</th>
                <th class="text-right">Recouvrement</th>
            </tr>
        </thead>
        <tbody>
            @forelse($synthese['finances']['par_classe'] as $fCl)
                <tr>
                    <td>{{ $fCl['libelle'] }}</td>
                    <td class="text-right">{{ $fCl['effectif'] }}</td>
                    <td class="text-right">{{ number_format($fCl['total_attendu'], 0, ',', ' ') }}</td>
                    <td class="text-right font-bold">{{ number_format($fCl['total_encaisse'], 0, ',', ' ') }}</td>
                    <td class="text-right">{{ number_format($fCl['reste_a_recouvrer'], 0, ',', ' ') }}</td>
                    <td class="text-right font-bold">{{ number_format($fCl['taux_recouvrement'], 2, ',', ' ') }} %</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center">Aucune classe paramétrée</td></tr>
            @endforelse
        </tbody>
    </table>

    <!-- SECTION 5 : BULLETINS -->
    <div class="section-title">5. Suivi des Bulletins de Notes</div>
    <table class="kpi-grid">
        <tr>
            <td class="kpi-card" style="width: 20%;">
                <div class="kpi-label">Total</div>
                <div class="kpi-value">{{ $synthese['bulletins']['total_bulletins'] }}</div>
            </td>
            <td class="kpi-card" style="width: 20%;">
                <div class="kpi-label">Brouillons</div>
                <div class="kpi-value">{{ $synthese['bulletins']['total_brouillon'] }}</div>
            </td>
            <td class="kpi-card" style="width: 20%;">
                <div class="kpi-label">Validés</div>
                <div class="kpi-value">{{ $synthese['bulletins']['total_valide'] }}</div>
            </td>
            <td class="kpi-card" style="width: 20%;">
                <div class="kpi-label">Publiés</div>
                <div class="kpi-value">{{ $synthese['bulletins']['total_publie'] }}</div>
            </td>
            <td class="kpi-card" style="width: 20%;">
                <div class="kpi-label">Taux Publication</div>
                <div class="kpi-value">{{ $synthese['bulletins']['taux_publication'] !== null ? number_format($synthese['bulletins']['taux_publication'], 2, ',', ' ') . ' %' : 'N/A' }}</div>
            </td>
        </tr>
    </table>

    @php
        $sigSynthese = substr(hash_hmac('sha256', 'synthese:' . ($etablissement->code ?? '') . ':' . $dateGeneration, (string) config('app.key')), 0, 12);
        $qrPayloadSynthese = 'SCOLARIS|SYNTHESE|' . ($etablissement->code ?? '')
            . '|' . ($anneeScolaire?->libelle ?? '')
            . '|EFF:' . ($synthese['effectifs']['total_actifs'] ?? 0)
            . '|ENC:' . ($synthese['finances']['total_encaisse'] ?? 0)
            . '|SIG:' . $sigSynthese;
        $qrCodeSynthese = app(\App\Services\QrCodeService::class)->genererDataUri($qrPayloadSynthese, 85);
    @endphp

    <table style="width: 100%; margin-top: 14px; border-top: 1px solid #d1d5db; padding-top: 8px; border-collapse: collapse;">
        <tr>
            <td style="width: 72px; vertical-align: middle;">
                <img src="{{ $qrCodeSynthese }}" alt="QR Code" style="width: 64px; height: 64px;">
            </td>
            <td style="vertical-align: middle; font-size: 8px; color: #4b5563; padding-left: 8px;">
                <strong style="color: #2329A8;">Authenticité du Rapport de Synthèse SCOLARIS</strong><br>
                Établissement : {{ $etablissement->nom }} ({{ $etablissement->code }}) &bull; Généré le {{ $dateGeneration }}<br>
                Empreinte de contrôle : {{ $sigSynthese }}
            </td>
        </tr>
    </table>

</body>
</html>
