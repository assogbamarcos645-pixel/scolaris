<?php

namespace App\Services;

use App\Models\Eleve;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class ElevePhotoService
{
    /**
     * Enregistre et redimensionne la photo d'un élève (max 300x400 px).
     *
     * @throws InvalidArgumentException
     */
    public function enregistrer(UploadedFile $file, Eleve $eleve): string
    {
        $fileContent = file_get_contents($file->getRealPath());
        if ($fileContent === false) {
            throw new InvalidArgumentException("Impossible de lire le contenu du fichier.");
        }

        $source = @imagecreatefromstring($fileContent);
        if ($source === false) {
            throw new InvalidArgumentException("Le fichier fourni n'est pas une image valide.");
        }

        $width = imagesx($source);
        $height = imagesy($source);

        $maxWidth = 300;
        $maxHeight = 400;

        $ratio = min($maxWidth / $width, $maxHeight / $height, 1.0);
        $newWidth = (int) max(1, round($width * $ratio));
        $newHeight = (int) max(1, round($height * $ratio));

        $destination = imagecreatetruecolor($newWidth, $newHeight);

        // Détection format (PNG vs JPG)
        $mime = $file->getMimeType();
        $isPng = ($mime === 'image/png');

        if ($isPng) {
            imagealphablending($destination, false);
            imagesavealpha($destination, true);
            $transparent = imagecolorallocatealpha($destination, 255, 255, 255, 127);
            imagefilledrectangle($destination, 0, 0, $newWidth, $newHeight, $transparent);
        } else {
            // Fond blanc par défaut si conversion
            $white = imagecolorallocate($destination, 255, 255, 255);
            imagefilledrectangle($destination, 0, 0, $newWidth, $newHeight, $white);
        }

        imagecopyresampled($destination, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        if ($isPng) {
            imagepng($destination);
            $extension = 'png';
        } else {
            imagejpeg($destination, null, 88);
            $extension = 'jpg';
        }
        $imageData = ob_get_clean();

        imagedestroy($source);
        imagedestroy($destination);

        $disk = config('filesystems.default', 'public');
        $fileName = 'eleves/photos/' . $eleve->etablissement_id . '/' . $eleve->id . '_' . time() . '.' . $extension;

        // Suppression de l'ancienne photo si existante
        if ($eleve->photo_path && Storage::disk($disk)->exists($eleve->photo_path)) {
            Storage::disk($disk)->delete($eleve->photo_path);
        }

        Storage::disk($disk)->put($fileName, $imageData);
        $eleve->update([
            'photo_path' => $fileName,
            'photo_data' => is_string($imageData) ? base64_encode($imageData) : null,
            'photo_mime' => $isPng ? 'image/png' : 'image/jpeg',
        ]);

        return $fileName;
    }

    /**
     * Supprime la photo d'un élève.
     */
    public function supprimer(Eleve $eleve): void
    {
        $disk = config('filesystems.default', 'public');

        if ($eleve->photo_path && Storage::disk($disk)->exists($eleve->photo_path)) {
            Storage::disk($disk)->delete($eleve->photo_path);
        }

        $eleve->update([
            'photo_path' => null,
            'photo_data' => null,
            'photo_mime' => null,
        ]);
    }
}
