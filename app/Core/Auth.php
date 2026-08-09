<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Autenticacion basada en sesion PHP + control de acceso por rol.
 */
final class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        $user = User::findByEmail($email);

        if (!$user || (int) $user['active'] !== 1) {
            return false;
        }

        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];

        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public static function name(): string
    {
        return (string) ($_SESSION['user_name'] ?? '');
    }

    public static function role(): string
    {
        return (string) ($_SESSION['user_role'] ?? '');
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    /**
     * Exige sesion iniciada; redirige a login si no la hay.
     */
    public static function require(): void
    {
        if (!self::check()) {
            header('Location: ' . url('login.php'));
            exit;
        }
    }

    /**
     * Exige rol de administrador; corta con 403 si no aplica.
     */
    public static function requireAdmin(): void
    {
        self::require();
        if (!self::isAdmin()) {
            http_response_code(403);
            echo 'No tienes permisos para acceder a esta seccion.';
            exit;
        }
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function csrfField(): string
    {
        $token = htmlspecialchars(self::csrfToken(), ENT_QUOTES, 'UTF-8');
        return "<input type=\"hidden\" name=\"csrf_token\" value=\"{$token}\">";
    }

    public static function verifyCsrf(): void
    {
        $sent = $_POST['csrf_token'] ?? '';
        if (!is_string($sent) || $sent === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sent)) {
            http_response_code(419);
            echo 'Tu sesion expiro o la peticion no es valida. Regresa y vuelve a intentarlo.';
            exit;
        }
    }
}
