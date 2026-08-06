<?php
/**
 * Layout compartido — encabezado.
 * Variables esperadas antes del include:
 *   $pageTitle   (string) titulo de la pestana / topbar
 *   $pageSubtitle (string, opcional)
 *   $activeNav   (string) clave del item de menu activo
 *   $topbarActions (string HTML, opcional) botones a la derecha del topbar
 */

use App\Core\Auth;
use App\Models\Settings;

$agencyName   = Settings::get('agency_name', 'Viajes Casal');
$logoPath     = Settings::get('logo_path', '');
$primaryColor = Settings::get('primary_color', '#0b4f5c');
$secondaryColor = Settings::get('secondary_color', '#e7dcc8');
$accentColor  = Settings::get('accent_color', '#c79a4b');
$primaryDark  = Settings::get('primary_dark_color', '');

$initials = '';
foreach (explode(' ', trim(Auth::name())) as $part) {
    if ($part !== '') { $initials .= mb_strtoupper(mb_substr($part, 0, 1)); }
    if (mb_strlen($initials) >= 2) { break; }
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Panel') ?> · <?= e($agencyName) ?></title>
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<style>
    :root {
        --primary: <?= e($primaryColor) ?>;
        --secondary: <?= e($secondaryColor) ?>;
        --accent: <?= e($accentColor) ?>;
    }
</style>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="brand">
            <?php if ($logoPath): ?>
                <img src="<?= e($logoPath) ?>" alt="<?= e($agencyName) ?>">
            <?php else: ?>
                <div class="avatar-circle" style="background:#fff;">🌴</div>
            <?php endif; ?>
            <div>
                <strong><?= e($agencyName) ?></strong>
                <small>CRM de Reservas</small>
            </div>
        </div>

        <nav class="nav-group">
            <div class="nav-group-title">Operacion</div>
            <a class="nav-link <?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>" href="<?= url('dashboard.php') ?>">
                <span class="ico">📊</span> Panel general
            </a>
            <a class="nav-link <?= ($activeNav ?? '') === 'reservations' ? 'active' : '' ?>" href="<?= url('reservations/list.php') ?>">
                <span class="ico">🧾</span> Reservas
            </a>
            <a class="nav-link <?= ($activeNav ?? '') === 'new' ? 'active' : '' ?>" href="<?= url('reservations/form.php') ?>">
                <span class="ico">➕</span> Nueva reserva
            </a>
        </nav>

        <?php if (Auth::isAdmin()): ?>
        <nav class="nav-group">
            <div class="nav-group-title">Administracion</div>
            <a class="nav-link <?= ($activeNav ?? '') === 'users' ? 'active' : '' ?>" href="<?= url('admin/users.php') ?>">
                <span class="ico">👥</span> Usuarios
            </a>
            <a class="nav-link <?= ($activeNav ?? '') === 'hotels' ? 'active' : '' ?>" href="<?= url('admin/hotels.php') ?>">
                <span class="ico">🏨</span> Hoteles
            </a>
            <a class="nav-link <?= ($activeNav ?? '') === 'airlines' ? 'active' : '' ?>" href="<?= url('admin/airlines.php') ?>">
                <span class="ico">✈️</span> Aerolineas
            </a>
            <a class="nav-link <?= ($activeNav ?? '') === 'settings' ? 'active' : '' ?>" href="<?= url('admin/settings.php') ?>">
                <span class="ico">⚙️</span> Configuracion
            </a>
        </nav>
        <?php endif; ?>

        <div class="sidebar-footer">
            <div class="avatar-circle" style="margin-bottom:8px;"><?= e($initials ?: '?') ?></div>
            <div class="user-name"><?= e(Auth::name()) ?></div>
            <span class="user-role"><?= Auth::isAdmin() ? 'Administrador' : 'Agente' ?></span>
            <form action="<?= url('logout.php') ?>" method="post">
                <?= Auth::csrfField() ?>
                <button type="submit" class="btn btn-outline btn-sm btn-block" style="border-color:rgba(255,255,255,0.4);color:#fff;">Cerrar sesion</button>
            </form>
        </div>
    </aside>

    <div class="main">
        <div class="topbar">
            <div>
                <h1><?= e($pageTitle ?? '') ?></h1>
                <?php if (!empty($pageSubtitle)): ?><div class="subtitle"><?= e($pageSubtitle) ?></div><?php endif; ?>
            </div>
            <?php if (!empty($topbarActions)): ?>
                <div class="toolbar"><?= $topbarActions ?></div>
            <?php endif; ?>
        </div>
        <div class="content">
            <?php foreach (flash_get() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>
