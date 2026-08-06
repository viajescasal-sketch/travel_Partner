<?php

declare(strict_types=1);

require __DIR__ . '/../app/Config/config.php';

use App\Core\Auth;
use App\Models\Settings;

if (Auth::check()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::verifyCsrf();

    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Ingresa tu correo y contrasena.';
    } elseif (Auth::attempt($email, $password)) {
        redirect('dashboard.php');
    } else {
        $error = 'Correo o contrasena incorrectos, o el usuario esta inactivo.';
    }
}

$agencyName = Settings::get('agency_name', 'Viajes Casal');
$logoPath = Settings::get('logo_path', '');
$primaryColor = Settings::get('primary_color', '#0b4f5c');
$secondaryColor = Settings::get('secondary_color', '#e7dcc8');
$accentColor = Settings::get('accent_color', '#c79a4b');
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Iniciar sesion · <?= e($agencyName) ?></title>
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<style>
    :root { --primary: <?= e($primaryColor) ?>; --secondary: <?= e($secondaryColor) ?>; --accent: <?= e($accentColor) ?>; }
</style>
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <?php if ($logoPath): ?>
            <img src="<?= e($logoPath) ?>" alt="<?= e($agencyName) ?>" class="logo">
        <?php else: ?>
            <div class="avatar-circle" style="width:60px;height:60px;font-size:1.4rem;margin:0 auto 8px;">🌴</div>
        <?php endif; ?>
        <h1><?= e($agencyName) ?></h1>
        <p class="tagline">CRM de reservas y confirmaciones</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= url('login.php') ?>">
            <?= Auth::csrfField() ?>
            <div class="field">
                <label for="email">Correo electronico</label>
                <input type="email" id="email" name="email" required autofocus value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="password">Contrasena</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-block">Entrar</button>
        </form>
    </div>
</div>
</body>
</html>
