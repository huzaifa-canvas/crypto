<?php

namespace App\Services;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Firebase Cloud Messaging HTTP v1 API.
 * Kisi extra package ki zarurat nahi: service account JSON se OAuth token khud banta hai.
 *
 * .env:
 *   FCM_PROJECT_ID=your-firebase-project-id
 *   FCM_CREDENTIALS=storage/app/firebase-service-account.json
 *
 * Jab tak ye set nahi, push skip hoga (in-app notifications phir bhi save hongi).
 */
class FcmService
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    public function isConfigured(): bool
    {
        return config('services.fcm.project_id') && $this->credentials() !== null;
    }

    /**
     * @param  string[]  $tokens
     * @param  array<string, scalar>  $data  extra payload (app is se screen open karegi)
     */
    public function sendToTokens(array $tokens, string $title, string $body, array $data = []): void
    {
        if (!$this->isConfigured() || empty($tokens)) {
            return;
        }

        try {
            $accessToken = $this->accessToken();
        } catch (\Throwable $e) {
            Log::warning('FCM: access token nahi mila', ['error' => $e->getMessage()]);
            return;
        }

        $url = sprintf('https://fcm.googleapis.com/v1/projects/%s/messages:send', config('services.fcm.project_id'));
        $data = array_map(fn ($v) => (string) $v, $data); // FCM data values sirf strings leta hai

        foreach (array_unique($tokens) as $token) {
            try {
                $response = Http::withToken($accessToken)->timeout(10)->post($url, [
                    'message' => [
                        'token'        => $token,
                        'notification' => ['title' => $title, 'body' => $body],
                        'data'         => (object) $data,
                        'android'      => ['priority' => 'high', 'notification' => ['sound' => 'default']],
                        'apns'         => ['payload' => ['aps' => ['sound' => 'default']]],
                    ],
                ]);

                if ($response->successful()) {
                    continue;
                }

                $errorCode = data_get($response->json(), 'error.details.0.errorCode')
                    ?? data_get($response->json(), 'error.status');

                // App uninstall / token expire: DB se hata do
                if ($response->status() === 404 || $errorCode === 'UNREGISTERED') {
                    DeviceToken::where('token', $token)->delete();
                    continue;
                }

                Log::warning('FCM: send failed', ['status' => $response->status(), 'body' => $response->body()]);
            } catch (\Throwable $e) {
                Log::warning('FCM: send exception', ['error' => $e->getMessage()]);
            }
        }
    }

    private function accessToken(): string
    {
        $cacheKey = 'fcm_access_token_' . md5((string) config('services.fcm.project_id'));

        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        $creds = $this->credentials();
        $now = time();
        $tokenUri = $creds['token_uri'] ?? 'https://oauth2.googleapis.com/token';

        $segments = [
            $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
            $this->base64Url(json_encode([
                'iss'   => $creds['client_email'],
                'scope' => self::SCOPE,
                'aud'   => $tokenUri,
                'iat'   => $now,
                'exp'   => $now + 3600,
            ])),
        ];

        $signature = '';
        if (!openssl_sign(implode('.', $segments), $signature, $creds['private_key'], 'sha256WithRSAEncryption')) {
            throw new \RuntimeException('JWT sign nahi ho saka. Private key check karein.');
        }
        $segments[] = $this->base64Url($signature);

        $response = Http::asForm()->timeout(10)->post($tokenUri, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => implode('.', $segments),
        ])->throw();

        $token = $response->json('access_token');
        $ttl = max(60, (int) $response->json('expires_in', 3600) - 300);
        Cache::put($cacheKey, $token, $ttl);

        return $token;
    }

    private function credentials(): ?array
    {
        $path = config('services.fcm.credentials');
        if (!$path) {
            return null;
        }

        if (!preg_match('/^([A-Za-z]:[\\\\\/]|[\\\\\/])/', $path)) {
            $path = base_path($path);
        }

        if (!is_readable($path)) {
            return null;
        }

        $json = json_decode((string) file_get_contents($path), true);

        return isset($json['client_email'], $json['private_key']) ? $json : null;
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
