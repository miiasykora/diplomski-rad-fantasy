<?php
class AuthMiddleware {
    private static string $secret = 'ff_tajni_kljuc_2026_promijeni_ovo';

    public static function check(): ?array {
        $header = self::authHeader();
        if (!str_starts_with($header, 'Bearer ')) return null;

        $token = substr($header, 7);
        return self::verifyToken($token);
    }

    private static function authHeader(): string {
        $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!$h && function_exists('apache_request_headers')) {
            foreach (apache_request_headers() as $key => $val) {
                if (strcasecmp($key, 'Authorization') === 0) { $h = $val; break; }
            }
        }
        return $h;
    }

    public static function generateToken(array $payload): string {
        $header  = self::b64(['alg' => 'HS256', 'typ' => 'JWT']);
        $payload['exp'] = time() + 86400 * 7;
        $pl      = self::b64($payload);
        $sig     = self::b64url(hash_hmac('sha256', "$header.$pl", self::$secret, true));
        return "$header.$pl.$sig";
    }

    public static function verifyToken(string $token): ?array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;

        [$header, $payload, $sig] = $parts;
        $expected = self::b64url(hash_hmac('sha256', "$header.$payload", self::$secret, true));
        if (!hash_equals($expected, $sig)) return null;

        $data = json_decode(self::b64decode($payload), true);
        if (!$data || $data['exp'] < time()) return null;
        return $data;
    }

    private static function b64(array $data): string {
        return self::b64url(json_encode($data));
    }

    private static function b64url(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function b64decode(string $data): string {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
