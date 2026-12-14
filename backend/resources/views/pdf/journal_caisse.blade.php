<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Journal de Caisse</title>
    <style>
        @page {
            margin: 1.2cm;
            size: a4 landscape;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1f2937;
            font-size: 10px;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }

        .header-table {
            width: 100%;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .school-name {
            font-size: 15px;
            font-weight: bold;
            color: #1e3a8a;
            text-transform: uppercase;
        }

        .school-info {
            font-size: 8.5px;
            color: #4b5563;
        }

        .doc-title {
            text-align: right;
            font-size: 14px;
            font-weight: bold;
            color: #1e3a8a;
            letter-spacing: 1px;
        }

        .doc-period {
            text-align: right;
            font-size: 10px;
            font-weight: bold;
            color: #dc2626;
        }

        .doc-date {
            text-align: right;
            font-size: 8.5px;
            color: #64748b;
        }

        .recap-table {
            width: 100%;
            margin-bottom: 12px;
            border-collapse: collapse;
        }

        .recap-card {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            border-radius: 4px;
            padding: 6px 10px;
            text-align: center;
        }

        .recap-label {
            font-size: 9px;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
        }

        .recap-value {
            font-size: 13px;
            font-weight: bold;
            color: #1e3a8a;
            margin-top: 2px;
        }

        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .table-data th {
            background-color: #1e3a8a;
            color: #ffffff;
            font-weight: bold;
            padding: 6px 8px;
            text-align: left;
            font-size: 9px;
        }

        .table-data td {
            border: 1px solid #e2e8f0;
            padding: 5px 8px;
            font-size: 9px;
        }

        .day-header td {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #334155;
            padding: 5px 8px;
        }

        .totaux-row td {
            background-color: #eff6ff;
            font-weight: bold;
            font-size: 11px;
            color: #1e3a8a;
            border-top: 2px solid #1e3a8a;
        }

        .signatures {
            width: 100%;
            margin-top: 20px;
        }

        .signatures td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }

        .signature-line {
            border-top: 1px dashed #94a3b8;
            margin: 35px 50px 0 50px;
            padding-top: 4px;
            font-size: 8.5px;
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
            <td style="width: {{ !empty($etablissement?->logo_url) ? '42%' : '50%' }}; vertical-align: top;">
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
            <td style="width: 50%; vertical-align: top;">
                <div class="doc-title">JOURNAL GÉNÉRAL DE CAISSE</div>
                <div class="doc-period">Période du {{ \Carbon\Carbon::parse($journal['periode']['date_debut'])->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($journal['periode']['date_fin'])->format('d/m/Y') }}</div>
                <div class="doc-date">Date d'édition : {{ now()->format('d/m/Y H:i') }} | Mode filtré : {{ $journal['periode']['mode_filtre'] ? strtoupper($journal['periode']['mode_filtre']) : 'TOUS' }}</div>
            </td>
        </tr>
    </table>

    <table class="recap-table">
        <tr>
            <td style="width: 25%; padding-right: 5px;">
                <div class="recap-card">
                    <div class="recap-label">Total Général Encaissé</div>
                    <div class="recap-value">{{ number_format($journal['total_encaisse'], 0, ',', ' ') }} FCFA</div>
                </div>
            </td>
            <td style="width: 20%; padding: 0 4px;">
                <div class="recap-card">
                    <div class="recap-label">Espèces</div>
                    <div class="recap-value" style="font-size: 11px;">{{ number_format($journal['totaux_par_mode']['especes'], 0, ',', ' ') }} FCFA</div>
                </div>
            </td>
            <td style="width: 20%; padding: 0 4px;">
                <div class="recap-card">
                    <div class="recap-label">Mobile Money</div>
                    <div class="recap-value" style="font-size: 11px;">{{ number_format($journal['totaux_par_mode']['mobile_money'], 0, ',', ' ') }} FCFA</div>
                </div>
            </td>
            <td style="width: 20%; padding: 0 4px;">
                <div class="recap-card">
                    <div class="recap-label">Virements / Chèques</div>
                    <div class="recap-value" style="font-size: 11px;">{{ number_format($journal['totaux_par_mode']['virement'] + $journal['totaux_par_mode']['cheque'], 0, ',', ' ') }} FCFA</div>
                </div>
            </td>
            <td style="width: 15%; padding-left: 5px;">
                <div class="recap-card" style="border-color: #fca5a5; background-color: #fef2f2;">
                    <div class="recap-label" style="color: #991b1b;">Annulations</div>
                    <div class="recap-value" style="font-size: 11px; color: #dc2626;">{{ $journal['nombre_annulations'] }} ({{ number_format($journal['montant_annulations'], 0, ',', ' ') }} F)</div>
                </div>
            </td>
        </tr>
    </table>

    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 10%;">Date</th>
                <th style="width: 13%;">N° Reçu</th>
                <th style="width: 22%;">Élève</th>
                <th style="width: 20%;">Frais / Échéance</th>
                <th style="width: 12%;">Mode</th>
                <th style="width: 13%; text-align: right;">Montant (FCFA)</th>
                <th style="width: 10%;">Caissier</th>
            </tr>
        </thead>
        <tbody>
            @php $aDesLignes = false; @endphp
            @foreach($journal['jours'] as $jour)
                @php $aDesLignes = true; @endphp
                <tr class="day-header">
                    <td colspan="5">
                        <strong>{{ \Carbon\Carbon::parse($jour['date'])->format('d/m/Y') }}</strong>
                        (Espèces: {{ number_format($jour['par_mode']['especes'], 0, ',', ' ') }} | MM: {{ number_format($jour['par_mode']['mobile_money'], 0, ',', ' ') }} | Vir/Chq: {{ number_format($jour['par_mode']['virement'] + $jour['par_mode']['cheque'], 0, ',', ' ') }})
                    </td>
                    <td style="text-align: right;">
                        <strong>{{ number_format($jour['total'], 0, ',', ' ') }}</strong>
                    </td>
                    <td></td>
                </tr>
                @foreach($jour['paiements'] as $p)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($p['date_paiement'])->format('d/m/Y') }}</td>
                        <td><strong>{{ $p['numero_recu'] }}</strong></td>
                        <td>{{ $p['eleve']['nom_complet'] }} <small style="color: #64748b;">({{ $p['eleve']['matricule'] ?? '—' }})</small></td>
                        <td>
                            {{ $p['frais'] }}
                            @if(!empty($p['echeance']))
                                <small style="color: #64748b;">- {{ $p['echeance'] }}</small>
                            @endif
                        </td>
                        <td>
                            {{ strtoupper($p['mode']) }}
                            @if(!empty($p['reference']))
                                <br><small style="color: #64748b;">{{ $p['reference'] }}</small>
                            @endif
                        </td>
                        <td style="text-align: right; font-weight: bold;">
                            {{ number_format($p['montant'], 0, ',', ' ') }}
                        </td>
                        <td>{{ $p['recu_par'] ?? '—' }}</td>
                    </tr>
                @endforeach
            @endforeach

            @if(!$aDesLignes)
                <tr>
                    <td colspan="7" style="text-align: center; color: #64748b; padding: 15px;">
                        Aucun encaissement validé sur cette période.
                    </td>
                </tr>
            @endif

            <tr class="totaux-row">
                <td colspan="5" style="text-align: right;">TOTAL GÉNÉRAL ENCAISSÉ :</td>
                <td style="text-align: right;">{{ number_format($journal['total_encaisse'], 0, ',', ' ') }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    @php
        $sigJournal = substr(hash_hmac('sha256', 'journal:' . ($etablissement->code ?? '') . ':' . ($journal['periode']['date_debut'] ?? '') . ':' . ($journal['total_encaisse'] ?? 0), (string) config('app.key')), 0, 12);
        $qrPayloadJournal = 'SCOLARIS|JOURNAL_CAISSE|' . ($etablissement->code ?? '')
            . '|' . ($journal['periode']['date_debut'] ?? '') . '_' . ($journal['periode']['date_fin'] ?? '')
            . '|TOTAL:' . ($journal['total_encaisse'] ?? 0) . 'FCFA'
            . '|SIG:' . $sigJournal;
        $qrCodeJournal = app(\App\Services\QrCodeService::class)->genererDataUri($qrPayloadJournal, 85);
    @endphp

    <table class="signatures">
        <tr>
            <td style="width: 38%;">
                <strong>Le Caissier / L'Économe</strong>
                <div class="signature-line">Nom, Date & Signature</div>
            </td>
            <td style="width: 24%; text-align: center; vertical-align: middle;">
                <img src="{{ $qrCodeJournal }}" alt="QR Code" style="width: 64px; height: 64px;">
                <div style="font-size: 7.5px; color: #64748b; margin-top: 2px;">Réf. {{ $sigJournal }}</div>
            </td>
            <td style="width: 38%;">
                <strong>Le Directeur / L'Ordonnateur</strong>
                <div class="signature-line">Visa & Cachet de l'Établissement</div>
            </td>
        </tr>
    </table>

</body>
</html>
