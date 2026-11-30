<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Mobile app Google / Apple SDK se `id_token` (JWT) bhejti hai. Server us ko verify karta hai
 * taake koi fake token bana kar kisi aur ke account mein login na kar sake.
 *
 * .env:
 *   GOOGLE_CLIENT_IDS=xxx.apps.googleusercontent.com,yyy.apps.googleusercontent.com   (Android + iOS + Web client IDs)
 *   APPLE_CLIENT_IDS=com.billions.cryptoacademy                                       (iOS bundle id / Services ID)
 */
class SocialTokenVerifier
{
    /**
     * @return array{id: string, email: ?string, email_verified: bool, first_name: ?string, last_name: ?string, avatar: ?string}
     * @throws \RuntimeException jab token ghalat ho
     */
    public function verify(string $provider, string $idToken): array
    {
        return match ($provider) {
            'google' => $this->google($idToken),
            'apple'  => $this->apple($idToken),
            default  => throw new \RuntimeException('Unsupported provider.'),
        };
    }

    public function isConfigured(string $provider): bool
    {
        return !empty($this->clientIds($provider));
    }

    private function google(string $idToken): array
    {
        $response = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $idToken]);

        if (!$response->successful()) {
            throw new \RuntimeException('Invalid Google token.');
        }

        $claims = $response->json();

        if (!in_array($claims['aud'] ?? null, $this->clientIds('google'), true)) {
            throw new \RuntimeException('Google token was issued for a different app.');
        }

        if (!in_array($claims['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)
            || (int) ($claims['exp'] ?? 0) < time()) {
            throw new \RuntimeException('Google token is expired or invalid.');
        }

        return [
            'id'             => (string) $claims['sub'],
            'email'          => $claims['email'] ?? null,
            'email_verified' => filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'first_name'     => $claims['given_name'] ?? null,
            'last_name'      => $claims['family_name'] ?? null,
            'avatar'         => $claims['picture'] ?? null,
        ];
    }

    private function apple(string $idToken): array
    {
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            throw new \RuntimeException('Invalid Apple token.');
        }

        [$h, $p, $s] = $parts;
        $header = json_decode($this->b64urlDecode($h), true) ?: [];
        $claims = json_decode($this->b64urlDecode($p), true) ?: [];

        if (($header['alg'] ?? null) !== 'RS256') {
            throw new \RuntimeException('Invalid Apple token.');
        }

        $jwk = collect($this->appleKeys())->firstWhere('kid', $header['kid'] ?? null);
        if (!$jwk) {
            Cache::forget('apple_auth_keys'); // Apple ne keys rotate ki hon
            $jwk = collect($this->appleKeys())->firstWhere('kid', $header['kid'] ?? null);
        }

        if (!$jwk || openssl_verify("$h.$p", $this->b64urlDecode($s), $this->jwkToPem($jwk['n'], $jwk['e']), OPENSSL_ALGO_SHA256) !== 1) {
            throw new \RuntimeException('Apple token signature is invalid.');
        }

        if (($claims['iss'] ?? null) !== 'https://appleid.apple.com'
            || !in_array($claims['aud'] ?? null, $this->clientIds('apple'), true)
            || (int) ($claims['exp'] ?? 0) < time()) {
            throw new \RuntimeException('Apple token is expired or was issued for a different app.');
        }

        return [
            'id'             => (string) $claims['sub'],
            'email'          => $claims['email'] ?? null,
            'email_verified' => filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'first_name'     => null, // Apple naam sirf app ko deta hai (pehli login par): request se aata hai
            'last_name'      => null,
            'avatar'         => null,
        ];
    }

    private function appleKeys(): array
    {
        return Cache::remember('apple_auth_keys', now()->addDay(), function () {
            return Http::timeout(10)->get('https://appleid.apple.com/auth/keys')->throw()->json('keys', []);
        });
    }

    private function clientIds(string $provider): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) config("services.{$provider}.client_ids")))));
    }

    /** RSA JWK (n, e) → PEM public key (openssl_verify ke liye). */
    private function jwkToPem(string $n, string $e): string
    {
        $modulus = $this->b64urlDecode($n);
        $exponent = $this->b64urlDecode($e);

        if (ord($modulus[0]) > 0x7f) {
            $modulus = "\x00" . $modulus;
        }
        if (ord($exponent[0]) > 0x7f) {
            $exponent = "\x00" . $exponent;
        }

        $rsaPublicKey = $this->asn1(0x30, $this->asn1(0x02, $modulus) . $this->asn1(0x02, $exponent));
        $algorithm = hex2bin('300d06092a864886f70d0101010500'); // rsaEncryption OID + NULL
        $spki = $this->asn1(0x30, $algorithm . $this->asn1(0x03, "\x00" . $rsaPublicKey));

        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private function asn1(int $tag, string $data): string
    {
        $len = strlen($data);
        if ($len < 0x80) {
            $encodedLen = chr($len);
        } else {
            $bytes = ltrim(pack('N', $len), "\x00");
            $encodedLen = chr(0x80 | strlen($bytes)) . $bytes;
        }

        return chr($tag) . $encodedLen . $data;
    }

    private function b64urlDecode(string $value): string
    {
        return (string) base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4));
    }
}
