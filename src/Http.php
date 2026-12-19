<?php
declare(strict_types=1);

final class Http
{
    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (getenv('COFRE_TRUST_PROXY') !== '1') {
            return false;
        }
        $proto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        return $proto === 'https';
    }

    public static function baseUrl(): string
    {
        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        if (strtolower(basename($script)) !== 'index.php') {
            return '';
        }
        $dir = rtrim(dirname($script), '/\\');
        return $dir === '' || $dir === '.' ? '' : $dir;
    }

    public static function url(string $path = ''): string
    {
        return self::baseUrl() . '/' . ltrim($path, '/');
    }

    public static function asset(string $path = ''): string
    {
        $clean = ltrim($path, '/');
        $publicDir = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public');
        $scriptFile = realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $scriptDir = $scriptFile !== false ? dirname($scriptFile) : '';
        if ($publicDir !== false && $scriptDir === $publicDir) {
            return self::baseUrl() . '/' . $clean;
        }
        return self::baseUrl() . '/public/' . $clean;
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . self::url($path));
        exit;
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function post(string $key, string $default = ''): string
    {
        return trim((string)($_POST[$key] ?? $default));
    }

    public static function get(string $key, string $default = ''): string
    {
        return trim((string)($_GET[$key] ?? $default));
    }

    public static function wantsJson(): bool
    {
        if (self::get('format') === 'json') {
            return true;
        }
        $xhr = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        if ($xhr === 'xmlhttprequest') {
            return true;
        }
        return str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');
    }

    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function flash(?string $message = null, string $type = 'info'): ?array
    {
        if ($message !== null) {
            $_SESSION['flash'] = ['message' => $message, 'type' => $type];
            return null;
        }
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return is_array($flash) ? $flash : null;
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return (string)$_SESSION['csrf'];
    }

    public static function checkCsrf(): void
    {
        $token = self::post('csrf');
        $expected = (string)($_SESSION['csrf'] ?? '');
        if ($expected === '' || !hash_equals($expected, $token)) {
            http_response_code(419);
            exit('Sessão expirada. Volte, recarregue a página e tente de novo.');
        }
    }

    public static function mask(?string $value): string
    {
        $value = (string)$value;
        if ($value === '') {
            return '(vazio)';
        }
        if (strlen($value) <= 8) {
            return str_repeat('•', strlen($value));
        }
        return substr($value, 0, 4) . '••••' . substr($value, -4);
    }
}
