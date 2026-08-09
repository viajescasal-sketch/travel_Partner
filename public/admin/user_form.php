<?php

declare(strict_types=1);

require __DIR__ . '/../../app/Config/config.php';

use App\Core\Auth;
use App\Models\User;

Auth::requireAdmin();

$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$user = $id ? User::find($id) : null;
if ($id && !$user) {
    flash_set('error', 'El usuario no existe.');
    redirect('admin/users.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::verifyCsrf();

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $role = (string) ($_POST['role'] ?? 'agente');
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $active = isset($_POST['active']) ? 1 : 0;
    $password = (string) ($_POST['password'] ?? '');

    if ($name === '') { $errors[] = 'El nombre es obligatorio.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'El correo no es valido.'; }
    if (!in_array($role, ['admin', 'agente'], true)) { $errors[] = 'Rol invalido.'; }
    if (!$user && strlen($password) < 8) { $errors[] = 'La contrasena debe tener al menos 8 caracteres.'; }
    if ($password !== '' && strlen($password) < 8) { $errors[] = 'La contrasena debe tener al menos 8 caracteres.'; }
    if (User::emailExists($email, $user['id'] ?? null)) { $errors[] = 'Ese correo ya esta registrado.'; }

    if (empty($errors)) {
        $data = compact('name', 'email', 'role', 'phone', 'active', 'password');
        if ($user) {
            User::update((int) $user['id'], $data);
            flash_set('success', 'Usuario actualizado.');
        } else {
            User::create($data);
            flash_set('success', 'Usuario creado.');
        }
        redirect('admin/users.php');
    } else {
        $user = array_merge($user ?? [], ['name' => $name, 'email' => $email, 'role' => $role, 'phone' => $phone, 'active' => $active]);
    }
}

$pageTitle = $user ? 'Editar usuario' : 'Nuevo usuario';
$activeNav = 'users';
require __DIR__ . '/../../app/Views/header.php';
?>

<?php if ($errors): ?>
    <div class="alert alert-error"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<div class="card" style="max-width:560px;">
    <form method="post">
        <?= Auth::csrfField() ?>
        <div class="field">
            <label>Nombre completo *</label>
            <input type="text" name="name" required value="<?= e($user['name'] ?? '') ?>">
        </div>
        <div class="field">
            <label>Correo electronico *</label>
            <input type="email" name="email" required value="<?= e($user['email'] ?? '') ?>">
        </div>
        <div class="field">
            <label>Telefono</label>
            <input type="tel" name="phone" value="<?= e($user['phone'] ?? '') ?>">
        </div>
        <div class="field">
            <label>Rol *</label>
            <select name="role">
                <option value="agente" <?= ($user['role'] ?? 'agente') === 'agente' ? 'selected' : '' ?>>Agente</option>
                <option value="admin" <?= ($user['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador</option>
            </select>
            <small class="hint">Admin: gestiona usuarios, catalogos y configuracion. Agente: crea y gestiona sus propias reservas.</small>
        </div>
        <div class="field">
            <label><?= $user ? 'Nueva contrasena (dejar en blanco para no cambiar)' : 'Contrasena *' ?></label>
            <input type="password" name="password" minlength="8" <?= $user ? '' : 'required' ?>>
        </div>
        <div class="checkbox-row" style="margin-bottom:16px;">
            <input type="checkbox" id="active" name="active" <?= ($user['active'] ?? 1) ? 'checked' : '' ?>>
            <label for="active">Usuario activo</label>
        </div>
        <button type="submit" class="btn btn-accent">💾 Guardar</button>
        <a href="<?= url('admin/users.php') ?>" class="btn btn-outline">Cancelar</a>
    </form>
</div>

<?php require __DIR__ . '/../../app/Views/footer.php'; ?>
