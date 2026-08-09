<?php

declare(strict_types=1);

require __DIR__ . '/../../app/Config/config.php';

use App\Core\Auth;
use App\Models\Hotel;

Auth::requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    Auth::verifyCsrf();
    Hotel::delete((int) ($_POST['id'] ?? 0));
    flash_set('success', 'Hotel eliminado del catalogo.');
    redirect('admin/hotels.php');
}

$hotels = Hotel::all();

$pageTitle = 'Catalogo de hoteles';
$pageSubtitle = 'Hoteles frecuentes para agilizar la creacion de reservas';
$activeNav = 'hotels';
$topbarActions = '<a href="' . url('admin/hotel_form.php') . '" class="btn btn-accent">➕ Nuevo hotel</a>';
require __DIR__ . '/../../app/Views/header.php';
?>

<div class="card">
    <?php if (empty($hotels)): ?>
        <div class="empty-state"><div class="ico">🏨</div><p>Aun no hay hoteles en el catalogo.</p></div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Hotel</th><th>Estrellas</th><th>Destino</th><th>Telefono</th><th>Estado</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($hotels as $h): ?>
                <tr>
                    <td><?= e($h['name']) ?></td>
                    <td><?= str_repeat('★', (int) $h['stars']) ?></td>
                    <td><?= e($h['destination'] ?: '—') ?></td>
                    <td><?= e($h['phone'] ?: '—') ?></td>
                    <td><?= $h['active'] ? '<span class="badge badge-confirmada">Activo</span>' : '<span class="badge badge-cancelada">Inactivo</span>' ?></td>
                    <td class="table-actions">
                        <a class="btn btn-outline btn-sm" href="<?= url('admin/hotel_form.php?id=' . $h['id']) ?>">Editar</a>
                        <form method="post" onsubmit="return confirm('¿Eliminar este hotel del catalogo?');">
                            <?= Auth::csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $h['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../app/Views/footer.php'; ?>
