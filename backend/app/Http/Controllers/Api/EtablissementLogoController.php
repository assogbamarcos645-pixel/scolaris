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
     * POST /api/etablissement/cachet
     */
    public function storeCachet(Request $request, ?Etablissement $etablissement = null): JsonResponse
    {
        return $this->storeImageChamp($request, $etablissement, 'cachet', 'cachet_data', 'cachet_mime', 'cachet_url', 'Cachet officiel enregistré avec succès.');
    }

    /**
     * DELETE /api/etablissement/cachet
     */
    public function destroyCachet(Request $request, ?Etablissement $etablissement = null): JsonResponse
    {
        $cible = $etablissement ?? $request->user()?->etablissement;
        if (! $cible) {
            abort(404, 'Établissement introuvable.');
        }

        $cible->update(['cachet_data' => null, 'cachet_mime' => null]);

        return response()->json([
            'message' => 'Cachet officiel supprimé.',
            'data' => ['cachet_url' => null],
        ]);
    }

    /**
     * POST /api/etablissement/signature
     */
    public function storeSignature(Request $request, ?Etablissement $etablissement = null): JsonResponse
    {
        $cible = $etablissement ?? $request->user()?->etablissement;
        if ($cible && $request->filled('signataire_nom')) {
            $cible->update(['signataire_nom' => trim((string) $request->input('signataire_nom'))]);
        }

        return $this->storeImageChamp($request, $etablissement, 'signature', 'signature_data', 'signature_mime', 'signature_url', 'Signature du chef d\'établissement enregistrée avec succès.');
    }

    /**
     * DELETE /api/etablissement/signature
     */
    public function destroySignature(Request $request, ?Etablissement $etablissement = null): JsonResponse
    {
        $cible = $etablissement ?? $request->user()?->etablissement;
        if (! $cible) {
            abort(404, 'Établissement introuvable.');
        }

        $cible->update(['signature_data' => null, 'signature_mime' => null]);

        return response()->json([
            'message' => 'Signature supprimée.',
            'data' => ['signature_url' => null],
        ]);
    }

    private function storeImageChamp(
        Request $request,
        ?Etablissement $etablissement,
        string $inputKey,
        string $dataCol,
        string $mimeCol,
        string $urlAttr,
        string $successMessage
    ): JsonResponse {
        $cible = $etablissement ?? $request->user()?->etablissement;
        if (! $cible) {
            abort(404, 'Établissement introuvable.');
        }

        $validated = $request->validate([
            $inputKey => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:512'],
        ]);

        /** @var \Illuminate\Http\UploadedFile $file */
        $file = $validated[$inputKey];
        $mime = $file->getMimeType() ?: 'image/png';
        $rawContent = file_get_contents($file->getRealPath());
        if ($rawContent === false) {
            abort(422, 'Impossible de lire le fichier téléversé.');
        }

        if (function_exists('imagecreatefromstring')) {
            $resized = $this->redimensionnerSiNecessaire($rawContent, $mime);
            if ($resized !== null) {
                [$rawContent, $mime] = $resized;
            }
        }

        $cible->update([
            $dataCol => base64_encode($rawContent),
            $mimeCol => $mime,
        ]);

        return response()->json([
            'message' => $successMessage,
            'data' => [
                'etablissement_id' => $cible->id,
                $urlAttr => $cible->fresh()->{$urlAttr},
                'signataire_nom' => $cible->fresh()->signataire_nom,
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
