<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Implémentation RFC 6238 (TOTP SHA-1, 6 chiffres, période 30 secondes) compatible
 * Google Authenticator, Microsoft Authenticator, Authy, FreeOTP, etc.
 */
class TotpService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const PERIOD = 30;
    private const DIGITS = 6;

    /**
     * Génère un secret aléatoire encodé en Base32 (160 bits = 32 caractères).
     */
    public function genererSecret(int $length = 32): string
    {
        $alphabet = self::BASE32_ALPHABET;
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= $alphabet[random_int(0, 31)];
        }

        return $secret;
    }

    /**
     * Construit l'URI otpauth:// standard pour les applications Authenticator.
     */
    public function genererOtpAuthUri(string $email, string $secret, ?string $issuer = null): string
    {
        $issuerName = $issuer ?: (string) config('security.two_factor.issuer', 'Scolaris');
        $label = rawurlencode("{$issuerName}:{$email}");

        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            $label,
            rawurlencode($secret),
            rawurlencode($issuerName),
            self::DIGITS,
            self::PERIOD
        );
    }

    /**
     * Génère un QR code SVG Data URI pour l'URI otpauth://.
     */
    public function genererQrCodeDataUri(string $otpAuthUri, int $taille = 200): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($taille, 2),
            new SvgImageBackEnd()
        );

        $svg = (new Writer($renderer))->writeString($otpAuthUri);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Calcule le code TOTP à 6 chiffres pour un instant donné.
     */
    public function calculerCode(string $base32Secret, ?int $timestamp = null): string
    {
        $timeSlice = (int) floor(($timestamp ?? time()) / self::PERIOD);
        $secretKey = $this->base32Decode($base32Secret);

        $timeBinary = pack('N*', 0) . pack('N*', $timeSlice);
        $hash = hash_hmac('sha1', $timeBinary, $secretKey, true);

        $offset = ord(substr($hash, -1)) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF)
        );

        $code = $truncated % (10 ** self::DIGITS);

        return str_pad((string) $code, self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * Vérifie un code TOTP à 6 chiffres avec tolérance de ±$window fenêtres de 30s.
     */
    public function verifierCode(string $base32Secret, string $code, int $window = 1, ?int $timestamp = null): bool
    {
        $cleanCode = preg_replace('/\s+/', '', $code) ?? '';
        if (! preg_match('/^\d{6}$/', $cleanCode)) {
            return false;
        }

        $now = $timestamp ?? time();

        for ($i = -$window; $i <= $window; $i++) {
            $expected = $this->calculerCode($base32Secret, $now + ($i * self::PERIOD));
            if (hash_equals($expected, $cleanCode)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Génère 8 codes de secours lisibles (ex: ABCD-EFGH) et leurs versions hachées.
     *
     * @return array{plain: list<string>, hashed: list<string>}
     */
    public function genererCodesSecours(int $count = 8): array
    {
        $plain = [];
        $hashed = [];

        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(Str::random(4) . '-' . Str::random(4));
            $plain[] = $code;
            $hashed[] = Hash::make($code);
        }

        return [
            'plain' => $plain,
            'hashed' => $hashed,
        ];
    }

    /**
     * Vérifie et consomme (supprime) un code de secours s'il correspond.
     *
     * @param  list<string>  $hashedCodes
     * @return array{valid: bool, remaining: list<string>}
     */
    public function consommerCodeSecours(string $inputCode, array $hashedCodes): array
    {
        $normalized = strtoupper(trim($inputCode));

        foreach ($hashedCodes as $index => $hash) {
            if (is_string($hash) && Hash::check($normalized, $hash)) {
                unset($hashedCodes[$index]);

                return [
                    'valid' => true,
                    'remaining' => array_values($hashedCodes),
                ];
            }
        }

        return [
            'valid' => false,
            'remaining' => array_values($hashedCodes),
        ];
    }

    private function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret) ?? '');
        $alphabet = self::BASE32_ALPHABET;

        $binaryString = '';
        $len = strlen($secret);
        for ($i = 0; $i < $len; $i++) {
            $pos = strpos($alphabet, $secret[$i]);
            if ($pos === false) {
                continue;
            }
            $binaryString .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $bytes = '';
        $chunks = str_split($binaryString, 8);
        foreach ($chunks as $chunk) {
            if (strlen($chunk) === 8) {
                $bytes .= chr(bindec($chunk));
            }
        }

        return $bytes;
    }
}
