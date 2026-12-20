<?php
declare(strict_types=1);

/** Cifraria simpática usada por rascunhos de importação, restauração e backup. */
final class Crypto
{
    public static function seal(string $plain, string $masterHex): string
    {
        $key = self::masterBytes($masterHex);
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new RuntimeException('Não foi possível cifrar o rascunho.');
        }
        return bin2hex($iv) . '.' . bin2hex($tag) . '.' . bin2hex($cipher);
    }

    public static function open(string $payload, string $masterHex): string
    {
        $parts = explode('.', trim($payload));
        if (count($parts) !== 3) {
            throw new RuntimeException('Rascunho em formato inválido.');
        }
        $iv = @hex2bin($parts[0]);
        $tag = @hex2bin($parts[1]);
        $cipher = @hex2bin($parts[2]);
        if ($iv === false || $tag === false || $cipher === false) {
            throw new RuntimeException('Rascunho corrompido.');
        }
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', self::masterBytes($masterHex), OPENSSL_RAW_DATA, $iv, $tag);
        if ($plain === false) {
            throw new RuntimeException('Não foi possível abrir o rascunho.');
        }
        return $plain;
    }

    public static function passwordKey(string $password, string $salt): string
    {
        return hash_pbkdf2('sha256', $password, $salt, 210000, 32, true);
    }

    private static function masterBytes(string $masterHex): string
    {
        $masterHex = trim($masterHex);
        if (!preg_match('/^[a-f0-9]{64}$/', $masterHex)) {
            throw new RuntimeException('Chave mestra inválida.');
        }
        $bytes = hex2bin($masterHex);
        if ($bytes === false) {
            throw new RuntimeException('Chave mestra inválida.');
        }
        return $bytes;
    }
}
