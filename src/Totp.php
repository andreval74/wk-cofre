<?php
declare(strict_types=1);

/**
 * TOTP (RFC 6238) — códigos de 6 dígitos para Google Authenticator/Authy.
 */
final class Totp
{
    private const DIGITS = 6;
    private const PERIOD = 30;
    private const WINDOW = 1; // aceita 30s antes/depois (relógio diferente)

    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** Base32 RFC 4648 (A-Z2-7), exigido por Google Authenticator/Authy. */
    public static function randomSecret(int $bytes = 20): string
    {
        $bits = '';
        foreach (str_split(random_bytes($bytes)) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $secret = '';
        foreach (str_split($bits, 5) as $group) {
            if (strlen($group) === 5) {
                $secret .= self::ALPHABET[bindec($group)];
            }
        }
        return $secret;
    }

    public static function normalizeSecret(string $secret): string
    {
        $secret = strtoupper(str_replace(' ', '', trim($secret)));
        // O alfabeto Base32 é A-Z2-7. Aceita '0' como 'O' e '1' como 'I'
        // para o caso de o usuário digitar a chave manualmente.
        return rtrim(strtr($secret, ['0' => 'O', '1' => 'I', '-' => '', '_' => '']), '=');
    }

    public static function provisioningUri(string $secret, string $label, string $issuer = 'WK-Cofre'): string
    {
        $secret = self::normalizeSecret($secret);
        $name = rawurlencode($issuer . ':' . $label);
        $query = http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => self::DIGITS,
            'period' => self::PERIOD,
        ], '', '&', PHP_QUERY_RFC3986);
        return 'otpauth://totp/' . $name . '?' . $query;
    }

    public static function verify(string $secret, string $code, ?int $now = null): bool
    {
        $secret = self::normalizeSecret($secret);
        $code = strtoupper(preg_replace('/\s|-/', '', trim($code)) ?? '');
        if ($secret === '' || strlen($code) !== self::DIGITS) {
            return false;
        }
        $now = $now ?? time();
        $key = self::base32Decode($secret);
        if ($key === '') {
            return false;
        }
        for ($step = -self::WINDOW; $step <= self::WINDOW; $step++) {
            $counter = intdiv($now, self::PERIOD) + $step;
            if (hash_equals(self::code($key, $counter), $code)) {
                return true;
            }
        }
        return false;
    }

    /** @return list<string> */
    public static function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(bin2hex(random_bytes(5)));
        }
        return $codes;
    }

    /** @param list<string> $codes */
    public static function hashRecoveryCodes(array $codes): array
    {
        return array_map(static fn(string $c): string => password_hash($c, PASSWORD_DEFAULT), $codes);
    }

    /** @param list<string> $hashes */
    public static function consumeRecoveryCode(string $code, array $hashes): bool
    {
        $code = strtoupper(preg_replace('/\s|-/', '', trim($code)) ?? '');
        foreach ($hashes as $i => $hash) {
            if (password_verify($code, (string)$hash)) {
                unset($hashes[$i]);
                return true;
            }
        }
        return false;
    }

    private static function code(string $key, int $counter): string
    {
        $packed = pack('N2', 0, $counter);
        $hmac = hash_hmac('sha1', $packed, $key, true);
        $offset = ord($hmac[19]) & 0x0F;
        $binary = unpack('N', substr($hmac, $offset, 4));
        $value = (int)$binary[1] & 0x7FFFFFFF;
        return str_pad((string)($value % 1000000), self::DIGITS, '0', STR_PAD_LEFT);
    }

    private static function base32Decode(string $input): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split($input) as $char) {
            $pos = strpos($alphabet, $char);
            if ($pos === false) {
                return '';
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }
        return $out;
    }
}
