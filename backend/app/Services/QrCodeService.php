<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeService
{
    /**
     * Génère un QR code au format Data URI SVG (image/svg+xml;base64)
     * pour l'URL de vérification d'un document officiel.
     */
    public function genererDataUriPourToken(string $token, int $taille = 140): string
    {
        $frontendUrl = rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/');
        $urlVerification = "{$frontendUrl}/verifier/{$token}";

        $renderer = new ImageRenderer(
            new RendererStyle($taille, 1),
            new SvgImageBackEnd()
        );

        $writer = new Writer($renderer);
        $svgContent = $writer->writeString($urlVerification);

        return 'data:image/svg+xml;base64,' . base64_encode($svgContent);
    }
}
