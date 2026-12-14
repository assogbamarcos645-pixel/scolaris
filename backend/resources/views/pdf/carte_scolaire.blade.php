<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Carte Scolaire - {{ $document->numero }}</title>
    <style>
        @page {
            margin: 0;
            size: 85.6mm 54mm landscape;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #1e293b;
            margin: 0;
            padding: 0;
            background-color: #ffffff;
            font-size: 8px;
            -webkit-print-color-adjust: exact;
        }

        .card-page {
            width: 85.6mm;
            height: 54mm;
            box-sizing: border-box;
            padding: 3mm 4mm;
            position: relative;
            overflow: hidden;
        }

        .page-break {
            page-break-before: always;
        }

        .watermark {
            position: absolute;
            top: 30%;
            left: 10%;
            transform: rotate(-25deg);
            font-size: 26px;
            font-weight: bold;
            color: rgba(220, 38, 38, 0.35);
            border: 3px solid rgba(220, 38, 38, 0.35);
            padding: 2px 15px;
            letter-spacing: 4px;
            text-transform: uppercase;
            z-index: 999;
        }

        .recto-header {
            width: 100%;
            border-bottom: 1.5px solid #1e3a8a;
            padding-bottom: 1.5mm;
            margin-bottom: 2mm;
        }

        .school-name {
            font-size: 8.5px;
            font-weight: bold;
            color: #1e3a8a;
            text-transform: uppercase;
            white-space: nowrap;
            overflow: hidden;
        }

        .card-title {
            font-size: 7px;
            font-weight: bold;
            color: #dc2626;
            letter-spacing: 0.5px;
            text-align: right;
        }

        .recto-body {
            width: 100%;
        }

        .photo-col {
            width: 22mm;
            vertical-align: top;
        }

        .photo-img {
            width: 20mm;
            height: 26mm;
            object-fit: cover;
            border: 1px solid #94a3b8;
            border-radius: 2px;
        }

        .photo-placeholder {
            width: 20mm;
            height: 26mm;
            border: 1px dashed #94a3b8;
            border-radius: 2px;
            background-color: #f1f5f9;
            text-align: center;
            line-height: 26mm;
            font-size: 8px;
            color: #94a3b8;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .info-col {
            vertical-align: top;
            padding-left: 2.5mm;
        }

        .student-name {
            font-size: 9.5px;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 2mm;
            line-height: 1.1;
        }

        .data-row {
            margin-bottom: 1.2mm;
            font-size: 7.5px;
        }

        .data-label {
            color: #64748b;
            font-weight: bold;
            display: inline-block;
            width: 17mm;
        }

        .data-val {
            font-weight: bold;
            color: #1e293b;
        }

        .recto-footer {
            position: absolute;
            bottom: 2mm;
            left: 4mm;
            right: 4mm;
            border-top: 0.5px solid #e2e8f0;
            padding-top: 1mm;
            font-size: 6.5px;
            color: #64748b;
        }

        /* Verso */
        .verso-table {
            width: 100%;
            height: 48mm;
        }

        .verso-qr-col {
            width: 30mm;
            text-align: center;
            vertical-align: middle;
        }

        .verso-qr {
            width: 26mm;
            height: 26mm;
        }

        .verso-info-col {
            vertical-align: top;
            padding-left: 3mm;
            font-size: 6.8px;
            color: #334155;
            line-height: 1.35;
        }

        .verso-title {
            font-size: 8px;
            font-weight: bold;
            color: #1e3a8a;
            text-transform: uppercase;
            margin-bottom: 1.5mm;
        }

        .verso-signature {
            margin-top: 3mm;
            text-align: center;
            font-size: 6.5px;
            color: #64748b;
            border-top: 0.5px dashed #94a3b8;
            padding-top: 1mm;
        }
    </style>
</head>
<body>

    <!-- RECTO -->
    <div class="card-page">
        @if($document->statut->value === 'revoque')
            <div class="watermark">RÉVOQUÉ</div>
        @endif

        <table class="recto-header">
            <tr>
                @if(!empty($etablissement?->logo_url))
                    <td style="width: 9mm; vertical-align: middle; padding-right: 1.5mm;">
                        <img src="{{ $etablissement->logo_url }}" alt="Logo" style="width: 7.5mm; height: 7.5mm; object-fit: contain;">
                    </td>
                @endif
                <td style="width: {{ !empty($etablissement?->logo_url) ? '56%' : '65%' }}; vertical-align: middle;">
                    <div class="school-name">{{ $etablissement->nom ?? 'Établissement Scolaire' }}</div>
                </td>
                <td style="width: 35%;">
                    <div class="card-title">CARTE SCOLAIRE</div>
                </td>
            </tr>
        </table>

        <table class="recto-body">
            <tr>
                <td class="photo-col">
                    @if(!empty($photo))
                        <img src="{{ $photo }}" class="photo-img" alt="Photo">
                    @else
                        <div class="photo-placeholder">PHOTO</div>
                    @endif
                </td>
                <td class="info-col">
                    <div class="student-name">{{ strtoupper($eleve->nom) }} {{ $eleve->prenoms }}</div>
                    <div class="data-row"><span class="data-label">Matricule :</span><span class="data-val">{{ $eleve->matricule ?? '—' }}</span></div>
                    <div class="data-row"><span class="data-label">Classe :</span><span class="data-val">{{ $classe->libelle ?? '—' }}</span></div>
                    <div class="data-row"><span class="data-label">Année :</span><span class="data-val">{{ $anneeScolaire->libelle }}</span></div>
                    <div class="data-row"><span class="data-label">Né(e) le :</span><span class="data-val">{{ $eleve->date_naissance ? $eleve->date_naissance->format('d/m/Y') : '—' }}</span></div>
                </td>
            </tr>
        </table>

        <div class="recto-footer">
            <table style="width: 100%;">
                <tr>
                    <td style="text-align: left;">N° {{ $document->numero }}</td>
                    <td style="text-align: right;">Scolaris Système Officiel</td>
                </tr>
            </table>
        </div>
    </div>

    <!-- VERSO -->
    <div class="card-page page-break">
        @if($document->statut->value === 'revoque')
            <div class="watermark">RÉVOQUÉ</div>
        @endif

        <table class="verso-table">
            <tr>
                <td class="verso-qr-col">
                    <img src="{{ $qrCode }}" class="verso-qr" alt="QR Code"><br>
                    <span style="font-size: 5.5px; color: #64748b;">Scan pour vérifier</span>
                </td>
                <td class="verso-info-col">
                    <div class="verso-title">Conditions d'usage</div>
                    <div>• Cette carte est strictement personnelle et non cessible.</div>
                    <div>• Elle justifie de la qualité d'élève régulièrement inscrit au sein de l'établissement.</div>
                    <div>• Tout tiers trouvant cette carte est prié de la rapporter au secrétariat de l'établissement.</div>
                    
                    <div class="verso-signature">
                        <strong>Le Chef d'Établissement</strong><br>
                        Cachet & Signature
                    </div>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
