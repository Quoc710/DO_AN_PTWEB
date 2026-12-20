<?php

namespace App\Security;

use App\Config\Env;

class AuthToken
{
    private const LIFETIME_SECONDS = 604800;

    public static function issue(array $claims): string
    {
        $payload = $claims + ['iat' => time(), 'exp' => time() + self::LIFETIME_SECONDS];
        $encodedPayload = self::base64UrlEncode((string)json_encode($payload, JSON_UNESCAPED_UNICODE));
        $signature = hash_hmac('sha256', $encodedPayload, self::secret(), true);
        return $encodedPayload . '.' . self::base64UrlEncode($signature);
    }

    public static function verify(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }

        [$encodedPayload, $encodedSignature] = $parts;
        $signature = self::base64UrlDecode($encodedSignature);
        $expected = hash_hmac('sha256', $encodedPayload, self::secret(), true);
        if ($signature === false || !hash_equals($expected, $signature)) {
            return null;
        }

        $json = self::base64UrlDecode($encodedPayload);
        $payload = $json === false ? null : json_decode($json, true);
        if (!is_array($payload) || (int)($payload['exp'] ?? 0) < time()) {
            return null;
        }

        return $payload;
    }

    private static function secret(): string
    {
        $secret = (string)Env::get('AUTH_TOKEN_SECRET', '');
        if (strlen($secret) >= 32) return $secret;

        // Keep a stable local fallback so tokens survive container restarts even
        // when AUTH_TOKEN_SECRET was omitted from the developer's environment.
        $secretDir = dirname(__DIR__, 2) . '/storage/private';
        if (!is_dir($secretDir) && !mkdir($secretDir, 0700, true) && !is_dir($secretDir)) {
            throw new \RuntimeException('Không thể tạo nơi lưu khóa xác thực local.');
        }
        $secretPath = $secretDir . '/auth-token-secret';
        $handle = fopen($secretPath, 'c+');
        if ($handle === false) throw new \RuntimeException('Không thể mở khóa xác thực local.');

        try {
            if (!flock($handle, LOCK_EX)) throw new \RuntimeException('Không thể khóa tệp xác thực local.');
            rewind($handle);
            $stored = trim((string)stream_get_contents($handle));
            if (strlen($stored) < 32) {
                $stored = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
                rewind($handle);
                ftruncate($handle, 0);
                fwrite($handle, $stored . PHP_EOL);
                fflush($handle);
            }
            @chmod($secretPath, 0600);
            flock($handle, LOCK_UN);
            return $stored;
        } finally {
            fclose($handle);
        }
    }

    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $value): string|false
    {
        return base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);
    }
}
