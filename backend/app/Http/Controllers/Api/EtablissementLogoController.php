<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Etablissement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EtablissementLogoController extends Controller
{
    /**
     * POST /api/etablissement/logo (Direction de l'établissement connecté)
     * POST /api/etablissements/{etablissement}/logo (Administrateur)
     */
    public function store(Request $request, ?Etablissement $etablissement = null): JsonResponse
    {
        $cible = $etablissement ?? $request->user()?->etablissement;
        if (! $cible) {
            abort(404, 'Établissement introuvable.');
        }

        $validated = $request->validate([
            'logo' => ['required', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:512'],
        ], [
            'logo.required' => 'Veuillez sélectionner un fichier image pour le logo.',
            'logo.mimes' => 'Formats acceptés : PNG, JPG, WEBP ou SVG.',
            'logo.max' => 'Le logo ne doit pas dépasser 512 Ko.',
        ]);

        /** @var \Illuminate\Http\UploadedFile $file */
        $file = $validated['logo'];
        $mime = $file->getMimeType() ?: 'image/png';
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'svg' || str_contains($mime, 'svg')) {
            $mime = 'image/svg+xml';
        }

        $rawContent = file_get_contents($file->getRealPath());
        if ($rawContent === false) {
            abort(422, 'Impossible de lire le fichier téléversé.');
        }

        // Redimensionnement automatique pour les images matricielles si GD est disponible (max 400x400)
        if ($mime !== 'image/svg+xml' && function_exists('imagecreatefromstring')) {
            $resized = $this->redimensionnerSiNecessaire($rawContent, $mime);
            if ($resized !== null) {
                [$rawContent, $mime] = $resized;
            }
        }

        $cible->update([
            'logo_data' => base64_encode($rawContent),
            'logo_mime' => $mime,
        ]);

        return response()->json([
            'message' => 'Logo de l\'établissement enregistré avec succès.',
            'data' => [
                'etablissement_id' => $cible->id,
                'logo_url' => $cible->fresh()->logo_url,
            ],
        ]);
    }

    /**
     * DELETE /api/etablissement/logo (Direction)
     * DELETE /api/etablissements/{etablissement}/logo (Administrateur)
     */
    public function destroy(Request $request, ?Etablissement $etablissement = null): JsonResponse
    {
        $cible = $etablissement ?? $request->user()?->etablissement;
        if (! $cible) {
            abort(404, 'Établissement introuvable.');
        }

        $cible->update([
            'logo_data' => null,
            'logo_mime' => null,
        ]);

        return response()->json([
            'message' => 'Logo de l\'établissement supprimé avec succès.',
            'data' => [
                'etablissement_id' => $cible->id,
                'logo_url' => null,
            ],
        ]);
    }

    /**
     * Redimensionne l'image à 400x400 max en préservant la transparence PNG/WEBP.
     *
     * @return array{0: string, 1: string}|null
     */
    private function redimensionnerSiNecessaire(string $binary, string $mime): ?array
    {
        $src = @imagecreatefromstring($binary);
        if (! $src) {
            return null;
        }

        $width = imagesx($src);
        $height = imagesy($src);
        $maxDim = 400;

        if ($width <= $maxDim && $height <= $maxDim) {
            imagedestroy($src);

            return null;
        }

        $ratio = min($maxDim / $width, $maxDim / $height);
        $newW = max(1, (int) round($width * $ratio));
        $newH = max(1, (int) round($height * $ratio));

        $dst = imagecreatetruecolor($newW, $newH);
        if (! $dst) {
            imagedestroy($src);

            return null;
        }

        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);

        ob_start();
        imagepng($dst, null, 6);
        $output = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        return is_string($output) && $output !== '' ? [$output, 'image/png'] : null;
    }
}
