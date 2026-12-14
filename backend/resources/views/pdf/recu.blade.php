<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Reçu de paiement - {{ $paiement->numero_recu }}</title>
    <style>
        @page {
            margin: 1.2cm;
            size: a5 landscape;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1f2937;
            font-size: 11px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        .watermark {
            position: fixed;
            top: 25%;
            left: 25%;
            transform: rotate(-30deg);
            font-size: 72px;
            font-weight: bold;
            color: rgba(239, 68, 68, 0.22);
            border: 6px solid rgba(239, 68, 68, 0.22);
            padding: 10px 40px;
            letter-spacing: 12px;
            text-transform: uppercase;
            z-index: 1000;
        }

        .header-table {
            width: 100%;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .school-name {
            font-size: 15px;
            font-weight: bold;
            color: #1e3a8a;
            text-transform: uppercase;
            margin-bottom: 2px;
        }

        .school-info {
            font-size: 9px;
            color: #4b5563;
        }

        .receipt-badge {
            text-align: right;
        }

        .receipt-title {
            font-size: 16px;
            font-weight: bold;
            color: #1e3a8a;
            letter-spacing: 1px;
        }

        .receipt-number {
            font-size: 12px;
            font-weight: bold;
            color: #dc2626;
            margin-top: 2px;
        }

        .receipt-date {
            font-size: 9px;
            color: #4b5563;
        }

        .info-card {
            width: 100%;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            margin-bottom: 12px;
        }

        .info-card td {
            padding: 5px 10px;
            vertical-align: top;
        }

        .info-label {
            font-weight: bold;
            color: #475569;
            width: 18%;
        }

        .info-value {
            color: #0f172a;
            width: 32%;
        }

        .payment-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .payment-table th {
            background-color: #1e3a8a;
            color: #ffffff;
            font-weight: bold;
            padding: 6px 10px;
            text-align: left;
            font-size: 10px;
        }

        .payment-table td {
            border: 1px solid #e2e8f0;
            padding: 8px 10px;
            font-size: 11px;
        }

        .amount-row td {
            background-color: #eff6ff;
            font-weight: bold;
            font-size: 12px;
            color: #1e3a8a;
        }

        .amount-in-words-box {
            background-color: #f1f5f9;
            border-left: 3px solid #2563eb;
            padding: 6px 10px;
            margin-bottom: 12px;
            font-style: italic;
        }

        .signatures-table {
            width: 100%;
            margin-top: 15px;
        }

        .signatures-table td {
            width: 50%;
            vertical-align: top;
            text-align: center;
        }

        .signature-box {
            border-top: 1px dashed #94a3b8;
            margin: 35px 25px 0 25px;
            padding-top: 4px;
            font-size: 9px;
            color: #64748b;
        }

        .status-tag {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
        }

        .status-valide {
            background-color: #dcfce7;
            color: #15803d;
        }

        .status-annule {
            background-color: #fee2e2;
            color: #b91c1c;
        }
    </style>
</head>
<body>

    @if($paiement->statut->value === 'annule')
        <div class="watermark">ANNULÉ</div>
    @endif

    <table class="header-table">
        <tr>
            @if(!empty($paiement->etablissement?->logo_url))
                <td style="width: 58px; vertical-align: middle; padding-right: 10px;">
                    <img src="{{ $paiement->etablissement->logo_url }}" alt="Logo" style="width: 48px; height: 48px; object-fit: contain;">
                </td>
            @endif
            <td style="width: {{ !empty($paiement->etablissement?->logo_url) ? '50%' : '60%' }}; vertical-align: middle;">
                <div class="school-name">{{ $paiement->etablissement->nom ?? 'Établissement Scolaire' }}</div>
                <div class="school-info">
                    @if(!empty($paiement->etablissement->adresse))
                        {{ $paiement->etablissement->adresse }}<br>
                    @endif
                    @if(!empty($paiement->etablissement->telephone))
                        Tél : {{ $paiement->etablissement->telephone }}
                    @endif
                    @if(!empty($paiement->etablissement->email))
                        | Email : {{ $paiement->etablissement->email }}
                    @endif
                </div>
            </td>
            <td class="receipt-badge" style="width: 40%; vertical-align: middle;">
                <div class="receipt-title">REÇU DE PAIEMENT</div>
                <div class="receipt-number">N° {{ $paiement->numero_recu }}</div>
                <div class="receipt-date">Date : {{ $paiement->date_paiement ? $paiement->date_paiement->format('d/m/Y') : now()->format('d/m/Y') }}</div>
                <div style="margin-top: 3px;">
                    <span class="status-tag {{ $paiement->statut->value === 'valide' ? 'status-valide' : 'status-annule' }}">
                        {{ strtoupper($paiement->statut->value) }}
                    </span>
                </div>
            </td>
        </tr>
    </table>

    <table class="info-card">
        <tr>
            <td class="info-label">Élève :</td>
            <td class="info-value"><strong>{{ $paiement->eleve->nom }} {{ $paiement->eleve->prenoms ?? $paiement->eleve->prenom }}</strong></td>
            <td class="info-label">Matricule :</td>
            <td class="info-value"><strong>{{ $paiement->eleve->matricule ?? '—' }}</strong></td>
        </tr>
        <tr>
            <td class="info-label">Classe :</td>
            <td class="info-value">{{ $classe->libelle ?? '—' }}</td>
            <td class="info-label">Année scolaire :</td>
            <td class="info-value">{{ $paiement->anneeScolaire->libelle ?? '—' }}</td>
        </tr>
    </table>

    <table class="payment-table">
        <thead>
            <tr>
                <th style="width: 45%;">Désignation des frais</th>
                <th style="width: 25%;">Mode de règlement</th>
                <th style="width: 30%; text-align: right;">Montant réglé</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>{{ $paiement->frais->libelle }}</strong>
                    @if($paiement->echeance)
                        <br><small style="color: #64748b;">Échéance : {{ $paiement->echeance->libelle }}</small>
                    @endif
                </td>
                <td>
                    @php
                        $modes = [
                            'especes' => 'Espèces',
                            'mobile_money' => 'Mobile Money',
                            'virement' => 'Virement bancaire',
                            'cheque' => 'Chèque',
                        ];
                        $modeLibelle = $modes[$paiement->mode->value] ?? $paiement->mode->value;
                    @endphp
                    {{ $modeLibelle }}
                    @if(!empty($paiement->reference))
                        <br><small style="color: #64748b;">Réf : {{ $paiement->reference }}</small>
                    @endif
                </td>
                <td style="text-align: right; font-weight: bold; font-size: 13px;">
                    {{ number_format($paiement->montant, 0, ',', ' ') }} FCFA
                </td>
            </tr>
            <tr class="amount-row">
                <td colspan="2" style="text-align: right;">Solde restant dû sur ce frais après ce règlement :</td>
                <td style="text-align: right;">
                    {{ number_format($soldeRestant, 0, ',', ' ') }} FCFA
                </td>
            </tr>
        </tbody>
    </table>

    <div class="amount-in-words-box">
        <strong>Arrêté le présent reçu à la somme de :</strong> {{ $montantEnLettres }}
    </div>

    @if($paiement->statut->value === 'annule' && !empty($paiement->motif_annulation))
        <div style="background-color: #fee2e2; border-left: 3px solid #dc2626; padding: 5px 10px; margin-bottom: 10px; color: #991b1b; font-size: 10px;">
            <strong>Motif de l'annulation :</strong> {{ $paiement->motif_annulation }} (le {{ $paiement->annule_le ? $paiement->annule_le->format('d/m/Y H:i') : '' }})
        </div>
    @endif

    @php
        $sigRecu = substr(hash_hmac('sha256', 'recu:' . $paiement->numero_recu . ':' . $paiement->montant, (string) config('app.key')), 0, 12);
        $qrPayloadRecu = 'SCOLARIS|RECU|' . $paiement->numero_recu
            . '|' . ($paiement->etablissement->code ?? '')
            . '|' . ($paiement->eleve->matricule ?? '')
            . '|' . $paiement->montant . 'FCFA'
            . '|' . ($paiement->date_paiement ? $paiement->date_paiement->format('Y-m-d') : '')
            . '|SIG:' . $sigRecu;
        $qrCodeRecu = app(\App\Services\QrCodeService::class)->genererDataUri($qrPayloadRecu, 80);
    @endphp

    <table class="signatures-table">
        <tr>
            <td style="width: 38%;">
                <strong>Reçu par :</strong> {{ $paiement->recuPar->name ?? 'La Caisse' }}
                <div class="signature-box">Signature & Cachet de l'Établissement</div>
            </td>
            <td style="width: 24%; text-align: center; vertical-align: middle;">
                <img src="{{ $qrCodeRecu }}" alt="QR Code" style="width: 58px; height: 58px;">
                <div style="font-size: 7px; color: #64748b; margin-top: 2px;">Réf. {{ $sigRecu }}</div>
            </td>
            <td style="width: 38%;">
                <strong>Le Parent / Payeur</strong>
                <div class="signature-box">Signature de la personne ayant effectué le versement</div>
            </td>
        </tr>
    </table>

</body>
</html>
