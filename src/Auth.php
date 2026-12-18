<?php
declare(strict_types=1);

final class Auth
{
    public static function configureSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('wk_cofre_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => Http::baseUrl() !== '' ? Http::baseUrl() : '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => Http::isHttps(),
        ]);
        session_start();
    }

    public static function isLogged(): bool
    {
        return !empty($_SESSION['logged']) && !empty($_SESSION['user']);
    }

    public static function login(string $password, string $hash): bool
    {
        if (!password_verify($password, $hash)) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['logged'] = true;
        $_SESSION['user'] = 'admin';
        $_SESSION['failed'] = 0;
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    public static function tooManyFailures(): bool
    {
        return (int)($_SESSION['failed'] ?? 0) >= 5;
    }

    public static function registerFailure(): void
    {
        $_SESSION['failed'] = (int)($_SESSION['failed'] ?? 0) + 1;
    }
}
