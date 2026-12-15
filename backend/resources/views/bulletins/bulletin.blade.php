<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bulletin de notes - {{ $bulletin->snapshot['eleve']['nom'] }} {{ $bulletin->snapshot['eleve']['prenoms'] }}</title>
    <style>
        @page {
            margin: 1.5cm 1.2cm 1.5cm 1.2cm;
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 10pt;
            color: #1a1a1a;
        }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            border-bottom: 2px solid #2B6CB0;
            padding-bottom: 8px;
        }
        .header-table td {
            vertical-align: top;
        }
        .school-info h2 {
            margin: 0 0 4px 0;
            font-size: 14pt;
            color: #2B6CB0;
            text-transform: uppercase;
        }
        .school-info p {
            margin: 2px 0;
            font-size: 8.5pt;
            color: #4A5568;
        }
        .bulletin-title {
            text-align: right;
        }
        .bulletin-title h1 {
            margin: 0;
            font-size: 15pt;
            color: #1A202C;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .bulletin-title .subtitle {
            margin: 4px 0 0 0;
            font-size: 10pt;
            font-weight: bold;
            color: #2B6CB0;
        }
        .student-card {
            width: 100%;
            border: 1px solid #CBD5E0;
            background-color: #F7FAFC;
            border-radius: 4px;
            margin-bottom: 15px;
            border-collapse: collapse;
        }
        .student-card td {
            padding: 6px 10px;
            font-size: 9pt;
        }
        .student-card strong {
            color: #2D3748;
        }
        .marks-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .marks-table th, .marks-table td {
            border: 1px solid #CBD5E0;
            padding: 5px 6px;
            text-align: center;
            font-size: 8.5pt;
        }
        .marks-table th {
            background-color: #EDF2F7;
            color: #2D3748;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8pt;
        }
        .marks-table td.subject-name {
            text-align: left;
            font-weight: bold;
            color: #2D3748;
        }
        .marks-table td.rank {
            font-style: italic;
            color: #4A5568;
        }
        .marks-table tr.total-row {
            background-color: #F7FAFC;
            font-weight: bold;
        }
        .summary-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .summary-grid td {
            vertical-align: top;
            width: 50%;
        }
        .summary-box {
            border: 1px solid #CBD5E0;
            background-color: #FFFFFF;
            border-radius: 4px;
            padding: 8px 10px;
            margin-right: 5px;
        }
        .summary-box.right {
            margin-right: 0;
            margin-left: 5px;
        }
        .summary-box h3 {
            margin: 0 0 6px 0;
            font-size: 9.5pt;
            color: #2B6CB0;
            border-bottom: 1px solid #E2E8F0;
            padding-bottom: 4px;
            text-transform: uppercase;
        }
        .summary-box table {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-box table td {
            padding: 3px 0;
            font-size: 8.5pt;
        }
        .badge-average {
            font-size: 13pt;
            font-weight: bold;
            color: #2B6CB0;
        }
        .badge-rank {
            font-size: 11pt;
            font-weight: bold;
            color: #D69E2E;
        }
        .signatures-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .signatures-table td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            font-size: 8.5pt;
            color: #4A5568;
        }
        .signature-space {
            height: 45px;
        }
        .watermark {
            color: #E2E8F0;
            font-size: 8pt;
            text-align: center;
            margin-top: 15px;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>
    @php
        $snap = $bulletin->snapshot;
        $isAnnuel = empty($bulletin->periode_id);
        $logoUrl = $bulletin->etablissement?->logo_url ?? ($snap['etablissement']['logo_url'] ?? null);
    @endphp

    <table class="header-table">
        <tr>
            @if(!empty($logoUrl))
                <td style="width: 62px; vertical-align: middle; padding-right: 10px;">
                    <img src="{{ $logoUrl }}" alt="Logo" style="width: 54px; height: 54px; object-fit: contain;">
                </td>
            @endif
            <td class="school-info">
                <h2>{{ $snap['etablissement']['nom'] ?? 'ÉTABLISSEMENT SCOLAIRE' }}</h2>
                <p>Code : {{ $snap['etablissement']['code'] ?? '-' }} | Email : {{ $snap['etablissement']['email'] ?? '-' }}</p>
                <p>RÉPUBLIQUE DU BÉNIN - MINISTÈRE DES ENSEIGNEMENTS SECONDAIRE, TECHNIQUE ET DE LA FORMATION PROFESSIONNELLE</p>
            </td>
            <td class="bulletin-title">
                <h1>{{ $isAnnuel ? 'BULLETIN ANNUEL' : 'BULLETIN DE NOTES' }}</h1>
                <div class="subtitle">
                    {{ $isAnnuel ? 'BILAN DE FIN D\'ANNÉE' : ($snap['periode']['libelle'] ?? 'Période') }}
                    - {{ $snap['annee_scolaire']['libelle'] ?? '' }}
                </div>
            </td>
        </tr>
    </table>

    <table class="student-card">
        <tr>
            <td><strong>Matricule :</strong> {{ $snap['eleve']['matricule'] ?? '-' }}</td>
            <td><strong>Nom & Prénoms :</strong> {{ $snap['eleve']['nom'] ?? '' }} {{ $snap['eleve']['prenoms'] ?? '' }}</td>
            <td><strong>Sexe :</strong> {{ ($snap['eleve']['sexe'] ?? '') === 'M' ? 'Masculin' : 'Féminin' }}</td>
        </tr>
        <tr>
            <td><strong>Classe :</strong> {{ $snap['classe']['libelle'] ?? '-' }}</td>
            <td><strong>Effectif :</strong> {{ $snap['effectif'] ?? '-' }} élèves</td>
            <td><strong>Né(e) le :</strong> {{ !empty($snap['eleve']['date_naissance']) ? \Carbon\Carbon::parse($snap['eleve']['date_naissance'])->format('d/m/Y') : '-' }}</td>
        </tr>
    </table>

    @if(!$isAnnuel)
        {{-- Tableau périodique des notes --}}
        <table class="marks-table">
            <thead>
                <tr>
                    <th style="width: 28%;">Matière</th>
                    <th style="width: 14%;">Moy. Interros</th>
                    <th style="width: 16%;">Devoirs (1 & 2)</th>
                    <th style="width: 12%;">Moy. /20</th>
                    <th style="width: 8%;">Coeff</th>
                    <th style="width: 10%;">Rang</th>
                    <th style="width: 12%;">Appréciation</th>
                </tr>
            </thead>
            <tbody>
                @foreach($snap['matieres'] as $m)
                    <tr>
                        <td class="subject-name">{{ $m['libelle'] }}</td>
                        <td>{{ $m['moyenne_interrogations'] !== null ? number_format($m['moyenne_interrogations'], 2, ',', ' ') : '-' }}</td>
                        <td>
                            @if(!empty($m['devoirs']))
                                {{ implode(' | ', array_map(fn($d) => number_format($d, 2, ',', ' '), $m['devoirs'])) }}
                            @else
                                -
                            @endif
                        </td>
                        <td><strong>{{ $m['moyenne'] !== null ? number_format($m['moyenne'], 2, ',', ' ') : '-' }}</strong></td>
                        <td>{{ $m['coefficient'] }}</td>
                        <td class="rank">{{ $m['rang'] ? $m['rang'].'e' : '-' }}</td>
                        <td style="font-size: 7.5pt;">{{ $m['appreciation'] ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        {{-- Tableau annuel par période --}}
        <table class="marks-table">
            <thead>
                <tr>
                    <th style="width: 40%;">Période</th>
                    <th style="width: 20%;">Coefficient</th>
                    <th style="width: 20%;">Moyenne Générale /20</th>
                    <th style="width: 20%;">Moyenne Pondérée</th>
                </tr>
            </thead>
            <tbody>
                @foreach($snap['periodes'] as $p)
                    <tr>
                        <td class="subject-name">{{ $p['libelle'] }}</td>
                        <td>{{ $p['coefficient'] }}</td>
                        <td><strong>{{ $p['moyenne_generale'] !== null ? number_format($p['moyenne_generale'], 2, ',', ' ') : '-' }}</strong></td>
                        <td>{{ $p['moyenne_generale'] !== null ? number_format($p['moyenne_generale'] * $p['coefficient'], 2, ',', ' ') : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="summary-grid">
        <tr>
            <td>
                <div class="summary-box">
                    <h3>Bilan Académique</h3>
                    <table>
                        <tr>
                            <td><strong>{{ $isAnnuel ? 'Moyenne Annuelle :' : 'Moyenne Générale :' }}</strong></td>
                            <td>
                                <span class="badge-average">
                                    {{ ($isAnnuel ? $snap['moyenne_annuelle'] : $snap['moyenne_generale']) !== null 
                                        ? number_format($isAnnuel ? $snap['moyenne_annuelle'] : $snap['moyenne_generale'], 2, ',', ' ') . ' / 20' 
                                        : 'Non calculée' }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Rang dans la classe :</strong></td>
                            <td>
                                <span class="badge-rank">
                                    {{ $snap['rang'] ? $snap['rang'].'e sur '.$snap['effectif'] : '-' }}
                                </span>
                            </td>
                        </tr>
                        @if(!empty($snap['statistiques']))
                            <tr>
                                <td>Moyenne de la classe :</td>
                                <td>{{ $snap['statistiques']['moyenne_classe'] !== null ? number_format($snap['statistiques']['moyenne_classe'], 2, ',', ' ').' / 20' : '-' }}</td>
                            </tr>
                            <tr>
                                <td>Plus forte / Plus faible :</td>
                                <td>
                                    {{ $snap['statistiques']['plus_forte_moyenne'] !== null ? number_format($snap['statistiques']['plus_forte_moyenne'], 2, ',', ' ') : '-' }}
                                    /
                                    {{ $snap['statistiques']['plus_faible_moyenne'] !== null ? number_format($snap['statistiques']['plus_faible_moyenne'], 2, ',', ' ') : '-' }}
                                </td>
                            </tr>
                        @endif
                        @if(!empty($bulletin->decision ?? $snap['decision']))
                            <tr>
                                <td><strong>Décision / Mention :</strong></td>
                                <td><strong>{{ $bulletin->decision ?? $snap['decision'] }}</strong></td>
                            </tr>
                        @endif
                    </table>
                </div>
            </td>
            <td>
                <div class="summary-box right">
                    <h3>Assiduité & Conduite</h3>
                    <table>
                        <tr>
                            <td>Absences totales :</td>
                            <td><strong>{{ $snap['absences']['nb_absences'] ?? 0 }}</strong></td>
                        </tr>
                        <tr>
                            <td>Absences justifiées :</td>
                            <td>{{ $snap['absences']['nb_absences_justifiees'] ?? 0 }}</td>
                        </tr>
                        <tr>
                            <td>Absences non justifiées :</td>
                            <td><strong style="color: #E53E3E;">{{ $snap['absences']['nb_absences_non_justifiees'] ?? 0 }}</strong></td>
                        </tr>
                        <tr>
                            <td>Retards constatés :</td>
                            <td>{{ $snap['absences']['nb_retards'] ?? 0 }} ({{ $snap['absences']['total_heures_minutes_retard'] ?? '0min' }})</td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <div class="summary-box" style="margin-bottom: 15px;">
        <h3>Appréciation Générale du Conseil des Professeurs</h3>
        <p style="margin: 4px 0; font-size: 9pt; min-height: 25px;">
            {{ $bulletin->appreciation_generale ?? $snap['appreciation_generale'] ?? 'Aucune appréciation enregistrée.' }}
        </p>
    </div>

    <table class="signatures-table">
        <tr>
            <td>
                <strong>Le Professeur Principal</strong>
                <div class="signature-space"></div>
                <span>Signature</span>
            </td>
            <td>
                <strong>Le Parent / Tuteur</strong>
                <div class="signature-space"></div>
                <span>Signature</span>
            </td>
            <td>
                <strong>Le Chef d'Établissement</strong>
                @php
                    $etabPdf = \App\Models\Etablissement::find($bulletin->etablissement_id);
                @endphp
                <div class="signature-space" style="position: relative; height: 54px; text-align: center;">
                    @if($etabPdf && $etabPdf->cachet_url)
                        <img src="{{ $etabPdf->cachet_url }}" alt="Cachet" style="max-height: 50px; max-width: 75px; vertical-align: middle; margin-right: 4px; opacity: 0.9;">
                    @endif
                    @if($etabPdf && $etabPdf->signature_url)
                        <img src="{{ $etabPdf->signature_url }}" alt="Signature" style="max-height: 46px; max-width: 90px; vertical-align: middle;">
                    @endif
                </div>
                <span>{{ ($etabPdf && $etabPdf->signataire_nom) ? $etabPdf->signataire_nom : 'Sceau et Signature' }}</span>
            </td>
        </tr>
    </table>

    @php
        $qrPayloadBulletin = 'SCOLARIS|BULLETIN|' . ($bulletin->id ?? 0)
            . '|' . ($snap['etablissement']['code'] ?? '')
            . '|' . ($snap['eleve']['matricule'] ?? '')
            . '|' . ($isAnnuel ? 'ANNUEL' : ($snap['periode']['libelle'] ?? ''))
            . '|' . ($snap['annee_scolaire']['libelle'] ?? '')
            . '|MOY:' . ($isAnnuel ? ($snap['moyenne_annuelle'] ?? '-') : ($snap['moyenne_generale'] ?? '-'))
            . '|SIG:' . substr(hash_hmac('sha256', 'bulletin:' . ($bulletin->id ?? 0) . ':' . ($snap['eleve']['matricule'] ?? ''), (string) config('app.key')), 0, 12);
        $qrCodeBulletin = app(\App\Services\QrCodeService::class)->genererDataUri($qrPayloadBulletin, 90);
    @endphp

    <table style="width: 100%; margin-top: 12px; border-top: 1px solid #CBD5E0; padding-top: 8px; border-collapse: collapse;">
        <tr>
            <td style="width: 72px; vertical-align: middle;">
                <img src="{{ $qrCodeBulletin }}" alt="QR Code" style="width: 64px; height: 64px;">
            </td>
            <td style="vertical-align: middle; font-size: 7.5pt; color: #4A5568; padding-left: 8px;">
                <strong style="color: #2329A8;">Authenticité & Traçabilité SCOLARIS</strong><br>
                Bulletin #{{ $bulletin->id ?? '-' }} • Matricule {{ $snap['eleve']['matricule'] ?? '-' }} • Émis le {{ now()->format('d/m/Y à H:i') }}<br>
                Empreinte numérique : {{ substr(hash_hmac('sha256', 'bulletin:' . ($bulletin->id ?? 0) . ':' . ($snap['eleve']['matricule'] ?? ''), (string) config('app.key')), 0, 12) }}
            </td>
        </tr>
    </table>
</body>
</html>
