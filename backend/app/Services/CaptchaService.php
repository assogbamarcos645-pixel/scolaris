<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class CaptchaService
{
    public function estActif(): bool
    {
        $driver = (string) config('security.captcha.driver', 'none');
        $secret = (string) config('security.captcha.secret_key', '');

        return in_array($driver, ['turnstile', 'recaptcha'], true) && $secret !== '';
    }

    /**
     * Retourne la configuration publique nécessaire au frontend (sans jamais exposer la clé secrète).
     *
     * @return array{enabled: bool, driver: string, site_key: string|null}
     */
    public function configurationPublique(): array
    {
        $actif = $this->estActif();
        $driver = (string) config('security.captcha.driver', 'none');

        return [
            'enabled' => $actif,
            'driver' => $actif ? $driver : 'none',
            'site_key' => $actif ? (string) config('security.captcha.site_key', '') : null,
        ];
    }

    /**
     * Vérifie le jeton CAPTCHA auprès de Cloudflare Turnstile ou Google reCAPTCHA.
     */
    public function verifier(?string $token, ?string $remoteIp = null): bool
    {
        if (! $this->estActif()) {
            return true;
        }

        if (! $token || trim($token) === '') {
            return false;
        }

        $driver = (string) config('security.captcha.driver');
        $secret = (string) config('security.captcha.secret_key');

        $endpoint = $driver === 'turnstile'
            ? 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
            : 'https://www.google.com/recaptcha/api/siteverify';

        $payload = [
            'secret' => $secret,
            'response' => trim($token),
        ];

        if ($remoteIp) {
            $payload['remoteip'] = $remoteIp;
        }

        try {
            $response = Http::asForm()->timeout(8)->post($endpoint, $payload);

            if (! $response->successful()) {
                return false;
            }

            $body = $response->json();

            if (! is_array($body) || ($body['success'] ?? false) !== true) {
                return false;
            }

            // Pour Google reCAPTCHA v3, vérifier le score minimal si présent
            if ($driver === 'recaptcha' && isset($body['score'])) {
                $minScore = (float) config('security.captcha.recaptcha_min_score', 0.5);

                return (float) $body['score'] >= $minScore;
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
