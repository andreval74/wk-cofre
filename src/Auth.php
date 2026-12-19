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
        self::enforceTimeout();
    }

    private const TIMEOUT = 900; // 15 minutos de inatividade

    private static function enforceTimeout(): void
    {
        $now = time();
        $last = (int)($_SESSION['last_activity'] ?? 0);
        if ($last !== 0 && $now - $last > self::TIMEOUT) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
            }
            session_destroy();
            session_start();
            session_regenerate_id(true);
            $_SESSION['flash'] = ['message' => 'Sessão encerrada por inatividade.', 'type' => 'info'];
            return;
        }
        if (self::isLogged()) {
            $_SESSION['last_activity'] = $now;
        }
    }

    public static function isLogged(): bool
    {
        return !empty($_SESSION['logged']) && !empty($_SESSION['user']);
    }

    public static function twoFactorPending(): bool
    {
        return !self::isLogged()
            && !empty($_SESSION['2fa_pending'])
            && (int)($_SESSION['2fa_until'] ?? 0) > time();
    }

    /** Senha correta: cria etapa 2 (código do autenticador) quando 2FA está ativo. */
    public static function passwordOk(bool $twoFactorEnabled): void
    {
        session_regenerate_id(true);
        $_SESSION['failed'] = 0;
        if ($twoFactorEnabled) {
            $_SESSION['2fa_pending'] = true;
            $_SESSION['2fa_until'] = time() + 300;
            $_SESSION['last_activity'] = time();
            return;
        }
        self::finishLogin();
    }

    public static function finishLogin(): void
    {
        session_regenerate_id(true);
        unset($_SESSION['2fa_pending'], $_SESSION['2fa_until']);
        $_SESSION['logged'] = true;
        $_SESSION['user'] = 'admin';
        $_SESSION['failed'] = 0;
        $_SESSION['last_activity'] = time();
    }

    public static function login(string $password, string $hash): bool
    {
        if (!password_verify($password, $hash)) {
            return false;
        }
        session_regenerate_id(true);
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
