<?php

declare(strict_types=1);

require __DIR__ . '/../../app/Config/config.php';

use App\Core\Auth;
use App\Models\Airline;

Auth::requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    Auth::verifyCsrf();
    Airline::delete((int) ($_POST['id'] ?? 0));
    flash_set('success', 'Aerolinea eliminada del catalogo.');
    redirect('admin/airlines.php');
}

$airlines = Airline::all();

$pageTitle = 'Catalogo de aerolineas';
$activeNav = 'airlines';
$topbarActions = '<a href="' . url('admin/airline_form.php') . '" class="btn btn-accent">➕ Nueva aerolinea</a>';
require __DIR__ . '/../../app/Views/header.php';
?>

<div class="card">
    <?php if (empty($airlines)): ?>
        <div class="empty-state"><div class="ico">✈️</div><p>Aun no hay aerolineas en el catalogo.</p></div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Aerolinea</th><th>Telefono</th><th>Estado</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($airlines as $a): ?>
                <tr>
                    <td><?= e($a['name']) ?></td>
                    <td><?= e($a['phone'] ?: '—') ?></td>
                    <td><?= $a['active'] ? '<span class="badge badge-confirmada">Activo</span>' : '<span class="badge badge-cancelada">Inactivo</span>' ?></td>
                    <td class="table-actions">
                        <a class="btn btn-outline btn-sm" href="<?= url('admin/airline_form.php?id=' . $a['id']) ?>">Editar</a>
                        <form method="post" onsubmit="return confirm('¿Eliminar esta aerolinea del catalogo?');">
                            <?= Auth::csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $a['id'] ?>">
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
