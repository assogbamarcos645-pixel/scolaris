<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Attestation d'Inscription - {{ $document->numero }}</title>
    <style>
        @page {
            margin: 2cm 2cm 1.5cm 2cm;
            size: a4 portrait;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            color: #111827;
            font-size: 13px;
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }

        .watermark {
            position: fixed;
            top: 35%;
            left: 20%;
            transform: rotate(-35deg);
            font-size: 72px;
            font-weight: bold;
            color: rgba(220, 38, 38, 0.2);
            border: 6px solid rgba(220, 38, 38, 0.2);
            padding: 10px 40px;
            letter-spacing: 12px;
            text-transform: uppercase;
            z-index: 9999;
        }

        .header-table {
            width: 100%;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 12px;
            margin-bottom: 30px;
        }

        .school-title {
            font-size: 17px;
            font-weight: bold;
            color: #1e3a8a;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .school-sub {
            font-size: 10px;
            color: #4b5563;
            font-family: Arial, sans-serif;
        }

        .doc-badge {
            text-align: right;
            font-family: Arial, sans-serif;
        }

        .doc-ref {
            font-size: 12px;
            font-weight: bold;
            color: #dc2626;
        }

        .doc-date {
            font-size: 10px;
            color: #4b5563;
        }

        .main-title {
            text-align: center;
            font-size: 24px;
            font-weight: bold;
            color: #1e3a8a;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin: 30px 0 35px 0;
            text-decoration: underline;
        }

        .content-body {
            font-size: 14px;
            text-align: justify;
            line-height: 2;
            margin-bottom: 30px;
        }

        .highlight {
            font-weight: bold;
            color: #111827;
        }

        .footer-table {
            width: 100%;
            margin-top: 40px;
        }

        .signature-col {
            width: 60%;
            text-align: center;
            vertical-align: top;
        }

        .qr-col {
            width: 40%;
            text-align: right;
            vertical-align: top;
        }

        .qr-box {
            display: inline-block;
            text-align: center;
            font-family: Arial, sans-serif;
            font-size: 8px;
            color: #64748b;
        }

        .qr-img {
            width: 100px;
            height: 100px;
            margin-bottom: 4px;
        }

        .signature-box {
            margin-top: 50px;
            font-size: 11px;
            color: #64748b;
            font-style: italic;
        }
    </style>
</head>
<body>

    @if($document->statut->value === 'revoque')
        <div class="watermark">RÉVOQUÉ</div>
    @endif

    <table class="header-table">
        <tr>
            @if(!empty($etablissement?->logo_url))
                <td style="width: 66px; vertical-align: middle; padding-right: 10px;">
                    <img src="{{ $etablissement->logo_url }}" alt="Logo" style="width: 56px; height: 56px; object-fit: contain;">
                </td>
            @endif
            <td style="width: {{ !empty($etablissement?->logo_url) ? '55%' : '65%' }}; vertical-align: middle;">
                <div class="school-title">{{ $etablissement->nom ?? 'Établissement Scolaire' }}</div>
                <div class="school-sub">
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
            <td class="doc-badge" style="width: 35%;">
                <div class="doc-ref">N° {{ $document->numero }}</div>
                <div class="doc-date">Année scolaire : {{ $anneeScolaire->libelle }}</div>
                <div class="doc-date">Date : {{ $document->emis_le->format('d/m/Y') }}</div>
            </td>
        </tr>
    </table>

    <div class="main-title">ATTESTATION D'INSCRIPTION</div>

    <div class="content-body">
        Je soussigné, Chef de l'établissement <span class="highlight">{{ $etablissement->nom }}</span>,
        atteste par la présente que l'élève :
        <br><br>
        Nom et Prénoms : <span class="highlight">{{ strtoupper($eleve->nom) }} {{ $eleve->prenoms }}</span><br>
        Né(e) le : <span class="highlight">{{ $eleve->date_naissance ? $eleve->date_naissance->format('d/m/Y') : '—' }}</span>
        à <span class="highlight">{{ $eleve->lieu_naissance ?? '—' }}</span><br>
        Matricule : <span class="highlight">{{ $eleve->matricule ?? '—' }}</span><br>
        <br>
        est dûment inscrit(e) sur les registres scolaires de notre établissement pour l'année scolaire
        <span class="highlight">{{ $anneeScolaire->libelle }}</span> dans la classe de
        <span class="highlight">{{ $classe->libelle ?? '—' }}</span>.
        <br><br>
        En foi de quoi, la présente attestation d'inscription lui est délivrée pour faire valoir auprès de toutes administrations ou organismes intéressés.
    </div>

    <table class="footer-table">
        <tr>
            <td class="signature-col">
                <div>Fait à {{ $etablissement->ville ?? 'Cotonou' }}, le {{ $document->emis_le->format('d/m/Y') }}</div>
                <div style="font-weight: bold; margin-top: 5px;">Le Chef d'Établissement</div>
                <div class="signature-box">Signature & Cachet officiel</div>
            </td>
            <td class="qr-col">
                <div class="qr-box">
                    <img src="{{ $qrCode }}" class="qr-img" alt="QR Code"><br>
                    <span>Vérification d'authenticité</span>
                </div>
            </td>
        </tr>
    </table>

</body>
</html>
