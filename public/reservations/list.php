<?php

declare(strict_types=1);

require __DIR__ . '/../../app/Config/config.php';

use App\Core\Auth;
use App\Models\Reservation;

Auth::require();

$filters = [
    'search' => trim((string) ($_GET['q'] ?? '')),
    'status' => (string) ($_GET['status'] ?? ''),
];
if (!Auth::isAdmin()) {
    $filters['created_by'] = Auth::id();
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$result = Reservation::paginate($filters, $page, 15);

$pageTitle = 'Reservas';
$pageSubtitle = $result['total'] . ' reserva(s) encontrada(s)';
$activeNav = 'reservations';
$topbarActions = '<a href="' . url('reservations/form.php') . '" class="btn btn-accent">➕ Nueva reserva</a>';
require __DIR__ . '/../../app/Views/header.php';
?>

<div class="card">
    <form class="search-form" method="get" action="<?= url('reservations/list.php') ?>">
        <input type="text" name="q" placeholder="Buscar por cliente, folio o destino..." value="<?= e($filters['search']) ?>">
        <select name="status">
            <option value="">Todos los estados</option>
            <option value="borrador" <?= $filters['status'] === 'borrador' ? 'selected' : '' ?>>Borrador</option>
            <option value="confirmada" <?= $filters['status'] === 'confirmada' ? 'selected' : '' ?>>Confirmada</option>
            <option value="cancelada" <?= $filters['status'] === 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
        </select>
        <button type="submit" class="btn btn-outline">Buscar</button>
        <?php if ($filters['search'] || $filters['status']): ?>
            <a href="<?= url('reservations/list.php') ?>" class="btn btn-outline">Limpiar</a>
        <?php endif; ?>
    </form>

    <?php if (empty($result['items'])): ?>
        <div class="empty-state">
            <div class="ico">🔎</div>
            <p>No se encontraron reservas con esos criterios.</p>
        </div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Cliente</th>
                    <th>Destino</th>
                    <th>Salida</th>
                    <th>Regreso</th>
                    <th>Pax</th>
                    <th>Estado</th>
                    <th>Pago</th>
                    <th>Agente</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result['items'] as $r): ?>
                <tr>
                    <td><strong><?= e($r['folio']) ?></strong></td>
                    <td><?= e($r['client_name']) ?></td>
                    <td><?= e($r['destination']) ?></td>
                    <td><?= format_date_es($r['start_date']) ?></td>
                    <td><?= format_date_es($r['end_date']) ?></td>
                    <td><?= (int) $r['passengers_count'] ?></td>
                    <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                    <td><span class="badge badge-<?= e($r['payment_status']) ?>"><?= e(ucfirst($r['payment_status'])) ?></span></td>
                    <td><?= e($r['agent_name'] ?? '—') ?></td>
                    <td class="table-actions">
                        <a class="btn btn-outline btn-sm" href="<?= url('reservations/view.php?id=' . $r['id']) ?>">Ver</a>
                        <a class="btn btn-outline btn-sm" href="<?= url('reservations/form.php?id=' . $r['id']) ?>">Editar</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($result['total_pages'] > 1): ?>
    <div class="pagination">
        <?php for ($p = 1; $p <= $result['total_pages']; $p++): ?>
            <?php
                $qs = $_GET;
                $qs['page'] = $p;
                $href = url('reservations/list.php') . '?' . http_build_query($qs);
            ?>
            <?php if ($p === $result['page']): ?>
                <span class="current"><?= $p ?></span>
            <?php else: ?>
                <a href="<?= e($href) ?>"><?= $p ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../app/Views/footer.php'; ?>
