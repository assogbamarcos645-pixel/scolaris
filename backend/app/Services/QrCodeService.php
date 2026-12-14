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
     * pour n'importe quel contenu (URL de vérification ou métadonnées signées de document).
     */
    public function genererDataUri(string $contenu, int $taille = 110): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($taille, 1),
            new SvgImageBackEnd()
        );

        $writer = new Writer($renderer);
        $svgContent = $writer->writeString($contenu);

        return 'data:image/svg+xml;base64,' . base64_encode($svgContent);
    }

    /**
     * Génère un QR code au format Data URI SVG (image/svg+xml;base64)
     * pour l'URL de vérification d'un document officiel.
     */
    public function genererDataUriPourToken(string $token, int $taille = 140): string
    {
        $frontendUrl = rtrim(config('app.frontend_url') ?: 'http://localhost:5173', '/');
        $urlVerification = "{$frontendUrl}/verifier/{$token}";

        return $this->genererDataUri($urlVerification, $taille);
    }
}
