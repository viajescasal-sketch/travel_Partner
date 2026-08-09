<?php
/**
 * Bootstrap de la aplicacion: carga variables de entorno, configura
 * sesiones seguras y expone helpers globales.
 *
 * Este archivo se incluye desde app/Config/config.php, que a su vez es
 * incluido por cada script en /public.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use Dotenv\Dotenv;

$rootPath = dirname(__DIR__, 2);

// Carga el archivo .env si existe (en produccion en Hostinger, el .env
// debe vivir fuera de public_html o al menos no ser accesible via URL,
// ver el .htaccess incluido en /public).
if (file_exists($rootPath . '/.env')) {
    $dotenv = Dotenv::createImmutable($rootPath);
    $dotenv->safeLoad();
}

/**
 * Helper para leer variables de entorno con un valor por defecto.
 */
function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }
    return $value;
}

date_default_timezone_set((string) env('APP_TIMEZONE', 'America/Cancun'));

define('APP_ROOT', $rootPath);
define('APP_ENV', (string) env('APP_ENV', 'production'));
define('APP_URL', rtrim((string) env('APP_URL', ''), '/'));
define('UPLOADS_DIR', $rootPath . '/public/assets/uploads');
define('UPLOADS_URL', '/assets/uploads');

if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

// ---------------------------------------------------------------------
// Sesion segura
// ---------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (!is_dir(UPLOADS_DIR)) {
    @mkdir(UPLOADS_DIR, 0755, true);
}
