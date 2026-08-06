<?php

declare(strict_types=1);

require __DIR__ . '/../../app/Config/config.php';

use App\Core\Auth;
use App\Models\User;

Auth::requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    Auth::verifyCsrf();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id === Auth::id()) {
        flash_set('error', 'No puedes eliminar tu propio usuario.');
    } else {
        User::delete($id);
        flash_set('success', 'Usuario eliminado.');
    }
    redirect('admin/users.php');
}

$users = User::all();

$pageTitle = 'Usuarios';
$pageSubtitle = 'Agentes y administradores con acceso al CRM';
$activeNav = 'users';
$topbarActions = '<a href="' . url('admin/user_form.php') . '" class="btn btn-accent">➕ Nuevo usuario</a>';
require __DIR__ . '/../../app/Views/header.php';
?>

<div class="card">
    <?php if (empty($users)): ?>
        <div class="empty-state"><div class="ico">👥</div><p>No hay usuarios registrados.</p></div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Telefono</th><th>Estado</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge badge-<?= e($u['role']) ?>"><?= $u['role'] === 'admin' ? 'Administrador' : 'Agente' ?></span></td>
                    <td><?= e($u['phone'] ?: '—') ?></td>
                    <td><?= $u['active'] ? '<span class="badge badge-confirmada">Activo</span>' : '<span class="badge badge-cancelada">Inactivo</span>' ?></td>
                    <td class="table-actions">
                        <a class="btn btn-outline btn-sm" href="<?= url('admin/user_form.php?id=' . $u['id']) ?>">Editar</a>
                        <?php if ((int) $u['id'] !== Auth::id()): ?>
                        <form method="post" onsubmit="return confirm('¿Eliminar este usuario?');">
                            <?= Auth::csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../app/Views/footer.php'; ?>
