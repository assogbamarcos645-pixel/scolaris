<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Planche Cartes Scolaires - {{ $classe->libelle }}</title>
    <style>
        @page { margin: 10mm; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 8pt;
            color: #181b2e;
            margin: 0;
            padding: 0;
        }
        .sheet-header {
            font-size: 9pt;
            color: #5a607a;
            margin-bottom: 8px;
            border-bottom: 1px solid #e5d8d0;
            padding-bottom: 4px;
        }
        table.grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6mm 5mm;
        }
        td.card-cell {
            width: 50%;
            vertical-align: top;
            border: 1px dashed #94a3b8;
            border-radius: 6px;
            padding: 0;
            background: #ffffff;
        }
        .card-top {
            background: #2329A8;
            color: #ffffff;
            padding: 6px 8px;
            border-bottom: 2px solid #FF6624;
        }
        .card-top-table { width: 100%; border-collapse: collapse; }
        .school-name { font-size: 8.5pt; font-weight: bold; text-transform: uppercase; }
        .card-sub { font-size: 6.8pt; color: #EE9B29; }
        .card-body { padding: 7px 8px; }
        .body-table { width: 100%; border-collapse: collapse; }
        .photo-box {
            width: 48px;
            height: 58px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            text-align: center;
            vertical-align: middle;
            background: #faf6f3;
            font-weight: bold;
            color: #2329A8;
            font-size: 13pt;
        }
        .info-line { margin: 2px 0; font-size: 7.5pt; }
        .label { color: #5a607a; font-size: 6.8pt; }
        .matricule { font-weight: bold; color: #2329A8; font-size: 8pt; }
        .card-footer {
            background: #faf6f3;
            border-top: 1px solid #ece3dd;
            padding: 4px 8px;
            font-size: 6.5pt;
            color: #5a607a;
        }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
    @php
        $qrService = app(\App\Services\QrCodeService::class);
        $pages = $eleves->chunk(8);
    @endphp

    @forelse($pages as $pageIndex => $pageEleves)
        <div class="sheet-header">
            <strong>{{ $etablissement->nom }}</strong> — Planche de cartes scolaires · Classe {{ $classe->libelle }} · Année {{ $annee?->libelle ?? '-' }} (Page {{ $pageIndex + 1 }}/{{ $pages->count() }})
        </div>

        <table class="grid">
            @foreach($pageEleves->chunk(2) as $pair)
                <tr>
                    @foreach($pair as $eleve)
                        @php
                            $photo = $eleve->photoDataUri();
                            $qrPayload = 'SCOLARIS|CARTE|' . $etablissement->code . '|' . $eleve->matricule . '|' . ($annee?->libelle ?? '');
                            $qrUri = $qrService->genererDataUri($qrPayload, 70);
                        @endphp
                        <td class="card-cell">
                            <div class="card-top">
                                <table class="card-top-table">
                                    <tr>
                                        @if($etablissement->logo_url)
                                            <td style="width: 24px; vertical-align: middle;">
                                                <img src="{{ $etablissement->logo_url }}" alt="Logo" style="width: 20px; height: 20px; object-fit: contain; background: #fff; border-radius: 3px; padding: 1px;">
                                            </td>
                                        @endif
                                        <td style="vertical-align: middle;">
                                            <div class="school-name">{{ $etablissement->nom }}</div>
                                            <div class="card-sub">CARTE D'IDENTITÉ SCOLAIRE · {{ $annee?->libelle ?? '-' }}</div>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            <div class="card-body">
                                <table class="body-table">
                                    <tr>
                                        <td style="width: 54px; vertical-align: top;">
                                            <div class="photo-box">
                                                @if($photo)
                                                    <img src="{{ $photo }}" alt="Photo" style="width: 48px; height: 58px; object-fit: cover; border-radius: 3px;">
                                                @else
                                                    <div style="padding-top: 18px;">{{ mb_substr($eleve->prenoms, 0, 1) }}{{ mb_substr($eleve->nom, 0, 1) }}</div>
                                                @endif
                                            </div>
                                        </td>
                                        <td style="vertical-align: top; padding-left: 7px;">
                                            <div class="info-line"><strong>{{ $eleve->nom }}</strong> {{ $eleve->prenoms }}</div>
                                            <div class="info-line"><span class="label">Matricule :</span> <span class="matricule">{{ $eleve->matricule }}</span></div>
                                            <div class="info-line"><span class="label">Classe :</span> <strong>{{ $classe->libelle }}</strong></div>
                                            <div class="info-line"><span class="label">Né(e) le :</span> {{ $eleve->date_naissance?->format('d/m/Y') ?? '-' }}</div>
                                        </td>
                                        <td style="width: 48px; text-align: right; vertical-align: bottom;">
                                            <img src="{{ $qrUri }}" alt="QR" style="width: 44px; height: 44px;">
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            <div class="card-footer">
                                Carte strictement personnelle · Vérifiable via Scolaris QR
                            </div>
                        </td>
                    @endforeach
                    @if($pair->count() === 1)
                        <td style="width: 50%;"></td>
                    @endif
                </tr>
            @endforeach
        </table>

        @if(!$loop->last)
            <div class="page-break"></div>
        @endif
    @empty
        <p style="text-align: center; padding: 40px; color: #5a607a;">Aucun élève inscrit dans cette classe.</p>
    @endforelse
</body>
</html>
