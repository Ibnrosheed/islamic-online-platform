<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\UnauthorizedException;
use App\Helpers\Env;

class Jwt
{
    private static function getSecret(): string
    {
        $secret = (string) Env::get('JWT_SECRET', '');
        if (empty($secret)) {
            $secret = 'default_fallback_jwt_key_please_set_in_production_environment_987654321';
        }
        return $secret;
    }

    /**
     * Generate an RFC 7519 HS256 signed JSON Web Token.
     */
    public static function generate(array $claims, ?int $expiresInSeconds = null): string
    {
        $header = [
            'typ' => 'JWT',
            'alg' => 'HS256'
        ];

        $now = time();
        $ttl = $expiresInSeconds ?? (int) Env::get('JWT_ACCESS_EXPIRY', 900);

        $payload = array_merge([
            'iss' => (string) Env::get('APP_URL', 'http://localhost:8000'),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $ttl,
            'jti' => bin2hex(random_bytes(16))
        ], $claims);

        $base64Header = self::base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES));
        $base64Payload = self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES));

        $signature = hash_hmac('sha256', "{$base64Header}.{$base64Payload}", self::getSecret(), true);
        $base64Signature = self::base64UrlEncode($signature);

        return "{$base64Header}.{$base64Payload}.{$base64Signature}";
    }

    /**
     * Verify token signature and claims. Returns payload array or throws UnauthorizedException.
     */
    public static function verify(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new UnauthorizedException('Malformed authentication token');
        }

        [$base64Header, $base64Payload, $base64Signature] = $parts;

        // Verify Signature
        $expectedSignature = hash_hmac('sha256', "{$base64Header}.{$base64Payload}", self::getSecret(), true);
        $providedSignature = self::base64UrlDecode($base64Signature);

        if (!hash_equals($expectedSignature, $providedSignature)) {
            throw new UnauthorizedException('Invalid token signature');
        }

        $payloadJson = self::base64UrlDecode($base64Payload);
        $payload = json_decode($payloadJson, true);

        if (!is_array($payload)) {
            throw new UnauthorizedException('Invalid token payload structure');
        }

        // Check expiration
        $now = time();
        if (isset($payload['exp']) && $payload['exp'] < $now) {
            throw new UnauthorizedException('Authentication token has expired');
        }

        if (isset($payload['nbf']) && $payload['nbf'] > $now) {
            throw new UnauthorizedException('Token is not yet active');
        }

        return $payload;
    }

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string
    {
        return (string) base64_decode(str_pad(strtr($data, '-_', '+/'), strlen($data) % 4 === 0 ? strlen($data) : strlen($data) + (4 - strlen($data) % 4), '=', STR_PAD_RIGHT));
    }
}
