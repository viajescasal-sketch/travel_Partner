<?php
/**
 * Funciones auxiliares usadas en toda la aplicacion.
 */

declare(strict_types=1);

function url(string $path = ''): string
{
    return '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Recupera y limpia los mensajes flash acumulados en la sesion.
 * @return array<int, array{type:string,message:string}>
 */
function flash_get(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function old(string $key, string $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

function keep_old(array $data): void
{
    $_SESSION['old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

function format_date_es(?string $date, string $fallback = '—'): string
{
    if (empty($date) || $date === '0000-00-00') {
        return $fallback;
    }
    $meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    $ts = strtotime($date);
    if ($ts === false) {
        return $fallback;
    }
    return sprintf('%d %s %s', (int) date('j', $ts), $meses[(int) date('n', $ts)], date('Y', $ts));
}

function format_money(?float $amount, string $currency = 'MXN'): string
{
    if ($amount === null) {
        return '—';
    }
    return '$' . number_format($amount, 2) . ' ' . $currency;
}

function nights_between(?string $start, ?string $end): ?int
{
    if (empty($start) || empty($end)) {
        return null;
    }
    $s = strtotime($start);
    $e = strtotime($end);
    if ($s === false || $e === false || $e < $s) {
        return null;
    }
    return (int) round(($e - $s) / 86400);
}

/**
 * Genera un folio unico tipo VC-2026-00125.
 */
function generate_folio(\PDO $pdo): string
{
    $year = date('Y');
    $prefix = 'VC-' . $year . '-';
    $stmt = $pdo->prepare("SELECT folio FROM reservations WHERE folio LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();

    $next = 1;
    if ($last) {
        $parts = explode('-', (string) $last);
        $next = ((int) end($parts)) + 1;
    }

    return $prefix . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
}

function sanitize_filename(string $name): string
{
    $name = preg_replace('/[^A-Za-z0-9\-_]+/', '_', $name) ?? 'archivo';
    return trim($name, '_');
}
