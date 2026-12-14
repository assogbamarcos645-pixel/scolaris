<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Situation financière - {{ $eleve->nom }} {{ $eleve->prenoms }}</title>
    <style>
        @page {
            margin: 1.5cm;
            size: a4 portrait;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1f2937;
            font-size: 11px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        .header-table {
            width: 100%;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .school-name {
            font-size: 16px;
            font-weight: bold;
            color: #1e3a8a;
            text-transform: uppercase;
        }

        .school-info {
            font-size: 9px;
            color: #4b5563;
        }

        .doc-title {
            text-align: right;
            font-size: 15px;
            font-weight: bold;
            color: #1e3a8a;
            letter-spacing: 1px;
        }

        .doc-date {
            text-align: right;
            font-size: 9px;
            color: #64748b;
        }

        .info-card {
            width: 100%;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            margin-bottom: 15px;
        }

        .info-card td {
            padding: 6px 12px;
            font-size: 11px;
        }

        .label {
            font-weight: bold;
            color: #475569;
            width: 20%;
        }

        .value {
            color: #0f172a;
            width: 30%;
        }

        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .table-data th {
            background-color: #1e3a8a;
            color: #ffffff;
            font-weight: bold;
            padding: 7px 8px;
            text-align: left;
            font-size: 10px;
        }

        .table-data td {
            border: 1px solid #e2e8f0;
            padding: 7px 8px;
            font-size: 10px;
        }

        .table-data tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .totaux-row td {
            background-color: #eff6ff !important;
            font-weight: bold;
            font-size: 11px;
            color: #1e3a8a;
            border-top: 2px solid #1e3a8a;
        }

        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge-a_jour {
            background-color: #dcfce7;
            color: #15803d;
        }

        .badge-partiel {
            background-color: #fef9c3;
            color: #a16207;
        }

        .badge-impaye {
            background-color: #fee2e2;
            color: #b91c1c;
        }

        .alert-box {
            padding: 10px 15px;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 11px;
        }

        .alert-ok {
            background-color: #ecfdf5;
            border-left: 4px solid #10b981;
            color: #065f46;
        }

        .alert-warning {
            background-color: #fffbeb;
            border-left: 4px solid #f59e0b;
            color: #92400e;
        }

        .signatures {
            width: 100%;
            margin-top: 30px;
        }

        .signatures td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }

        .signature-line {
            border-top: 1px dashed #94a3b8;
            margin: 45px 30px 0 30px;
            padding-top: 5px;
            font-size: 9px;
            color: #64748b;
        }
    </style>
</head>
<body>

    <table class="header-table">
        <tr>
            @if(!empty($etablissement?->logo_url))
                <td style="width: 58px; vertical-align: middle; padding-right: 10px;">
                    <img src="{{ $etablissement->logo_url }}" alt="Logo" style="width: 48px; height: 48px; object-fit: contain;">
                </td>
            @endif
            <td style="width: {{ !empty($etablissement?->logo_url) ? '50%' : '60%' }}; vertical-align: top;">
                <div class="school-name">{{ $etablissement->nom ?? 'Établissement Scolaire' }}</div>
                <div class="school-info">
                    @if(!empty($etablissement->adresse))
                        {{ $etablissement->adresse }}<br>
                    @endif
                    @if(!empty($etablissement->telephone))
                        Tél : {{ $etablissement->telephone }}
                    @endif
                    @if(!empty($etablissement->email))
                        | Email : {{ $etablissement->email }}
                    @endif
                </div>
            </td>
            <td style="width: 40%; vertical-align: top;">
                <div class="doc-title">ÉTAT FINANCIER ÉLÈVE</div>
                <div class="doc-date">Date d'édition : {{ now()->format('d/m/Y') }}</div>
                <div class="doc-date">Année scolaire : {{ $situation['annee_scolaire']['libelle'] ?? '—' }}</div>
            </td>
        </tr>
    </table>

    <table class="info-card">
        <tr>
            <td class="label">Élève :</td>
            <td class="value"><strong>{{ $eleve->nom }} {{ $eleve->prenoms }}</strong></td>
            <td class="label">Matricule :</td>
            <td class="value"><strong>{{ $eleve->matricule ?? '—' }}</strong></td>
        </tr>
        <tr>
            <td class="label">Classe :</td>
            <td class="value">{{ $situation['classe']['libelle'] ?? 'Non inscrit' }}</td>
            <td class="label">Statut général :</td>
            <td class="value">
                <span class="badge badge-{{ $situation['totaux']['statut'] }}">
                    {{ str_replace('_', ' ', $situation['totaux']['statut']) }}
                </span>
            </td>
        </tr>
    </table>

    @if($situation['totaux']['statut'] === 'a_jour')
        <div class="alert-box alert-ok">
            <strong>Situation régulière :</strong> L'élève est entièrement à jour de ses contributions scolaires à ce jour.
        </div>
    @elseif($situation['totaux']['total_retard'] > 0)
        <div class="alert-box alert-warning">
            <strong>Attention :</strong> L'élève présente un montant en retard de <strong>{{ number_format($situation['totaux']['total_retard'], 0, ',', ' ') }} FCFA</strong> sur les échéances déjà échues.
        </div>
    @endif

    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 30%;">Désignation du frais</th>
                <th style="width: 14%; text-align: right;">Montant dû</th>
                <th style="width: 14%; text-align: right;">Remises</th>
                <th style="width: 14%; text-align: right;">Total payé</th>
                <th style="width: 14%; text-align: right;">Solde</th>
                <th style="width: 14%; text-align: center;">Statut</th>
            </tr>
        </thead>
        <tbody>
            @forelse($situation['frais'] as $f)
                <tr>
                    <td>
                        <strong>{{ $f['libelle'] }}</strong>
                        @if($f['montant_retard'] > 0)
                            <br><small style="color: #dc2626;">Dont en retard : {{ number_format($f['montant_retard'], 0, ',', ' ') }} FCFA</small>
                        @endif
                    </td>
                    <td style="text-align: right;">{{ number_format($f['montant_du'], 0, ',', ' ') }}</td>
                    <td style="text-align: right;">{{ number_format($f['remises'], 0, ',', ' ') }}</td>
                    <td style="text-align: right;">{{ number_format($f['total_paye'], 0, ',', ' ') }}</td>
                    <td style="text-align: right; font-weight: bold; color: {{ $f['solde'] > 0 ? '#b91c1c' : '#15803d' }};">
                        {{ number_format($f['solde'], 0, ',', ' ') }}
                    </td>
                    <td style="text-align: center;">
                        <span class="badge badge-{{ $f['statut'] }}">
                            {{ str_replace('_', ' ', $f['statut']) }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: #64748b;">Aucun frais scolaire paramétré.</td>
                </tr>
            @endforelse
            <tr class="totaux-row">
                <td>TOTAUX GÉNÉRAUX (FCFA)</td>
                <td style="text-align: right;">{{ number_format($situation['totaux']['total_du'], 0, ',', ' ') }}</td>
                <td style="text-align: right;">{{ number_format($situation['totaux']['total_remises'], 0, ',', ' ') }}</td>
                <td style="text-align: right;">{{ number_format($situation['totaux']['total_paye'], 0, ',', ' ') }}</td>
                <td style="text-align: right;">{{ number_format($situation['totaux']['total_solde'], 0, ',', ' ') }}</td>
                <td style="text-align: center;">
                    <span class="badge badge-{{ $situation['totaux']['statut'] }}">
                        {{ str_replace('_', ' ', $situation['totaux']['statut']) }}
                    </span>
                </td>
            </tr>
        </tbody>
    </table>

    @php
        $sigSit = substr(hash_hmac('sha256', 'situation:' . $eleve->id . ':' . ($situation['totaux']['total_solde'] ?? 0), (string) config('app.key')), 0, 12);
        $qrPayloadSit = 'SCOLARIS|ETAT_FINANCIER|' . ($etablissement->code ?? '')
            . '|' . ($eleve->matricule ?? '')
            . '|DU:' . ($situation['totaux']['total_du'] ?? 0)
            . '|PAYE:' . ($situation['totaux']['total_paye'] ?? 0)
            . '|SOLDE:' . ($situation['totaux']['total_solde'] ?? 0)
            . '|SIG:' . $sigSit;
        $qrCodeSit = app(\App\Services\QrCodeService::class)->genererDataUri($qrPayloadSit, 85);
    @endphp

    <table class="signatures">
        <tr>
            <td style="width: 38%;">
                <strong>Le Parent / Tuteur</strong>
                <div class="signature-line">Signature pour prise de connaissance</div>
            </td>
            <td style="width: 24%; text-align: center; vertical-align: middle;">
                <img src="{{ $qrCodeSit }}" alt="QR Code" style="width: 64px; height: 64px;">
                <div style="font-size: 7.5px; color: #64748b; margin-top: 2px;">Code {{ $sigSit }}</div>
            </td>
            <td style="width: 38%;">
                <strong>La Direction / L'Intendance</strong>
                <div class="signature-line">Signature & Cachet officiel de l'école</div>
            </td>
        </tr>
    </table>

</body>
</html>
